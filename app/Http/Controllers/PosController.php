<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Product;
use App\Models\Transaction;
use App\Models\TransactionDetail;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PosController extends Controller
{
    /**
     * Display the Kasir POS dashboard with only in-stock frames (stock > 0).
     */
    public function index(Request $request): View
    {
        $products = Product::available()
            ->orderBy('name')
            ->get(['id', 'name', 'size', 'price', 'price_member', 'price_umum', 'stock']);

        $customers = Customer::orderBy('name')
            ->get(['id', 'name', 'phone', 'is_member']);

        $unpaidTransactions = Transaction::with(['user:id,name', 'details.product:id,name,size,price,price_member,price_umum'])
            ->where('remaining_amount', '>', 0)
            ->latest()
            ->get();

        $recentTransactions = Transaction::with(['user:id,name', 'details.product:id,name,size,price,price_member,price_umum'])
            ->where('user_id', $request->user()->id)
            ->latest()
            ->take(10)
            ->get();

        return view('pos.index', [
            'products' => $products,
            'customers' => $customers,
            'unpaidTransactions' => $unpaidTransactions,
            'recentTransactions' => $recentTransactions,
            'paymentMethods' => Transaction::PAYMENT_METHODS,
            'paymentStatuses' => Transaction::PAYMENT_STATUSES,
            'customerTypes' => Transaction::CUSTOMER_TYPES,
        ]);
    }

    /**
     * Process POS checkout atomically: create transaction + details, calculate payment/change, and decrement stock.
     */
    public function checkout(Request $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'customer_name' => ['required', 'string', 'max:100'],
            'customer_type' => ['nullable', 'string'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'integer', 'exists:products,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
            'payment_method' => ['nullable', 'string', Rule::in(array_keys(Transaction::PAYMENT_METHODS))],
            'payment_status' => ['nullable', 'string', Rule::in(array_keys(Transaction::PAYMENT_STATUSES))],
            'paid_amount' => ['nullable', 'numeric', 'min:0'],
        ], [
            'customer_name.required' => 'Nama pembeli wajib diisi.',
            'customer_name.max' => 'Nama pembeli maksimal 100 karakter.',
            'items.required' => 'Daftar produk masih kosong.',
            'items.min' => 'Tambahkan minimal 1 figura sebelum checkout.',
            'items.*.quantity.min' => 'Jumlah pembelian minimal 1 unit.',
            'payment_method.in' => 'Metode pembayaran tidak valid.',
            'payment_status.in' => 'Status pembayaran tidak valid.',
            'paid_amount.min' => 'Nominal pembayaran tidak boleh negatif.',
        ]);

        $paymentMethod = $validated['payment_method'] ?? Transaction::PAYMENT_CASH;
        $paymentStatus = $validated['payment_status'] ?? Transaction::STATUS_LUNAS;
        $customerName = trim((string) $validated['customer_name']);

        // Check if buyer is registered as Member in the customers database (controlled by Admin)
        $existingCustomer = Customer::whereRaw('LOWER(name) = ?', [mb_strtolower($customerName)])->first();

        if ($existingCustomer && $existingCustomer->is_member) {
            $customerType = Transaction::CUSTOMER_MEMBER;
        } else {
            $customerType = Transaction::CUSTOMER_UMUM;

            // Automatically record new customer so Admin can easily manage and grant Member status later
            if (! $existingCustomer) {
                Customer::create([
                    'name' => $customerName,
                    'is_member' => false,
                ]);
            }
        }

        // Merge duplicate product_ids so stock validation checks aggregate requested quantity.
        $requestedQuantities = collect($validated['items'])
            ->groupBy('product_id')
            ->map(fn ($entries) => (int) $entries->sum('quantity'))
            ->sortKeys();

        $transaction = DB::transaction(function () use ($request, $requestedQuantities, $paymentMethod, $paymentStatus, $customerType, $customerName, $validated): Transaction {
            $products = Product::whereIn('id', $requestedQuantities->keys()->all())
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $totalAmount = 0.0;
            $lineItems = [];

            foreach ($requestedQuantities as $productId => $quantity) {
                $product = $products->get($productId);

                if (! $product) {
                    throw ValidationException::withMessages([
                        'items' => ['Salah satu produk figura sudah tidak tersedia.'],
                    ]);
                }

                if ($product->stock < $quantity) {
                    throw ValidationException::withMessages([
                        'items' => [
                            "Stok {$product->name} ({$product->size}) tidak mencukupi. Tersisa {$product->stock} unit.",
                        ],
                    ]);
                }

                $unitPrice = $product->getPriceForCustomerType($customerType);
                $subtotal = round($unitPrice * $quantity, 2);
                $totalAmount = round($totalAmount + $subtotal, 2);

                $lineItems[] = [
                    'product' => $product,
                    'quantity' => $quantity,
                    'unit_price' => $unitPrice,
                    'subtotal' => $subtotal,
                ];
            }

            $remainingAmount = 0.0;
            $resolvedStatus = $paymentStatus;

            if ($paymentStatus === Transaction::STATUS_HUTANG) {
                $paidAmount = 0.0;
                $changeAmount = 0.0;
                $remainingAmount = $totalAmount;
            } elseif ($paymentStatus === Transaction::STATUS_DP) {
                $rawPaid = $validated['paid_amount'] ?? null;
                $paidAmount = $rawPaid !== null ? round((float) $rawPaid, 2) : 0.0;

                if ($paidAmount <= 0) {
                    throw ValidationException::withMessages([
                        'paid_amount' => ['Nominal DP harus lebih dari Rp 0. Pilih status "Hutang" jika belum membayar sama sekali.'],
                    ]);
                }

                if ($paidAmount >= $totalAmount) {
                    $resolvedStatus = Transaction::STATUS_LUNAS;
                    $changeAmount = $paymentMethod === Transaction::PAYMENT_CASH
                        ? round($paidAmount - $totalAmount, 2)
                        : 0.0;
                    if ($paymentMethod !== Transaction::PAYMENT_CASH) {
                        $paidAmount = $totalAmount;
                    }
                    $remainingAmount = 0.0;
                } else {
                    $changeAmount = 0.0;
                    $remainingAmount = round($totalAmount - $paidAmount, 2);
                }
            } else {
                // Lunas
                if ($paymentMethod === Transaction::PAYMENT_CASH) {
                    $rawPaid = $validated['paid_amount'] ?? null;
                    $paidAmount = $rawPaid !== null ? round((float) $rawPaid, 2) : $totalAmount;

                    if ($paidAmount < $totalAmount) {
                        $formattedTotal = number_format($totalAmount, 0, ',', '.');
                        throw ValidationException::withMessages([
                            'paid_amount' => ["Uang tunai yang diterima kurang dari total tagihan (Rp {$formattedTotal}). Pilih status DP atau Hutang jika belum lunas."],
                        ]);
                    }

                    $changeAmount = round($paidAmount - $totalAmount, 2);
                } else {
                    $paidAmount = $totalAmount;
                    $changeAmount = 0.0;
                }
                $remainingAmount = 0.0;
            }

            $transaction = Transaction::create([
                'invoice_number' => $this->generateUniqueInvoiceNumber(),
                'user_id' => $request->user()->id,
                'customer_name' => $customerName,
                'customer_type' => $customerType,
                'total_amount' => $totalAmount,
                'payment_method' => $paymentMethod,
                'payment_status' => $resolvedStatus,
                'paid_amount' => $paidAmount,
                'change_amount' => $changeAmount,
                'remaining_amount' => $remainingAmount,
                'paid_at' => $remainingAmount <= 0 ? now() : null,
            ]);

            foreach ($lineItems as $item) {
                TransactionDetail::create([
                    'transaction_id' => $transaction->id,
                    'product_id' => $item['product']->id,
                    'quantity' => $item['quantity'],
                    'unit_price' => $item['unit_price'],
                    'subtotal' => $item['subtotal'],
                ]);

                $item['product']->decrement('stock', $item['quantity']);
            }

            return $transaction->load(['user:id,name', 'details.product:id,name,size,price,price_member,price_umum']);
        });

        if ($request->expectsJson()) {
            $availableProducts = Product::available()
                ->orderBy('name')
                ->get(['id', 'name', 'size', 'price', 'price_member', 'price_umum', 'stock']);

            $allCustomers = Customer::orderBy('name')
                ->get(['id', 'name', 'phone', 'is_member']);

            return response()->json([
                'message' => 'Transaksi berhasil disimpan.',
                'transaction' => $transaction,
                'products' => $availableProducts,
                'customers' => $allCustomers,
            ], 201);
        }

        return redirect()
            ->route('pos.index')
            ->with('success', "Transaksi {$transaction->invoice_number} berhasil disimpan!");
    }

    /**
     * Generate a unique sequential invoice number: INV-YYYYMMDD-00000 (00000 - 99999).
     * Resets automatically every new year or after reaching 99999.
     */
    private function generateUniqueInvoiceNumber(): string
    {
        $now = now();
        $year = $now->format('Y');
        $datePart = $now->format('Ymd');

        // Ambil nomor struk terbaru di tahun berjalan dengan format INV-YYYYMMDD-00000
        $latestInvoice = Transaction::where('invoice_number', 'LIKE', "INV-{$year}%")
            ->orderByDesc('id')
            ->pluck('invoice_number')
            ->first(fn (string $inv) => preg_match('/^INV-\d{8}-(\d{5})$/', $inv) === 1);

        if ($latestInvoice !== null && preg_match('/^INV-\d{8}-(\d{5})$/', $latestInvoice, $matches) === 1) {
            $lastSequence = (int) $matches[1];
            $nextSequence = $lastSequence >= 99999 ? 0 : $lastSequence + 1;
        } else {
            $nextSequence = 0;
        }

        // Pastikan tetap unik jika ada transaksi bersamaan atau reset di tanggal yang sama
        $attempts = 0;
        do {
            $seqStr = str_pad((string) $nextSequence, 5, '0', STR_PAD_LEFT);
            $invoice = "INV-{$datePart}-{$seqStr}";

            if (! Transaction::where('invoice_number', $invoice)->exists()) {
                return $invoice;
            }

            $nextSequence = $nextSequence >= 99999 ? 0 : $nextSequence + 1;
            $attempts++;
        } while ($attempts <= 100000);

        return "INV-{$datePart}-" . str_pad((string) random_int(0, 99999), 5, '0', STR_PAD_LEFT);
    }

    /**
     * Record an additional payment or full settlement for a DP/Hutang transaction.
     */
    public function payRemaining(Request $request, Transaction $transaction): JsonResponse|RedirectResponse
    {
        // Izinkan kasir manapun melunasi transaksi DP/Hutang yang belum lunas (lintas shift/hari)
        if ($transaction->remaining_amount <= 0 && $transaction->user_id !== $request->user()->id && ! $request->user()->isAdmin()) {
            abort(403, 'Anda tidak memiliki hak untuk mengubah transaksi ini.');
        }

        $validated = $request->validate([
            'amount' => ['required', 'numeric', 'min:1'],
        ], [
            'amount.required' => 'Nominal pelunasan wajib diisi.',
            'amount.min' => 'Nominal pelunasan minimal Rp 1.',
        ]);

        $currentRemaining = round((float) $transaction->remaining_amount, 2);
        if ($currentRemaining <= 0) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Transaksi ini sudah lunas.'], 422);
            }
            return back()->with('success', 'Transaksi ini sudah lunas.');
        }

        $payAmount = round((float) $validated['amount'], 2);
        $newPaid = round((float) $transaction->paid_amount + $payAmount, 2);
        $totalAmount = round((float) $transaction->total_amount, 2);

        if ($newPaid >= $totalAmount) {
            $change = round($newPaid - $totalAmount, 2);
            $transaction->update([
                'paid_amount' => $newPaid,
                'change_amount' => $change,
                'remaining_amount' => 0.0,
                'payment_status' => Transaction::STATUS_LUNAS,
                'paid_at' => now(),
            ]);
            $msg = "Transaksi {$transaction->invoice_number} berhasil dilunasi!";
        } else {
            $newRemaining = round($totalAmount - $newPaid, 2);
            $transaction->update([
                'paid_amount' => $newPaid,
                'remaining_amount' => $newRemaining,
                'payment_status' => Transaction::STATUS_DP,
            ]);
            $formattedRem = number_format($newRemaining, 0, ',', '.');
            $msg = "Pembayaran dicatat. Sisa kurang bayar: Rp {$formattedRem}.";
        }

        $transaction->load(['user:id,name', 'details.product:id,name,size,price,price_member,price_umum']);

        if ($request->expectsJson()) {
            return response()->json([
                'message' => $msg,
                'transaction' => $transaction,
            ]);
        }

        return back()->with('success', $msg);
    }

    /**
     * Cancel/delete a cashier transaction, restore product stock, and refresh catalog/recents.
     */
    public function destroyTransaction(Request $request, Transaction $transaction): JsonResponse|RedirectResponse
    {
        if ($transaction->user_id !== $request->user()->id && ! $request->user()->isAdmin()) {
            abort(403, 'Anda tidak memiliki hak untuk menghapus transaksi ini.');
        }

        DB::transaction(function () use ($transaction): void {
            foreach ($transaction->details as $detail) {
                if ($detail->product) {
                    $detail->product->increment('stock', $detail->quantity);
                }
            }

            $transaction->delete();
        });

        if ($request->expectsJson()) {
            $availableProducts = Product::available()
                ->orderBy('name')
                ->get(['id', 'name', 'size', 'price', 'price_member', 'price_umum', 'stock']);

            return response()->json([
                'message' => "Transaksi {$transaction->invoice_number} berhasil dihapus dan stok produk dikembalikan.",
                'products' => $availableProducts,
            ]);
        }

        return redirect()
            ->route('pos.index')
            ->with('success', "Transaksi {$transaction->invoice_number} berhasil dihapus dan stok produk dikembalikan.");
    }
}
