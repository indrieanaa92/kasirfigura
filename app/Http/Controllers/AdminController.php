<?php

namespace App\Http\Controllers;

use App\Exports\MonthlyReportExport;
use App\Models\Transaction;
use App\Services\SalesReportService;
use App\Services\SimpleXlsxExporter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminController extends Controller
{
    public function __construct(
        private readonly SalesReportService $reportService,
        private readonly SimpleXlsxExporter $fallbackXlsxExporter
    ) {}

    /**
     * Display the Admin financial dashboard with weekly/monthly widgets and monthly filter.
     */
    public function dashboard(Request $request): View
    {
        $report = $this->reportService->getMonthlyReport($request->query('month'));

        return view('admin.dashboard', $report);
    }

    /**
     * Export monthly financial report (transactions, total revenue, top-selling frames) to Excel (.xlsx).
     */
    public function exportExcel(Request $request): BinaryFileResponse|StreamedResponse
    {
        $report = $this->reportService->getMonthlyReport($request->query('month'));
        $filename = 'laporan-penjualan-figura-' . $report['selectedMonth'] . '.xlsx';

        if (class_exists(Excel::class) && class_exists(\ZipArchive::class)) {
            return Excel::download(new MonthlyReportExport($report), $filename);
        }

        $binary = $this->fallbackXlsxExporter->buildMonthlyReportXlsx($report);

        return response()->streamDownload(
            static function () use ($binary): void {
                echo $binary;
            },
            $filename,
            [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            ]
        );
    }

    /**
     * Display dedicated page for DP & Hutang (unpaid & settled receivables across all dates).
     */
    public function receivables(Request $request): View
    {
        $filter = (string) $request->query('filter', 'unpaid');
        $search = trim((string) $request->query('search', ''));

        $query = Transaction::with(['user:id,name', 'details.product:id,name,size'])
            ->latest();

        if ($filter === 'dp') {
            $query->where('remaining_amount', '>', 0)
                ->where('payment_status', Transaction::STATUS_DP);
        } elseif ($filter === 'hutang') {
            $query->where('remaining_amount', '>', 0)
                ->where('payment_status', Transaction::STATUS_HUTANG);
        } elseif ($filter === 'settled') {
            $query->where('remaining_amount', '<=', 0)
                ->whereNotNull('paid_at')
                ->whereColumn('paid_at', '>', 'created_at');
        } else {
            // Default: all unpaid (DP + Hutang)
            $filter = 'unpaid';
            $query->where('remaining_amount', '>', 0);
        }

        if ($search !== '') {
            $pattern = '%' . mb_strtolower($search) . '%';
            $query->where(function ($sub) use ($pattern) {
                $sub->whereRaw('LOWER(customer_name) LIKE ?', [$pattern])
                    ->orWhereRaw('LOWER(invoice_number) LIKE ?', [$pattern]);
            });
        }

        $transactions = $query->get();

        $allUnpaid = Transaction::where('remaining_amount', '>', 0)->get(['payment_status', 'total_amount', 'paid_amount', 'remaining_amount']);
        $totalUnpaidCount = $allUnpaid->count();
        $dpCount = $allUnpaid->where('payment_status', Transaction::STATUS_DP)->count();
        $hutangCount = $allUnpaid->where('payment_status', Transaction::STATUS_HUTANG)->count();
        $totalRemainingDebt = (float) $allUnpaid->sum('remaining_amount');
        $totalDpCollected = (float) $allUnpaid->sum('paid_amount');

        return view('admin.receivables.index', [
            'transactions' => $transactions,
            'filter' => $filter,
            'search' => $search,
            'totalUnpaidCount' => $totalUnpaidCount,
            'dpCount' => $dpCount,
            'hutangCount' => $hutangCount,
            'totalRemainingDebt' => $totalRemainingDebt,
            'totalDpCollected' => $totalDpCollected,
        ]);
    }

    /**
     * Settle or add partial payment to a DP/Hutang transaction from Admin panel.
     */
    public function payRemaining(Request $request, Transaction $transaction): RedirectResponse
    {
        $currentRemaining = round((float) $transaction->remaining_amount, 2);
        if ($currentRemaining <= 0) {
            return back()->with('success', "Transaksi {$transaction->invoice_number} sudah lunas.");
        }

        $validated = $request->validate([
            'amount' => ['nullable', 'numeric', 'min:1'],
        ], [
            'amount.min' => 'Nominal pelunasan minimal Rp 1.',
        ]);

        $payAmount = isset($validated['amount'])
            ? round((float) $validated['amount'], 2)
            : $currentRemaining;

        $newPaid = round((float) $transaction->paid_amount + $payAmount, 2);
        $totalAmount = round((float) $transaction->total_amount, 2);

        if ($newPaid >= $totalAmount) {
            $transaction->update([
                'paid_amount' => $newPaid,
                'change_amount' => round($newPaid - $totalAmount, 2),
                'remaining_amount' => 0.0,
                'payment_status' => Transaction::STATUS_LUNAS,
                'paid_at' => now(),
            ]);
            return back()->with('success', "Transaksi {$transaction->invoice_number} berhasil dilunasi.");
        }

        $newRemaining = round($totalAmount - $newPaid, 2);
        $transaction->update([
            'paid_amount' => $newPaid,
            'remaining_amount' => $newRemaining,
            'payment_status' => Transaction::STATUS_DP,
        ]);

        return back()->with('success', "Pembayaran Rp " . number_format($payAmount, 0, ',', '.') . " dicatat. Sisa kurang bayar: Rp " . number_format($newRemaining, 0, ',', '.') . ".");
    }

    /**
     * Delete transaction record, restore purchased quantities to product stocks, and cascade details.
     */
    public function destroyTransaction(Transaction $transaction): RedirectResponse
    {
        DB::transaction(function () use ($transaction): void {
            foreach ($transaction->details as $detail) {
                if ($detail->product) {
                    $detail->product->increment('stock', $detail->quantity);
                }
            }

            $transaction->delete();
        });

        return back()->with('success', "Transaksi {$transaction->invoice_number} berhasil dihapus dan stok produk telah dikembalikan.");
    }
}
