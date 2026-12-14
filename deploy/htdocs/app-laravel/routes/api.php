<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\BarangController;
use App\Http\Controllers\Api\CheckoutController;
use App\Http\Controllers\Api\KeranjangController;
use App\Http\Controllers\Api\LaporanController;
use App\Http\Controllers\Api\MutasiStokController;
use App\Http\Controllers\Api\PembayaranController;
use App\Http\Controllers\Api\TransaksiController;
use Illuminate\Support\Facades\Route;

Route::post('/login', [AuthController::class, 'login']);

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/me', [AuthController::class, 'me']);

    Route::get('/barang', [BarangController::class, 'index']);
    Route::get('/barang/{barang}', [BarangController::class, 'show']);

    Route::post('/keranjang/hitung', [KeranjangController::class, 'hitung']);

    Route::get('/pembayaran/metode', [PembayaranController::class, 'metode']);

    Route::get('/laporan/penjualan', [LaporanController::class, 'penjualan']);

    Route::get('/laporan/export/excel', [LaporanController::class, 'exportExcel']);

    Route::get('/laporan/export/pdf', [LaporanController::class, 'exportPdf']);

    Route::post('/checkout', [CheckoutController::class, 'store']);
    Route::post('/online/checkout', [CheckoutController::class, 'online']);

    Route::get('/transaksi', [TransaksiController::class, 'index']);
    Route::get('/transaksi/{no_transaksi}', [TransaksiController::class, 'show']);

    Route::get('/mutasi-stok', [MutasiStokController::class, 'index']);
});
