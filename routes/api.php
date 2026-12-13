<?php

use App\Http\Controllers\AreaController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\LaporanAreaKotorController;
use App\Http\Controllers\LaporanKekuranganController;
use App\Http\Controllers\LaporanPekerjaanController;
use App\Http\Controllers\PenugasanController;
use App\Http\Controllers\PetugasController;
use App\Http\Controllers\RekapsController;
use App\Http\Controllers\VerifikasiController;
use Illuminate\Support\Facades\Route;

// Public routes
Route::post('/login', [AuthController::class, 'login']);

// Authenticated routes
Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/me', [AuthController::class, 'me']);

    // Area routes
    Route::middleware('role:supervisor')->group(function () {
        Route::get('/areas', [AreaController::class, 'index']);
        Route::post('/areas', [AreaController::class, 'store']);
        Route::get('/areas/{id}', [AreaController::class, 'show']);
        Route::put('/areas/{id}', [AreaController::class, 'update']);
        Route::patch('/areas/{id}/status', [AreaController::class, 'toggleStatus']);
        Route::get('/areas/{id}/qrcode', [AreaController::class, 'qrcode']);
    });
    Route::middleware('role:petugas,supervisor')->group(function () {
        Route::get('/areas/list/aktif', [AreaController::class, 'indexAktif']);
    });
    Route::middleware('role:petugas')->group(function () {
        Route::get('/areas/qrscan/{kode}', [AreaController::class, 'qrscan']);
    });

    // Penugasan routes
    Route::middleware('role:supervisor')->group(function () {
        Route::get('/penugasan', [PenugasanController::class, 'index']);
        Route::post('/penugasan', [PenugasanController::class, 'store']);
        Route::put('/penugasan/{id}', [PenugasanController::class, 'update']);
        Route::delete('/penugasan/{id}', [PenugasanController::class, 'destroy']);
    });
    Route::middleware('role:petugas')->group(function () {
        Route::get('/penugasan/saya', [PenugasanController::class, 'indexSaya']);
        Route::patch('/penugasan/{id}/mulai', [PenugasanController::class, 'mulai']);
    });
    Route::middleware('role:supervisor,petugas')->group(function () {
        Route::get('/penugasan/{id}', [PenugasanController::class, 'show']);
    });

    // Laporan Pekerjaan routes
    Route::middleware('role:supervisor')->group(function () {
        Route::get('/laporan-pekerjaan', [LaporanPekerjaanController::class, 'index']);
    });
    Route::middleware('role:petugas')->group(function () {
        Route::get('/laporan-pekerjaan/saya', [LaporanPekerjaanController::class, 'indexSaya']);
        Route::post('/laporan-pekerjaan', [LaporanPekerjaanController::class, 'store']);
        Route::post('/laporan-pekerjaan/{id}', [LaporanPekerjaanController::class, 'update']);
        Route::delete('/laporan-pekerjaan/{id}', [LaporanPekerjaanController::class, 'destroy']);
    });
    Route::middleware('role:supervisor,petugas')->group(function () {
        Route::get('/laporan-pekerjaan/{id}', [LaporanPekerjaanController::class, 'show']);
    });

    // Verifikasi routes
    Route::middleware('role:supervisor')->group(function () {
        Route::get('/verifikasi', [VerifikasiController::class, 'index']);
        Route::get('/verifikasi/riwayat', [VerifikasiController::class, 'riwayat']);
        Route::post('/verifikasi/{id_laporan}', [VerifikasiController::class, 'store']);
    });

    // Laporan Area Kotor routes
    // PENTING: route statis (/saya) harus sebelum route wildcard (/{id})
    Route::middleware('role:petugas')->get('/laporan-area-kotor/saya', [LaporanAreaKotorController::class, 'indexSaya']);

    Route::middleware('role:supervisor')->group(function () {
        Route::get('/laporan-area-kotor', [LaporanAreaKotorController::class, 'index']);
        Route::patch('/laporan-area-kotor/{id}/status', [LaporanAreaKotorController::class, 'updateStatus']);
        Route::patch('/laporan-area-kotor/{id}/assign', [LaporanAreaKotorController::class, 'assignPetugas']);
    });

    // POST store — supervisor DAN petugas boleh laporkan area kotor
    Route::middleware('role:supervisor,petugas')->post('/laporan-area-kotor', [LaporanAreaKotorController::class, 'store']);

    Route::middleware('role:petugas')->group(function () {
        Route::post('/laporan-area-kotor/{id}/foto-bersih', [LaporanAreaKotorController::class, 'kirimFotoBersih']);
    });
    Route::middleware('role:supervisor,petugas')->group(function () {
        Route::get('/laporan-area-kotor/{id}', [LaporanAreaKotorController::class, 'show']);
    });

    // Laporan Kekurangan routes
    Route::middleware('role:petugas')->get('/laporan-kekurangan/saya', [LaporanKekuranganController::class, 'indexSaya']);
    Route::middleware('role:supervisor')->group(function () {
        Route::get('/laporan-kekurangan', [LaporanKekuranganController::class, 'index']);
        Route::patch('/laporan-kekurangan/{id}/status', [LaporanKekuranganController::class, 'updateStatus']);
    });
    Route::middleware('role:petugas')->group(function () {
        Route::post('/laporan-kekurangan', [LaporanKekuranganController::class, 'store']);
        Route::delete('/laporan-kekurangan/{id}', [LaporanKekuranganController::class, 'destroy']);
    });
    Route::middleware('role:supervisor,petugas')->get('/laporan-kekurangan/{id}', [LaporanKekuranganController::class, 'show']);

    // Dashboard routes
    Route::middleware('role:supervisor')->group(function () {
        Route::get('/dashboard/penugasan-hari-ini', [DashboardController::class, 'penugasanHariIni']);
        Route::get('/dashboard/laporan-area-kotor', [DashboardController::class, 'laporanAreaKotor']);
    });

    // Kelola Petugas routes (Supervisor only)
    Route::middleware('role:supervisor')->group(function () {
        Route::get('/petugas', [PetugasController::class, 'index']);
        Route::post('/petugas', [PetugasController::class, 'store']);
        Route::get('/petugas/{id}', [PetugasController::class, 'show']);
        Route::put('/petugas/{id}', [PetugasController::class, 'update']);
        Route::patch('/petugas/{id}/status', [PetugasController::class, 'toggleStatus']);
        Route::patch('/petugas/{id}/reset-password', [PetugasController::class, 'resetPassword']);
        Route::delete('/petugas/{id}', [PetugasController::class, 'destroy']);
    });

    // Rekap routes
    Route::middleware('role:manajemen')->group(function () {
        Route::get('/rekap/ringkasan', [RekapsController::class, 'ringkasan']);
        Route::get('/rekap/per-area', [RekapsController::class, 'perArea']);
        Route::get('/rekap/riwayat', [RekapsController::class, 'riwayat']);
        Route::get('/rekap/monitoring-kebersihan', [RekapsController::class, 'monitoringKebersihan']);
        Route::get('/manajemen/dashboard', [DashboardController::class, 'manajemenDashboard']);
        Route::get('/manajemen/statistik-petugas', [DashboardController::class, 'statistikPetugas']);
        // Daftar petugas (read-only) untuk filter rekap
        Route::get('/manajemen/petugas', [PetugasController::class, 'index']);
    });
});
