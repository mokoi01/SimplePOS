<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CashierController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DiscountController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\TransactionController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/login');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.process');
});

Route::middleware(['auth', 'cek.login'])->group(function () {
    // Bisa diakses semua user yang sudah login
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    // 1. Semua Role (Dashboard + Cetak Struk)
    Route::middleware('role:admin,manager,cashier')->group(function () {
        Route::get('/dashboard', DashboardController::class)->name('dashboard');
        Route::get('/dashboard/export', [DashboardController::class, 'export'])->name('dashboard.export');
        Route::get('/transactions/{transaction}/receipt', [TransactionController::class, 'receipt'])->name('transactions.receipt');
    });

    // 2. Super Admin & Kasir (Menu Kasir & Checkout)
    Route::middleware('role:admin,cashier')->prefix('cashier')->name('cashier.')->group(function () {
        Route::get('/', [CashierController::class, 'index'])->name('index');
        Route::get('/products', [CashierController::class, 'products'])->name('products');
        Route::get('/cart', [CashierController::class, 'getCart'])->name('cart.index');
        Route::post('/cart', [CashierController::class, 'addToCart'])->name('cart.add');
        Route::delete('/cart', [CashierController::class, 'clearCart'])->name('cart.clear');
        Route::delete('/cart/{productId}', [CashierController::class, 'removeFromCart'])->name('cart.remove');
        Route::patch('/cart/{productId}', [CashierController::class, 'updateCart'])->name('cart.update');
        Route::post('/checkout/calculate', [CashierController::class, 'calculatePayment'])->name('checkout.calculate');
        Route::post('/checkout', [CashierController::class, 'checkout'])->name('checkout');
        Route::post('/discount/check', [CashierController::class, 'checkDiscount'])->name('discount.check');
    });

    // 3. Super Admin & Manager (Semua menu pengelolaan kecuali Kasir & CRUD User)
    Route::middleware('role:admin,manager')->group(function () {
        Route::get('/kategori', [CategoryController::class, 'index'])->name('kategori');
        Route::get('/produk', [ProductController::class, 'index'])->name('produk');

        Route::resource('categories', CategoryController::class)->except(['create', 'edit', 'show']);
        Route::resource('products', ProductController::class)->except(['create', 'edit', 'show']);

        // Discount CRUD
        Route::resource('discounts', DiscountController::class)->except(['show']);

        // Transaction History
        Route::prefix('transactions')->name('transactions.')->group(function () {
            Route::get('/', [TransactionController::class, 'index'])->name('index');
            Route::get('/export', [TransactionController::class, 'export'])->name('export');
            Route::get('/{transaction}', [TransactionController::class, 'show'])->name('show');
        });

        // Sales Report
        Route::prefix('reports')->name('reports.')->group(function () {
            Route::get('/', [ReportController::class, 'index'])->name('index');
            Route::get('/sales', [ReportController::class, 'sales'])->name('sales');
        });
    });

    // 4. Khusus Super Admin (CRUD User)
    Route::middleware('role:admin')->group(function () {
        Route::resource('users', UserController::class)->except(['show']);
    });
});