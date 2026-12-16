<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/login');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.process');
});

Route::middleware(['auth', 'cek.login'])->group(function () {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');
    Route::get('/kategori', [DashboardController::class, 'kategori'])->name('kategori');
    Route::get('/produk', [DashboardController::class, 'produk'])->name('produk');
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
});
