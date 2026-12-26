<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\DashboardService;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(private DashboardService $dashboardService) {}

    /**
     * Dasbor Petugas — agregasi terbatas pada pengguna yang login hari ini.
     */
    public function petugas(): View
    {
        /** @var User $user */
        $user = auth()->user();

        $data = $this->dashboardService->petugasDashboard($user);

        return view('web.petugas.dashboard', [
            'kartuTugas' => $data['kartuTugas'],
            'kartuLaporan' => $data['kartuLaporan'],
            'namaDepan' => explode(' ', trim($user->nama_lengkap ?? 'Petugas'))[0],
            'now' => now('Asia/Jakarta'),
            'pageTitle' => 'Dasbor',
        ]);
    }

    /**
     * Dasbor Supervisor — penugasan hari ini + area kotor + menunggu verifikasi.
     */
    public function supervisor(): View
    {
        return view('web.supervisor.dashboard', [
            'penugasanHariIni' => $this->dashboardService->penugasanHariIni(),
            'laporanAreaKotor' => $this->dashboardService->laporanAreaKotor(),
            'menungguVerifikasi' => $this->dashboardService->menungguVerifikasi(),
            'now' => now('Asia/Jakarta'),
            'pageTitle' => 'Dasbor',
        ]);
    }

    /**
     * Dasbor Manajemen — ringkasan real-time seluruh sistem.
     */
    public function manajemen(): View
    {
        return view('web.manajemen.dashboard', [
            'data' => $this->dashboardService->manajemenDashboard(),
            'pageTitle' => 'Dasbor',
        ]);
    }
}
