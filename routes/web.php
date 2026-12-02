<?php

use App\Http\Controllers\Admin\AdminSessionController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\KatalogController;
use App\Http\Controllers\Admin\PembayaranController;
use App\Http\Controllers\Admin\PesananController;
use App\Http\Controllers\Pelanggan\KatalogController as PelangganKatalogController;
use App\Http\Controllers\Pelanggan\PesananController as PelangganPesananController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect('/admin/login');
});

Route::get('/admin/login', [AdminSessionController::class, 'create'])->name('login');
Route::post('/admin/login', [AdminSessionController::class, 'store'])
    ->middleware('throttle:5,1')
    ->name('admin.login.store');

Route::prefix('pelanggan')->name('pelanggan.')->controller(PelangganKatalogController::class)->group(function () {
    Route::get('/', 'home')->name('home');
    Route::get('/kategori', 'categories')->name('kategori.index');
    Route::get('/produk', 'products')->name('produk.index');
});

Route::prefix('pelanggan')->name('pelanggan.')->group(function () {
    Route::get('/produk/{produk}/pesan', [PelangganPesananController::class, 'create'])
        ->whereNumber('produk')
        ->name('pesanan.create');
    Route::post('/produk/{produk}/pesan', [PelangganPesananController::class, 'store'])
        ->middleware('throttle:5,1')
        ->whereNumber('produk')
        ->name('pesanan.store');
    Route::get('/pesanan/{pesanan}/berhasil', [PelangganPesananController::class, 'success'])
        ->whereNumber('pesanan')
        ->name('pesanan.success');
});

Route::middleware('auth:admin')->group(function () {
    Route::post('/admin/logout', [AdminSessionController::class, 'destroy'])->name('admin.logout');
    Route::get('/admin/search', [DashboardController::class, 'search'])->name('admin.search');
    Route::get('/admin/notifications', [DashboardController::class, 'notifications'])->name('admin.notifications');
    Route::get('/admin/dashboard/data', [DashboardController::class, 'data'])->name('admin.dashboard.data');
    Route::put('/admin/dashboard/quota', [DashboardController::class, 'updateQuota'])->name('admin.dashboard.quota.update');

    Route::get('/admin/pembayaran', [PembayaranController::class, 'index'])->name('admin.pembayaran.index');
    Route::get('/admin/pembayaran/{pembayaran}/bukti', [PembayaranController::class, 'proof'])
        ->whereNumber('pembayaran')
        ->name('admin.pembayaran.proof');
    Route::get('/admin/pembayaran/{pembayaran}/unduh', [PembayaranController::class, 'download'])
        ->whereNumber('pembayaran')
        ->name('admin.pembayaran.download');
    Route::post('/admin/pembayaran/{pembayaran}/approve', [PembayaranController::class, 'approve'])
        ->whereNumber('pembayaran')
        ->name('admin.pembayaran.approve');
    Route::post('/admin/pembayaran/{pembayaran}/reject', [PembayaranController::class, 'reject'])
        ->whereNumber('pembayaran')
        ->name('admin.pembayaran.reject');

    Route::post('/admin/katalog', [KatalogController::class, 'store'])->name('admin.katalog.store');
    Route::put('/admin/katalog/{produk}', [KatalogController::class, 'update'])
        ->whereNumber('produk')
        ->name('admin.katalog.update');
    Route::patch('/admin/katalog/{produk}/availability', [KatalogController::class, 'updateAvailability'])
        ->whereNumber('produk')
        ->name('admin.katalog.availability.update');
    Route::get('/admin/katalog', [KatalogController::class, 'index'])->name('admin.katalog.index');

    Route::get('/admin/pesanan/export', [PesananController::class, 'export'])->name('admin.pesanan.export');
    Route::get('/admin/pesanan/{pesanan}', [PesananController::class, 'show'])
        ->whereNumber('pesanan')
        ->name('admin.pesanan.show');
    Route::post('/admin/pesanan/{pesanan}/pembayaran', [PesananController::class, 'recordInstallment'])
        ->whereNumber('pesanan')
        ->name('admin.pesanan.payment.record');
    Route::put('/admin/pesanan/{pesanan}/status', [PesananController::class, 'updateStatus'])
        ->whereNumber('pesanan')
        ->name('admin.pesanan.status.update');
    Route::put('/admin/pesanan/{pesanan}/komposisi', [PesananController::class, 'updateComposition'])
        ->whereNumber('pesanan')
        ->name('admin.pesanan.composition.update');
    Route::get('/admin/pesanan', [PesananController::class, 'index'])->name('admin.pesanan.index');

    Route::get('/admin/dashboard', function () {
        return view('admin.dashboard');
    })->name('admin.dashboard');

    Route::get('/pesanan/kuota-tanggal', [PelangganPesananController::class, 'quotaDates'])
    ->name('pelanggan.pesanan.kuota-tanggal');
});
