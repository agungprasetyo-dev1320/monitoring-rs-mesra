<?php

namespace App\Services;

use App\Models\LaporanAreaKotor;
use App\Models\LaporanPekerjaan;
use App\Models\Penugasan;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class DashboardService
{
    /**
     * Agregasi dasbor untuk satu petugas yang sedang login.
     *
     * Semua kueri dibatasi `id_petugas = $user->id` dan,
     * untuk penugasan, `tanggal_tugas = today()`.
     *
     * @return array{
     *     kartuTugas: array{dijadwalkan: int, dikerjakan: int, selesai: int, total: int},
     *     kartuLaporan: array{menunggu: int, minta_revisi: int, disetujui: int, ditolak: int},
     *     tugasHariIni: Collection,
     * }
     */
    public function petugasDashboard(User $user): array
    {
        $today = now()->toDateString();

        // Hitung per Status_Penugasan untuk petugas ini hari ini
        $tugasCounts = Penugasan::where('id_petugas', $user->id)
            ->whereDate('tanggal_tugas', $today)
            ->select('status_penugasan', DB::raw('count(*) as total'))
            ->groupBy('status_penugasan')
            ->pluck('total', 'status_penugasan')
            ->toArray();

        // Hitung per Status_Laporan untuk semua laporan petugas ini
        $laporanCounts = LaporanPekerjaan::where('id_petugas', $user->id)
            ->select('status_laporan', DB::raw('count(*) as total'))
            ->groupBy('status_laporan')
            ->pluck('total', 'status_laporan')
            ->toArray();

        // Koleksi tugas hari ini untuk petugas ini dengan relasi area
        $tugasHariIni = Penugasan::where('id_petugas', $user->id)
            ->whereDate('tanggal_tugas', $today)
            ->with('area:id,nama_area,kode_area')
            ->orderBy('jam_mulai_rencana')
            ->get();

        return [
            'kartuTugas' => [
                'dijadwalkan' => $tugasCounts['dijadwalkan'] ?? 0,
                'dikerjakan' => $tugasCounts['dikerjakan'] ?? 0,
                'selesai' => $tugasCounts['selesai'] ?? 0,
                'total' => array_sum($tugasCounts),
            ],
            'kartuLaporan' => [
                'menunggu' => $laporanCounts['menunggu'] ?? 0,
                'minta_revisi' => $laporanCounts['minta_revisi'] ?? 0,
                'disetujui' => $laporanCounts['disetujui'] ?? 0,
                'ditolak' => $laporanCounts['ditolak'] ?? 0,
            ],
            'tugasHariIni' => $tugasHariIni,
        ];
    }

    /**
     * Jumlah penugasan hari ini per status (semua petugas).
     *
     * Identik dengan logika `DashboardController::penugasanHariIni()`.
     *
     * @return array{tanggal: string, dijadwalkan: int, dikerjakan: int, selesai: int, total: int}
     */
    public function penugasanHariIni(): array
    {
        $today = now()->toDateString();

        $counts = Penugasan::select('status_penugasan', DB::raw('count(*) as total'))
            ->whereDate('tanggal_tugas', $today)
            ->groupBy('status_penugasan')
            ->pluck('total', 'status_penugasan')
            ->toArray();

        return [
            'tanggal' => $today,
            'dijadwalkan' => $counts['dijadwalkan'] ?? 0,
            'dikerjakan' => $counts['dikerjakan'] ?? 0,
            'selesai' => $counts['selesai'] ?? 0,
            'total' => array_sum($counts),
        ];
    }

    /**
     * Jumlah laporan area kotor per status tindak lanjut.
     *
     * Identik dengan logika `DashboardController::laporanAreaKotor()`.
     *
     * @return array{baru: int, diproses: int, selesai: int, total: int}
     */
    public function laporanAreaKotor(): array
    {
        $counts = LaporanAreaKotor::select('status_tindak_lanjut', DB::raw('count(*) as total'))
            ->groupBy('status_tindak_lanjut')
            ->pluck('total', 'status_tindak_lanjut')
            ->toArray();

        return [
            'baru' => $counts['baru'] ?? 0,
            'diproses' => $counts['diproses'] ?? 0,
            'selesai' => $counts['selesai'] ?? 0,
            'total' => array_sum($counts),
        ];
    }

    /**
     * Jumlah laporan pekerjaan yang menunggu verifikasi.
     */
    public function menungguVerifikasi(): int
    {
        return LaporanPekerjaan::where('status_laporan', 'menunggu')->count();
    }

    /**
     * Ringkasan real-time untuk dasbor manajemen.
     *
     * Identik dengan logika `DashboardController::manajemenDashboard()`.
     *
     * @return array{
     *     tanggal: string,
     *     petugas: array{aktif: int, total: int},
     *     penugasan_hari_ini: array{total: int, selesai: int, belum_selesai: int, dijadwalkan: int, dikerjakan: int},
     *     menunggu_verifikasi: int,
     *     kondisi_kebersihan: array{baru: int, diproses: int, selesai: int, total: int},
     * }
     */
    public function manajemenDashboard(): array
    {
        $today = now()->toDateString();

        $petugasAktif = User::where('peran', 'petugas')
            ->where('status_aktif', true)
            ->count();

        $petugasTotal = User::where('peran', 'petugas')->count();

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

        $menungguVerifikasi = LaporanPekerjaan::where('status_laporan', 'menunggu')->count();

        $kebersihan = LaporanAreaKotor::select('status_tindak_lanjut', DB::raw('count(*) as total'))
            ->groupBy('status_tindak_lanjut')
            ->pluck('total', 'status_tindak_lanjut')
            ->toArray();

        return [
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
        ];
    }
}
