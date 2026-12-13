<?php

namespace App\Http\Controllers;

use App\Models\LaporanAreaKotor;
use App\Models\LaporanPekerjaan;
use App\Models\Penugasan;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function penugasanHariIni(): JsonResponse
    {
        $today = now()->toDateString();

        $counts = Penugasan::select('status_penugasan', DB::raw('count(*) as total'))
            ->whereDate('tanggal_tugas', $today)
            ->groupBy('status_penugasan')
            ->pluck('total', 'status_penugasan')
            ->toArray();

        return response()->json([
            'data' => [
                'tanggal' => $today,
                'dijadwalkan' => $counts['dijadwalkan'] ?? 0,
                'dikerjakan' => $counts['dikerjakan'] ?? 0,
                'selesai' => $counts['selesai'] ?? 0,
                'total' => array_sum($counts),
            ],
        ]);
    }

    public function laporanAreaKotor(): JsonResponse
    {
        $counts = LaporanAreaKotor::select('status_tindak_lanjut', DB::raw('count(*) as total'))
            ->groupBy('status_tindak_lanjut')
            ->pluck('total', 'status_tindak_lanjut')
            ->toArray();

        return response()->json([
            'data' => [
                'baru' => $counts['baru'] ?? 0,
                'diproses' => $counts['diproses'] ?? 0,
                'selesai' => $counts['selesai'] ?? 0,
                'total' => array_sum($counts),
            ],
        ]);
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
        $today = now()->toDateString();

        // Petugas aktif
        $petugasAktif = User::where('peran', 'petugas')
            ->where('status_aktif', true)
            ->count();

        $petugasTotal = User::where('peran', 'petugas')->count();

        // Penugasan hari ini
        $penugasanCounts = Penugasan::select('status_penugasan', DB::raw('count(*) as total'))
            ->whereDate('tanggal_tugas', $today)
            ->groupBy('status_penugasan')
            ->pluck('total', 'status_penugasan')
            ->toArray();

        $tugasSelesai = $penugasanCounts['selesai'] ?? 0;
        $tugasDijadwalkan = $penugasanCounts['dijadwalkan'] ?? 0;
        $tugasDikerjakan = $penugasanCounts['dikerjakan'] ?? 0;
        $tugasTotal = array_sum($penugasanCounts);
        $tugasBelumSelesai = $tugasDijadwalkan + $tugasDikerjakan;

        // Pekerjaan menunggu verifikasi
        $menungguVerifikasi = LaporanPekerjaan::where('status_laporan', 'menunggu')->count();

        // Kondisi kebersihan (laporan area kotor)
        $kebersihan = LaporanAreaKotor::select('status_tindak_lanjut', DB::raw('count(*) as total'))
            ->groupBy('status_tindak_lanjut')
            ->pluck('total', 'status_tindak_lanjut')
            ->toArray();

        return response()->json([
            'data' => [
                'tanggal' => $today,
                'petugas' => [
                    'aktif' => $petugasAktif,
                    'total' => $petugasTotal,
                ],
                'penugasan_hari_ini' => [
                    'total' => $tugasTotal,
                    'selesai' => $tugasSelesai,
                    'belum_selesai' => $tugasBelumSelesai,
                    'dijadwalkan' => $tugasDijadwalkan,
                    'dikerjakan' => $tugasDikerjakan,
                ],
                'menunggu_verifikasi' => $menungguVerifikasi,
                'kondisi_kebersihan' => [
                    'baru' => $kebersihan['baru'] ?? 0,
                    'diproses' => $kebersihan['diproses'] ?? 0,
                    'selesai' => $kebersihan['selesai'] ?? 0,
                    'total' => array_sum($kebersihan),
                ],
            ],
        ]);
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
