<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CashierController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\PosController;
use App\Http\Controllers\ProductController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    if (Auth::check()) {
        return Auth::user()->isAdmin()
            ? redirect()->route('admin.dashboard')
            : redirect()->route('pos.index');
    }

    return redirect()->route('login');
})->name('home');

// Role-separated Authentication Routes
Route::middleware('guest')->group(function () {
    Route::get('/login/{role?}', [AuthController::class, 'showLogin'])
        ->whereIn('role', ['admin', 'kasir'])
        ->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.attempt');
});

Route::post('/logout', [AuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

// Kasir POS Routes
Route::middleware(['auth', 'role:kasir'])
    ->prefix('kasir')
    ->name('pos.')
    ->group(function () {
        Route::get('/pos', [PosController::class, 'index'])->name('index');
        Route::post('/checkout', [PosController::class, 'checkout'])->name('checkout');
        Route::patch('/transactions/{transaction}/pay', [PosController::class, 'payRemaining'])->name('transactions.pay');
        Route::delete('/transactions/{transaction}', [PosController::class, 'destroyTransaction'])->name('transactions.destroy');
    });

// Admin Routes (Financial Dashboard, Excel Export, Product CRUD, Customer/Member CRUD, Cashier CRUD)
Route::middleware(['auth', 'role:admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/dashboard', [AdminController::class, 'dashboard'])->name('dashboard');
        Route::get('/receivables', [AdminController::class, 'receivables'])->name('receivables.index');
        Route::get('/reports/export', [AdminController::class, 'exportExcel'])->name('reports.export');
        Route::patch('/transactions/{transaction}/pay', [AdminController::class, 'payRemaining'])->name('transactions.pay');
        Route::delete('/transactions/{transaction}', [AdminController::class, 'destroyTransaction'])->name('transactions.destroy');

        Route::get('/products', [ProductController::class, 'index'])->name('products.index');
        Route::post('/products', [ProductController::class, 'store'])->name('products.store');
        Route::put('/products/{product}', [ProductController::class, 'update'])->name('products.update');
        Route::delete('/products/{product}', [ProductController::class, 'destroy'])->name('products.destroy');

        Route::get('/customers', [CustomerController::class, 'index'])->name('customers.index');
        Route::post('/customers', [CustomerController::class, 'store'])->name('customers.store');
        Route::put('/customers/{customer}', [CustomerController::class, 'update'])->name('customers.update');
        Route::patch('/customers/{customer}/toggle-member', [CustomerController::class, 'toggleMember'])->name('customers.toggle-member');
        Route::delete('/customers/{customer}', [CustomerController::class, 'destroy'])->name('customers.destroy');

        Route::get('/cashiers', [CashierController::class, 'index'])->name('cashiers.index');
        Route::post('/cashiers', [CashierController::class, 'store'])->name('cashiers.store');
        Route::put('/cashiers/{user}', [CashierController::class, 'update'])->name('cashiers.update');
        Route::delete('/cashiers/{user}', [CashierController::class, 'destroy'])->name('cashiers.destroy');
    });
