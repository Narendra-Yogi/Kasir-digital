<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\BukuKasHarianController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ItemController;
use App\Http\Controllers\PengeluaranController;
use App\Http\Controllers\PosController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\PengaturanTokoController;

// --- ROUTE AUTENTIKASI ---
Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'authenticate']);
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

// --- ROUTE RESET PASSWORD MANDIRI (Guest) ---
Route::get('/forgot-password', [AuthController::class, 'showForgotPassword'])->name('password.forgot');
Route::post('/forgot-password/verify', [AuthController::class, 'verifySecurityAnswer'])->name('password.verify');
Route::post('/forgot-password/reset', [AuthController::class, 'resetPassword'])->name('password.reset');

// --- ROUTE YANG DIKUNCI (Harus Login) ---
Route::middleware(['auth'])->group(function () {

    // Halaman awal otomatis ke kasir
    Route::get('/', function () {
        return redirect()->route('pos.index');
    });

    // Dashboard & Kasir - Bisa diakses Admin dan Kasir
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/kasir', [PosController::class, 'index'])->name('pos.index');
    Route::post('/kasir/checkout', [PosController::class, 'store'])->name('pos.store');
    Route::get('/kasir/struk/{id}', [PosController::class, 'struk'])->name('pos.struk');
    Route::get('/buku-kas-harian', [BukuKasHarianController::class, 'index'])->name('buku-kas-harian.index');
    Route::post('/buku-kas-harian/buka', [BukuKasHarianController::class, 'buka'])->name('buku-kas-harian.buka');
    Route::post('/buku-kas-harian/tutup', [BukuKasHarianController::class, 'tutup'])->name('buku-kas-harian.tutup');
    Route::post('/pengeluaran-laci', [PengeluaranController::class, 'storeLaci'])->name('pengeluaran.storeLaci');

    // --- KHUSUS ADMIN ---
    Route::middleware(['role:admin'])->group(function () {
        Route::put('/buku-kas-harian/{bukuKasHarian}', [BukuKasHarianController::class, 'update'])->name('buku-kas-harian.update');
        Route::resource('users', UserController::class);
        Route::patch('/users/{user}/reset-password', [UserController::class, 'resetPassword'])->name('users.resetPassword');
        Route::resource('categories', CategoryController::class);
        Route::resource('items', ItemController::class);
        Route::patch('/items/{item}/stok', [ItemController::class, 'updateStok'])->name('items.updateStok');
        Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
        Route::get('/reports/rekap', [ReportController::class, 'rekap'])->name('reports.rekap');
        Route::get('/reports/daily', [ReportController::class, 'dailyReport'])->name('reports.daily');
        Route::patch('/orders/{order}/cancel', [ReportController::class, 'cancel'])->name('orders.cancel');

        // Export PDF Routes
        Route::get('/reports/export-pdf', [ReportController::class, 'exportSalesPdf'])->name('reports.exportSalesPdf');
        Route::get('/reports/daily/export-pdf', [ReportController::class, 'exportDailyPdf'])->name('reports.exportDailyPdf');
        Route::get('/reports/rekap/export-pdf', [ReportController::class, 'exportRekapPdf'])->name('reports.exportRekapPdf');
        Route::get('/pengeluaran/export-pdf', [PengeluaranController::class, 'exportPdf'])->name('pengeluaran.exportPdf');

        Route::resource('pengeluaran', PengeluaranController::class);

        Route::get('/pengaturan-toko', [PengaturanTokoController::class, 'edit'])->name('pengaturan-toko.edit');
        Route::put('/pengaturan-toko', [PengaturanTokoController::class, 'update'])->name('pengaturan-toko.update');
    });
});
