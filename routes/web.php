<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CashierController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\TransactionController;
use App\Http\Controllers\DiscountController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/login');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.process');
});

Route::middleware(['auth', 'cek.login'])->group(function () {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');
    Route::get('/kategori', [CategoryController::class, 'index'])->name('kategori');
    Route::get('/produk', [ProductController::class, 'index'])->name('produk');
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::resource('categories', CategoryController::class)->except(['create', 'edit', 'show']);
    Route::resource('products', ProductController::class)->except(['create', 'edit', 'show']);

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

    // Cashier
    Route::prefix('cashier')->name('cashier.')->group(function () {
        Route::get('/', [CashierController::class, 'index'])->name('index');
        Route::get('/products', [CashierController::class, 'products'])->name('products');
        Route::get('/cart', [CashierController::class, 'getCart'])->name('cart.index');
        Route::post('/cart', [CashierController::class, 'addToCart'])->name('cart.add');
        Route::delete('/cart', [CashierController::class, 'clearCart'])->name('cart.clear');
        Route::delete('/cart/{productId}', [CashierController::class, 'removeFromCart'])->name('cart.remove');
        Route::patch('/cart/{productId}', [CashierController::class, 'updateCart'])->name('cart.update');
        Route::post('/checkout/calculate', [CashierController::class, 'calculatePayment'])->name('checkout.calculate');
        Route::post('/checkout', [CashierController::class, 'checkout'])->name('checkout');
    });

    // Transaction History
    Route::prefix('transactions')->name('transactions.')->group(function () {
        Route::get('/', [TransactionController::class, 'index'])->name('index');
        Route::get('/{transaction}', [TransactionController::class, 'show'])->name('show');
    });

    // Discount
    Route::prefix('discounts')->name('discounts.')->group(function () {
        Route::get('/', [DiscountController::class, 'index'])->name('index');
        Route::post('/', [DiscountController::class, 'store'])->name('store');
        Route::put('/{discount}', [DiscountController::class, 'update'])->name('update');
        Route::delete('/{discount}', [DiscountController::class, 'destroy'])->name('destroy');
        Route::post('/apply', [TransactionController::class, 'applyDiscount'])->name('apply');
    });
});
