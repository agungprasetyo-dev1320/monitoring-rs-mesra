<?php

use App\Http\Controllers\Web\AuthSessionController;
use App\Http\Controllers\Web\DashboardController;
use App\Http\Controllers\Web\JadwalController;
use App\Http\Controllers\Web\KelolaAreaController;
use App\Http\Controllers\Web\KelolaPenugasanController;
use App\Http\Controllers\Web\KelolaPetugasController;
use App\Http\Controllers\Web\ManajemenController;
use App\Http\Controllers\Web\MonitoringKekuranganController;
use App\Http\Controllers\Web\MonitoringSupervisorController;
use App\Http\Controllers\Web\PetugasAreaKotorController;
use App\Http\Controllers\Web\PetugasKekuranganController;
use App\Http\Controllers\Web\PetugasLaporanPekerjaanController;
use App\Http\Controllers\Web\PetugasRiwayatController;
use App\Http\Controllers\Web\PetugasTugasController;
use App\Http\Controllers\Web\ProfilController;
use App\Http\Controllers\Web\VerifikasiWebController;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

// ─── Rute root ───────────────────────────────────────────────────────────────
Route::get('/', function () {
    if (! Auth::check()) {
        return redirect()->route('login');
    }

    /** @var User $user */
    $user = Auth::user();

    return redirect()->route(match ($user->peran) {
        'supervisor' => 'supervisor.dashboard',
        'manajemen' => 'manajemen.dashboard',
        default => 'petugas.dashboard',
    });
});

// ─── Autentikasi sesi ─────────────────────────────────────────────────────────
Route::get('/login', [AuthSessionController::class, 'showLoginForm'])->name('login');
Route::post('/login', [AuthSessionController::class, 'attempt'])->name('login.attempt');
Route::post('/logout', [AuthSessionController::class, 'destroy'])->middleware('auth')->name('logout');

// ─── Profil (semua peran yang sudah login) ────────────────────────────────────
Route::get('/profil', [ProfilController::class, 'show'])->middleware('auth')->name('profil.show');

// ─── Petugas ──────────────────────────────────────────────────────────────────
Route::prefix('petugas')->middleware(['auth', 'role:petugas'])->group(function () {

    // Dasbor
    Route::get('/', [DashboardController::class, 'petugas'])->name('petugas.dashboard');

    // Tugas
    Route::get('/tugas', [PetugasTugasController::class, 'index'])->name('petugas.tugas.index');
    Route::get('/tugas/{penugasan}', [PetugasTugasController::class, 'show'])->name('petugas.tugas.show');
    Route::post('/tugas/{penugasan}/mulai', [PetugasTugasController::class, 'mulai'])->name('petugas.tugas.mulai');

    // Laporan pekerjaan
    Route::post('/laporan-pekerjaan', [PetugasLaporanPekerjaanController::class, 'store'])->name('petugas.laporan.store');
    Route::post('/laporan-pekerjaan/{laporan}', [PetugasLaporanPekerjaanController::class, 'update'])->name('petugas.laporan.update');
    Route::delete('/laporan-pekerjaan/{laporan}', [PetugasLaporanPekerjaanController::class, 'destroy'])->name('petugas.laporan.destroy');

    // Laporan area kotor
    Route::get('/area-kotor', [PetugasAreaKotorController::class, 'index'])->name('petugas.areakotor.index');
    Route::get('/area-kotor/buat', [PetugasAreaKotorController::class, 'create'])->name('petugas.areakotor.create');
    Route::post('/area-kotor', [PetugasAreaKotorController::class, 'store'])->name('petugas.areakotor.store');
    Route::post('/area-kotor/{laporan}/foto-bersih', [PetugasAreaKotorController::class, 'bersih'])->name('petugas.areakotor.bersih');

    // Laporan kekurangan
    Route::get('/kekurangan', [PetugasKekuranganController::class, 'index'])->name('petugas.kekurangan.index');
    Route::get('/kekurangan/buat', [PetugasKekuranganController::class, 'create'])->name('petugas.kekurangan.create');
    Route::post('/kekurangan', [PetugasKekuranganController::class, 'store'])->name('petugas.kekurangan.store');
    Route::delete('/kekurangan/{laporan}', [PetugasKekuranganController::class, 'destroy'])->name('petugas.kekurangan.destroy');

    // Riwayat laporan
    Route::get('/riwayat', [PetugasRiwayatController::class, 'index'])->name('petugas.riwayat.index');
});

// ─── Supervisor ───────────────────────────────────────────────────────────────
Route::prefix('supervisor')->middleware(['auth', 'role:supervisor'])->group(function () {

    // Dasbor
    Route::get('/', [DashboardController::class, 'supervisor'])->name('supervisor.dashboard');

    // Kelola petugas
    Route::get('/petugas', [KelolaPetugasController::class, 'index'])->name('supervisor.petugas.index');
    Route::get('/petugas/buat', [KelolaPetugasController::class, 'create'])->name('supervisor.petugas.create');
    Route::post('/petugas', [KelolaPetugasController::class, 'store'])->name('supervisor.petugas.store');
    Route::get('/petugas/{user}/edit', [KelolaPetugasController::class, 'edit'])->name('supervisor.petugas.edit');
    Route::put('/petugas/{user}', [KelolaPetugasController::class, 'update'])->name('supervisor.petugas.update');
    Route::patch('/petugas/{user}/status', [KelolaPetugasController::class, 'status'])->name('supervisor.petugas.status');
    Route::patch('/petugas/{user}/reset-password', [KelolaPetugasController::class, 'reset'])->name('supervisor.petugas.reset');
    Route::delete('/petugas/{user}', [KelolaPetugasController::class, 'destroy'])->name('supervisor.petugas.destroy');

    // Kelola area
    Route::get('/area', [KelolaAreaController::class, 'index'])->name('supervisor.area.index');
    Route::get('/area/buat', [KelolaAreaController::class, 'create'])->name('supervisor.area.create');
    Route::post('/area', [KelolaAreaController::class, 'store'])->name('supervisor.area.store');
    Route::get('/area/{area}', [KelolaAreaController::class, 'show'])->name('supervisor.area.show');
    Route::get('/area/{area}/edit', [KelolaAreaController::class, 'edit'])->name('supervisor.area.edit');
    Route::put('/area/{area}', [KelolaAreaController::class, 'update'])->name('supervisor.area.update');
    Route::patch('/area/{area}/status', [KelolaAreaController::class, 'status'])->name('supervisor.area.status');

    // Kelola penugasan
    Route::get('/penugasan', [KelolaPenugasanController::class, 'index'])->name('supervisor.penugasan.index');
    Route::get('/penugasan/buat', [KelolaPenugasanController::class, 'create'])->name('supervisor.penugasan.create');
    Route::post('/penugasan', [KelolaPenugasanController::class, 'store'])->name('supervisor.penugasan.store');
    Route::get('/penugasan/{penugasan}', [KelolaPenugasanController::class, 'show'])->name('supervisor.penugasan.show');
    Route::put('/penugasan/{penugasan}', [KelolaPenugasanController::class, 'update'])->name('supervisor.penugasan.update');
    Route::delete('/penugasan/{penugasan}', [KelolaPenugasanController::class, 'destroy'])->name('supervisor.penugasan.destroy');

    // Penjadwalan bulanan
    Route::get('/penjadwalan', [JadwalController::class, 'index'])->name('supervisor.jadwal.index');

    // Verifikasi laporan — riwayat harus didaftarkan sebelum {laporan} agar tidak bentrok
    Route::get('/verifikasi/riwayat', [VerifikasiWebController::class, 'riwayat'])->name('supervisor.verifikasi.riwayat');
    Route::get('/verifikasi', [VerifikasiWebController::class, 'index'])->name('supervisor.verifikasi.index');
    Route::post('/verifikasi/{laporan}', [VerifikasiWebController::class, 'store'])->name('supervisor.verifikasi.store');

    // Monitoring area kotor (supervisor)
    Route::get('/area-kotor', [MonitoringSupervisorController::class, 'areaKotorIndex'])->name('supervisor.areakotor.index');
    Route::get('/area-kotor/buat', [MonitoringSupervisorController::class, 'areaKotorCreate'])->name('supervisor.areakotor.create');
    Route::post('/area-kotor', [MonitoringSupervisorController::class, 'areaKotorStore'])->name('supervisor.areakotor.store');
    Route::patch('/area-kotor/{laporan}/assign', [MonitoringSupervisorController::class, 'assign'])->name('supervisor.areakotor.assign');
    Route::patch('/area-kotor/{laporan}/status', [MonitoringSupervisorController::class, 'updateStatusAreaKotor'])->name('supervisor.areakotor.status');

    // Monitoring kekurangan (supervisor)
    Route::get('/kekurangan', [MonitoringKekuranganController::class, 'index'])->name('supervisor.kekurangan.index');
    Route::patch('/kekurangan/{laporan}/status', [MonitoringKekuranganController::class, 'updateStatus'])->name('supervisor.kekurangan.status');
});

// ─── Manajemen ────────────────────────────────────────────────────────────────
Route::prefix('manajemen')->middleware(['auth', 'role:manajemen'])->group(function () {

    // Dasbor
    Route::get('/', [DashboardController::class, 'manajemen'])->name('manajemen.dashboard');

    // Halaman fitur manajemen
    Route::get('/monitoring', [ManajemenController::class, 'monitoring'])->name('manajemen.monitoring.index');
    Route::get('/statistik-petugas', [ManajemenController::class, 'statistik'])->name('manajemen.statistik.index');
    Route::get('/rekap', [ManajemenController::class, 'rekap'])->name('manajemen.rekap.index');
});
