<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\CapitalExpenseController;
use App\Http\Controllers\CashierController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\CourierController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\KasbonController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PromotionController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\RestockController;
use Illuminate\Support\Facades\Route;

// ========================================================================================================================================================================================================================================
// Semua Role
Route::get('/', function () {
    return auth()->check() ? redirect()->route('dashboard') : redirect()->route('login');
});
Route::get('/dashboard', [DashboardController::class, 'index'])
    ->middleware(['auth', 'verified'])
    ->name('dashboard');
Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

// ========================================================================================================================================================================================================================================
// Modul Manajemen Inventaris (Hanya Admin)
Route::middleware(['auth', 'verified', 'role:admin'])->group(function () {
    // Kategori Produk
    Route::get('/categories', [CategoryController::class, 'index'])->name('categories.index');
    Route::post('/categories', [CategoryController::class, 'store'])->name('categories.store');
    Route::put('/categories/{category}', [CategoryController::class, 'update'])->name('categories.update');
    Route::delete('/categories/{category}', [CategoryController::class, 'destroy'])->name('categories.destroy');

    // Produk
    Route::get('/products', [ProductController::class, 'index'])->name('products.index');
    Route::get('/products/create', [ProductController::class, 'create'])->name('products.create');
    Route::post('/products', [ProductController::class, 'store'])->name('products.store');
    Route::get('/products/{product}/edit', [ProductController::class, 'edit'])->name('products.edit');
    Route::put('/products/{product}', [ProductController::class, 'update'])->name('products.update');
    Route::delete('/products/{product}', [ProductController::class, 'destroy'])->name('products.destroy');

    // Modul Modal & Pengeluaran (Hanya Admin)
    Route::get('/modal-pengeluaran', [CapitalExpenseController::class, 'index'])->name('expenses.index');
    Route::get('/modal-pengeluaran/create', [CapitalExpenseController::class, 'create'])->name('expenses.create');
    Route::post('/modal-pengeluaran', [CapitalExpenseController::class, 'store'])->name('expenses.store');
    Route::get('/modal-pengeluaran/{capitalExpense}', [CapitalExpenseController::class, 'show'])->name('expenses.show');
    Route::delete('/modal-pengeluaran/{capitalExpense}', [CapitalExpenseController::class, 'destroy'])->name('expenses.destroy');

    // Modul Akun Manager (Hanya Admin)
    Route::get('/accounts', [AccountController::class, 'index'])->name('accounts.index');
    Route::post('/accounts', [AccountController::class, 'store'])->name('accounts.store');
    Route::put('/accounts/{user}/reset-password', [AccountController::class, 'resetPassword'])->name('accounts.reset-password');
    Route::delete('/accounts/{user}', [AccountController::class, 'destroy'])->name('accounts.destroy');
    // Lainnya
    Route::get('/lainnya', function () {
        return view('lainnya');
    })->middleware(['auth', 'verified'])->name('lainnya');

    // Modul Stok Barang
    Route::get('/restocks', [RestockController::class, 'index'])->name('restocks.index');
    Route::get('/restocks/create', [RestockController::class, 'create'])->name('restocks.create');
    Route::post('/restocks', [RestockController::class, 'store'])->name('restocks.store');
    Route::get('/restocks/{id}/detail', [RestockController::class, 'show'])->name('restocks.show');

    // Modul Promosi - Poster Generator
    Route::get('/promosi', [PromotionController::class, 'index'])->name('promosi.index');

    // Modul Laporan Penjualan & Laba
    Route::get('/laporan', [ReportController::class, 'index'])->name('laporan');

});



// ========================================================================================================================================================================================================================================
// Khusus Role Kasir
Route::middleware(['auth', 'verified', 'role:kasir'])->group(function () {
    // Modul Kasbon & Pembayaran Cicilan (Hanya Kasir)
    Route::get('/kasbon', [KasbonController::class, 'index'])->name('kasbon.index');
    Route::post('/kasbon', [KasbonController::class, 'store'])->name('kasbon.store');
    Route::post('/kasbon/payments', [KasbonController::class, 'storePayment'])->name('kasbon.payments.store');
});

// ========================================================================================================================================================================================================================================
// Modul Kurir (Hanya Kurir)
Route::middleware(['auth', 'verified', 'role:kurir'])
    ->prefix('kurir')
    ->name('courier.')
    ->group(function () {
        Route::get('/pengiriman', [CourierController::class, 'deliveries'])->name('deliveries.index');
        Route::post('/pengiriman/{delivery}/ambil', [CourierController::class, 'claim'])->name('deliveries.claim');
        Route::get('/status', [CourierController::class, 'status'])->name('status.index');
        Route::post('/status/{delivery}', [CourierController::class, 'updateStatus'])->name('status.update');
        Route::post('/setoran', [CourierController::class, 'depositCash'])->name('cash.deposit');
    });

// ========================================================================================================================================================================================================================================
// Admin dan Kasir
Route::middleware(['auth', 'verified', 'role:admin,kasir'])->group(function () {
    // Modul Kasir / Transaksi Penjualan
    Route::get('/kasir', [CashierController::class, 'index'])->name('cashier.index');
    Route::post('/kasir', [CashierController::class, 'store'])->name('cashier.store');
    Route::get('/kasir/keranjang', [CashierController::class, 'cart'])->name('cashier.cart');
    Route::post('/kasir/keranjang/tambah/{product}', [CashierController::class, 'addCartItem'])->name('cashier.cart.add');
    Route::post('/kasir/keranjang/kurang/{product}', [CashierController::class, 'decreaseCartItem'])->name('cashier.cart.decrease');
    Route::post('/kasir/keranjang/kosongkan', [CashierController::class, 'clearCart'])->name('cashier.cart.clear');
    Route::post('/kasir/keranjang/pengaturan', [CashierController::class, 'updateCartPreferences'])->name('cashier.cart.preferences');
    Route::post('/kasir/keranjang/pelanggan', [CashierController::class, 'storeQuickCustomer'])->name('cashier.cart.quick-customer');
    Route::get('/kasir/riwayat', [CashierController::class, 'history'])->name('cashier.history');

    // Sales
    Route::get('/sales', [CashierController::class, 'index'])->name('sales.index');

    // Modul Pelanggan (Customer)
    Route::get('/customers', [CustomerController::class, 'index'])->name('customers.index');
    Route::get('/customers/create', [CustomerController::class, 'create'])->name('customers.create');
    Route::post('/customers', [CustomerController::class, 'store'])->name('customers.store');
    Route::get('/customers/{customer}/edit', [CustomerController::class, 'edit'])->name('customers.edit');
    Route::put('/customers/{customer}', [CustomerController::class, 'update'])->name('customers.update');
    Route::delete('/customers/{customer}', [CustomerController::class, 'destroy'])->name('customers.destroy');
});

// ========================================================================================================================================================================================================================================
require __DIR__.'/auth.php';
