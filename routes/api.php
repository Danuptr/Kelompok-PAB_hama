<?php

use App\Http\Controllers\Api\AbsenController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\GajiController;
use App\Http\Controllers\Api\IzinController;
use App\Http\Controllers\Api\JadwalController;
use App\Http\Controllers\Api\KeuanganController;
use App\Http\Controllers\Api\MenuController;
use App\Http\Controllers\Api\PenjualanController;
use App\Http\Controllers\Api\ProfileController;
use App\Http\Controllers\Api\QrController;
use App\Http\Controllers\Api\ShiftController;
use App\Http\Controllers\Api\UserController;
use Illuminate\Support\Facades\Route;

Route::get('/ping', fn () => response()->json(['success' => true, 'message' => 'pong', 'data' => null]));

// Publik
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');

Route::middleware(['auth:sanctum', 'active'])->group(function () {
    // Semua role
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/me', [ProfileController::class, 'show']);
    Route::put('/me', [ProfileController::class, 'update']);
    Route::put('/me/password', [ProfileController::class, 'updatePassword']);
    Route::get('/shifts', [ShiftController::class, 'index']);

    // Menu & Kasir (owner & karyawan)
    Route::get('/menus', [MenuController::class, 'index']);
    Route::get('/menus/{menu}', [MenuController::class, 'show']);
    Route::patch('/menus/{menu}/stok', [MenuController::class, 'updateStok']);
    Route::get('/penjualan/hari-ini', [PenjualanController::class, 'hariIni']);
    Route::put('/penjualan/hari-ini', [PenjualanController::class, 'simpan']);

    // Karyawan
    Route::middleware('role:karyawan')->group(function () {
        Route::get('/me/jadwal', [JadwalController::class, 'mine']);
        Route::post('/absen/checkin', [AbsenController::class, 'checkin']);
        Route::post('/izin', [IzinController::class, 'store']);
        Route::get('/me/izin', [IzinController::class, 'mine']);
        Route::get('/me/gaji', [GajiController::class, 'mine']);
    });

    // Owner
    Route::middleware('role:owner')->group(function () {
        // User
        Route::get('/users', [UserController::class, 'index']);
        Route::post('/users', [UserController::class, 'store']);
        Route::get('/users/{user}', [UserController::class, 'show']);
        Route::put('/users/{user}', [UserController::class, 'update']);
        Route::put('/users/{user}/password', [UserController::class, 'resetPassword']);
        Route::patch('/users/{user}/approve', [UserController::class, 'approve']);
        Route::delete('/users/{user}/reject', [UserController::class, 'reject']);
        Route::patch('/users/{user}/status', [UserController::class, 'updateStatus']);

        // Menu
        Route::post('/menus', [MenuController::class, 'store']);
        Route::put('/menus/{menu}', [MenuController::class, 'update']);
        Route::delete('/menus/{menu}', [MenuController::class, 'destroy']);

        // Penjualan
        Route::post('/penjualan/hari-ini/tutup', [PenjualanController::class, 'tutup']);
        Route::get('/penjualan', [PenjualanController::class, 'index']);
        Route::get('/penjualan/{penjualan}', [PenjualanController::class, 'show'])->whereNumber('penjualan');

        // Shift
        Route::post('/shifts', [ShiftController::class, 'store']);
        Route::put('/shifts/{shift}', [ShiftController::class, 'update']);
        Route::delete('/shifts/{shift}', [ShiftController::class, 'destroy']);

        // Jadwal
        Route::get('/jadwal', [JadwalController::class, 'index']);
        Route::post('/jadwal', [JadwalController::class, 'store']);
        Route::delete('/jadwal/{jadwal}', [JadwalController::class, 'destroy']);

        // QR absen
        Route::get('/qr', [QrController::class, 'show']);
        Route::post('/qr/refresh', [QrController::class, 'refresh']);

        // Izin/sakit
        Route::get('/izin', [IzinController::class, 'index']);
        Route::patch('/izin/{izin}/approve', [IzinController::class, 'approve']);
        Route::patch('/izin/{izin}/reject', [IzinController::class, 'reject']);

        // Gaji
        Route::get('/gaji', [GajiController::class, 'index']);
        Route::patch('/gaji/{gaji}/bonus', [GajiController::class, 'bonus']);
        Route::patch('/gaji/{gaji}/bayar', [GajiController::class, 'bayar']);

        // Keuangan
        Route::get('/saldo', [KeuanganController::class, 'saldo']);
        Route::get('/transaksi', [KeuanganController::class, 'index']);
        Route::post('/transaksi', [KeuanganController::class, 'store']);
        Route::put('/transaksi/{transaksi}', [KeuanganController::class, 'update']);
        Route::delete('/transaksi/{transaksi}', [KeuanganController::class, 'destroy']);
    });
});
