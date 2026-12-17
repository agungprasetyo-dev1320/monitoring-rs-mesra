<?php

namespace App\Http\Controllers;

use App\Models\LaporanPekerjaan;
use App\Models\Penugasan;
use App\Models\User;
use App\Services\DashboardService;
use Illuminate\Http\JsonResponse;

class DashboardController extends Controller
{
    public function __construct(private DashboardService $dashboardService) {}

    public function penugasanHariIni(): JsonResponse
    {
        return response()->json(['data' => $this->dashboardService->penugasanHariIni()]);
    }

    public function laporanAreaKotor(): JsonResponse
    {
        return response()->json(['data' => $this->dashboardService->laporanAreaKotor()]);
    }

    // ── Dashboard Manajemen ───────────────────────────────────────

    /**
     * Ringkasan real-time untuk manajemen:
     * - Jumlah petugas aktif
     * - Penugasan hari ini (selesai / belum selesai)
     * - Pekerjaan menunggu verifikasi
     * - Ringkasan kondisi kebersihan (laporan area kotor)
     */
    public function manajemenDashboard(): JsonResponse
    {
        return response()->json(['data' => $this->dashboardService->manajemenDashboard()]);
    }

    /**
     * Statistik kinerja per petugas untuk manajemen.
     * Query param: dari, sampai (opsional — default 30 hari terakhir)
     */
    public function statistikPetugas(): JsonResponse
    {
        $dari = request('dari', now()->subDays(29)->toDateString());
        $sampai = request('sampai', now()->toDateString());

        $petugas = User::where('peran', 'petugas')
            ->orderBy('nama_lengkap')
            ->get(['id', 'nama_lengkap', 'status_aktif']);

        $result = $petugas->map(function (User $p) use ($dari, $sampai) {
            $penugasan = Penugasan::where('id_petugas', $p->id)
                ->whereBetween('tanggal_tugas', [$dari, $sampai])
                ->get(['id', 'status_penugasan']);

            $totalDiberikan = $penugasan->count();
            $totalSelesai = $penugasan->where('status_penugasan', 'selesai')->count();

            // Tugas perlu diperbaiki = laporan yang status-nya minta_revisi
            $perluDiperbaiki = LaporanPekerjaan::whereIn('id_penugasan', $penugasan->pluck('id'))
                ->where('status_laporan', 'minta_revisi')
                ->count();

            $persentase = $totalDiberikan > 0
                ? round(($totalSelesai / $totalDiberikan) * 100, 1)
                : 0.0;

            return [
                'id' => $p->id,
                'nama_lengkap' => $p->nama_lengkap,
                'status_aktif' => $p->status_aktif,
                'tugas_diberikan' => $totalDiberikan,
                'tugas_selesai' => $totalSelesai,
                'perlu_diperbaiki' => $perluDiperbaiki,
                'persentase_penyelesaian' => $persentase,
            ];
        });

        return response()->json([
            'data' => [
                'periode' => ['dari' => $dari, 'sampai' => $sampai],
                'petugas' => $result,
            ],
        ]);
    }
}
