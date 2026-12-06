<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class CashierController extends Controller
{
    /**
     * Display the list of cashier accounts managed by Admin.
     */
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));

        $query = User::query()
            ->where('role', User::ROLE_KASIR)
            ->withCount('transactions');

        if ($search !== '') {
            $pattern = '%' . mb_strtolower($search) . '%';
            $query->where(function ($sub) use ($pattern) {
                $sub->whereRaw('LOWER(name) LIKE ?', [$pattern])
                    ->orWhereRaw('LOWER(email) LIKE ?', [$pattern]);
            });
        }

        $cashiers = $query->orderBy('name')->get();
        $totalCashiers = User::where('role', User::ROLE_KASIR)->count();

        return view('admin.cashiers.index', [
            'cashiers' => $cashiers,
            'search' => $search,
            'totalCashiers' => $totalCashiers,
        ]);
    }

    /**
     * Store a newly created cashier user account.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'string', 'max:120', 'unique:users,email'],
            'password' => ['required', 'string', 'min:6', 'max:100'],
        ], [
            'name.required' => 'Nama lengkap kasir wajib diisi.',
            'email.required' => 'Email / username login kasir wajib diisi.',
            'email.unique' => 'Email / username ini sudah terdaftar.',
            'password.required' => 'Kata sandi wajib diisi.',
            'password.min' => 'Kata sandi minimal 6 karakter.',
        ]);

        $cashier = User::create([
            'name' => trim($validated['name']),
            'email' => trim($validated['email']),
            'password' => Hash::make($validated['password']),
            'role' => User::ROLE_KASIR,
        ]);

        return redirect()
            ->route('admin.cashiers.index')
            ->with('success', "Akun kasir {$cashier->name} ({$cashier->email}) berhasil ditambahkan.");
    }

    /**
     * Update an existing cashier user account.
     */
    public function update(Request $request, User $user): RedirectResponse
    {
        if (! $user->isKasir()) {
            abort(403, 'Hanya akun dengan peran Kasir yang dapat diubah di menu ini.');
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'string', 'max:120', 'unique:users,email,' . $user->id],
            'password' => ['nullable', 'string', 'min:6', 'max:100'],
        ], [
            'name.required' => 'Nama lengkap kasir wajib diisi.',
            'email.required' => 'Email / username login kasir wajib diisi.',
            'email.unique' => 'Email / username ini sudah digunakan akun lain.',
            'password.min' => 'Kata sandi baru minimal 6 karakter.',
        ]);

        $updateData = [
            'name' => trim($validated['name']),
            'email' => trim($validated['email']),
        ];

        if (! empty($validated['password'])) {
            $updateData['password'] = Hash::make($validated['password']);
        }

        $user->update($updateData);

        return redirect()
            ->route('admin.cashiers.index')
            ->with('success', "Akun kasir {$user->name} berhasil diperbarui.");
    }

    /**
     * Delete a cashier account if they have no recorded transactions.
     */
    public function destroy(User $user): RedirectResponse
    {
        if (! $user->isKasir()) {
            abort(403, 'Hanya akun dengan peran Kasir yang dapat dihapus di menu ini.');
        }

        if ($user->transactions()->exists()) {
            return redirect()
                ->route('admin.cashiers.index')
                ->withErrors([
                    'cashier' => "Akun kasir {$user->name} tidak dapat dihapus karena sudah memiliki riwayat transaksi. Anda dapat mengubah kata sandinya jika ingin menonaktifkan akses.",
                ]);
        }

        $name = $user->name;
        $user->delete();

        return redirect()
            ->route('admin.cashiers.index')
            ->with('success', "Akun kasir {$name} berhasil dihapus.");
    }
}
