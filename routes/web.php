<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\BarangController;
use App\Http\Controllers\BarangMasukController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\KasirController;
use App\Http\Controllers\KategoriController;
use App\Http\Controllers\LaporanController;
use App\Http\Controllers\LogCheckoutGagalController;
use App\Http\Controllers\MutasiStokController;
use App\Http\Controllers\PengaturanPembayaranController;
use App\Http\Controllers\PenggunaController;
use App\Http\Controllers\PenyesuaianStokController;
use App\Http\Controllers\ProfilController;
use App\Http\Controllers\SaranController;
use App\Http\Controllers\SimulasiOnlineController;
use App\Http\Controllers\SupplierController;
use App\Http\Controllers\TransaksiController;
use Illuminate\Support\Facades\Route;

// Guest routes
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.post');
});

// Protected routes
Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    // Dashboard
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/dashboard/data', [DashboardController::class, 'data'])
        ->name('dashboard.data')->middleware('role:admin');

    // Kategori (Admin only)
    Route::resource('kategori', KategoriController::class)
        ->except(['create', 'show', 'edit'])
        ->middleware('role:admin');

    // Supplier (Admin only)
    Route::resource('supplier', SupplierController::class)
        ->except(['create', 'show', 'edit'])
        ->middleware('role:admin');

    // Barang: semua role boleh melihat, hanya admin yang boleh mengubah.
    Route::get('/barang', [BarangController::class, 'index'])->name('barang.index');
    Route::middleware('role:admin')->group(function () {
        Route::post('/barang', [BarangController::class, 'store'])->name('barang.store');
        Route::put('/barang/{barang}', [BarangController::class, 'update'])->name('barang.update');
        Route::delete('/barang/{barang}', [BarangController::class, 'destroy'])->name('barang.destroy');
    });

    // Barang Masuk (Admin only)
    Route::resource('barang-masuk', BarangMasukController::class)
        ->only(['index', 'store', 'edit', 'update', 'destroy'])
        ->middleware('role:admin');

    // Saran combobox barang masuk (Admin only)
    Route::middleware('role:admin')->group(function () {
        Route::get('/admin/saran/barang', [SaranController::class, 'barang'])
            ->name('admin.saran.barang');
        Route::get('/admin/saran/supplier', [SaranController::class, 'supplier'])
            ->name('admin.saran.supplier');
    });

    // Penyesuaian Stok (Admin only)
    Route::resource('penyesuaian-stok', PenyesuaianStokController::class)
        ->only(['index', 'store'])
        ->middleware('role:admin');

    // Kasir
    Route::get('/kasir', [KasirController::class, 'index'])->name('kasir.index');
    Route::get('/kasir/data', [KasirController::class, 'getBarang'])->name('kasir.getBarang');
    Route::post('/kasir/hitung', [KasirController::class, 'hitung'])->name('kasir.hitung');
    Route::post('/kasir/checkout', [KasirController::class, 'checkout'])->name('kasir.checkout');

    // Transaksi
    Route::get('/transaksi', [TransaksiController::class, 'index'])->name('transaksi.index');
    Route::get('/transaksi/{no_transaksi}', [TransaksiController::class, 'show'])->name('transaksi.show');
    Route::get('/transaksi/{no_transaksi}/cetak', [TransaksiController::class, 'cetak'])->name('transaksi.cetak');

    // Mutasi Stok (Admin only)
    Route::get('/mutasi-stok', [MutasiStokController::class, 'index'])
        ->name('mutasi-stok.index')->middleware('role:admin');

    // Log Checkout Gagal (Admin only)
    Route::get('/log-checkout-gagal', [LogCheckoutGagalController::class, 'index'])
        ->name('log-checkout-gagal.index')->middleware('role:admin');

    // Simulasi Online (Admin only)
    Route::get('/simulasi-online', [SimulasiOnlineController::class, 'index'])
        ->name('simulasi-online.index')->middleware('role:admin');
    Route::post('/simulasi-online/checkout', [SimulasiOnlineController::class, 'checkout'])
        ->name('simulasi-online.checkout')->middleware('role:admin');

    // Pengaturan Pembayaran (Admin only)
    Route::get('/pengaturan/pembayaran', [PengaturanPembayaranController::class, 'index'])
        ->name('pengaturan.pembayaran.index')->middleware('role:admin');
    Route::post('/pengaturan/pembayaran', [PengaturanPembayaranController::class, 'update'])
        ->name('pengaturan.pembayaran.update')->middleware('role:admin');
    Route::delete('/pengaturan/pembayaran/qr', [PengaturanPembayaranController::class, 'hapusQr'])
        ->name('pengaturan.pembayaran.hapus-qr')->middleware('role:admin');

    // Laporan (Admin only)
    Route::get('/laporan', [LaporanController::class, 'index'])
        ->name('laporan.index')->middleware('role:admin');
    Route::get('/laporan/stok', [LaporanController::class, 'laporanStok'])
        ->name('laporan.stok')->middleware('role:admin');
    Route::get('/laporan/penjualan', [LaporanController::class, 'laporanPenjualan'])
        ->name('laporan.penjualan')->middleware('role:admin');
    Route::get('/laporan/barang-masuk', [LaporanController::class, 'laporanBarangMasuk'])
        ->name('laporan.barang-masuk')->middleware('role:admin');

    // Export CSV Laporan
    Route::get('/laporan/export/stok-csv', [LaporanController::class, 'exportStokCsv'])
        ->name('laporan.export.stok-csv')->middleware('role:admin');
    Route::get('/laporan/export/penjualan-csv', [LaporanController::class, 'exportPenjualanCsv'])
        ->name('laporan.export.penjualan-csv')->middleware('role:admin');
    Route::get('/laporan/export/barang-masuk-csv', [LaporanController::class, 'exportBarangMasukCsv'])
        ->name('laporan.export.barang-masuk-csv')->middleware('role:admin');

    // Pengguna (Admin only)
    Route::resource('pengguna', PenggunaController::class)
        ->except(['create', 'show', 'edit'])
        ->middleware('role:admin');

    // Profil
    Route::get('/profil', [ProfilController::class, 'index'])->name('profil.index');
    Route::put('/profil', [ProfilController::class, 'update'])->name('profil.update');
    Route::put('/profil/password', [ProfilController::class, 'updatePassword'])->name('profil.password');
});
