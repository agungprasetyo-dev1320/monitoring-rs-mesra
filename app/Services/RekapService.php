<?php

namespace App\Services;

use App\Models\Area;
use App\Models\LaporanAreaKotor;
use App\Models\LaporanPekerjaan;
use App\Models\Penugasan;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RekapService
{
    /**
     * Validasi periode filter: dari <= sampai.
     *
     * @param  array{dari?: string|null, sampai?: string|null}  $filter
     *
     * @throws ValidationException
     */
    private function validasiPeriode(array $filter): void
    {
        if (! empty($filter['dari']) && ! empty($filter['sampai'])) {
            if ($filter['dari'] > $filter['sampai']) {
                throw ValidationException::withMessages([
                    'dari' => ['Tanggal mulai tidak boleh lebih besar dari tanggal selesai.'],
                ]);
            }
        }
    }

    /**
     * Default: 30 hari terakhir.
     *
     * @param  array{dari?: string|null, sampai?: string|null}  $filter
     * @return array{dari: string, sampai: string}
     */
    private function resolvePeriode(array $filter): array
    {
        return [
            'dari' => $filter['dari'] ?? now()->subDays(29)->toDateString(),
            'sampai' => $filter['sampai'] ?? now()->toDateString(),
        ];
    }

    /**
     * Ringkasan jumlah penugasan per status dalam periode.
     *
     * @param  array{dari?: string|null, sampai?: string|null, id_petugas?: int|null}  $filter
     * @return array<string, mixed>
     *
     * @throws ValidationException
     */
    public function ringkasan(array $filter = []): array
    {
        $this->validasiPeriode($filter);
        $periode = $this->resolvePeriode($filter);

        $query = Penugasan::select('status_penugasan', DB::raw('count(*) as total'))
            ->whereBetween('tanggal_tugas', [$periode['dari'], $periode['sampai']]);

        if (! empty($filter['id_petugas'])) {
            $query->where('id_petugas', $filter['id_petugas']);
        }

        $counts = $query->groupBy('status_penugasan')
            ->pluck('total', 'status_penugasan')
            ->toArray();

        return [
            'periode' => $periode,
            'total' => array_sum($counts),
            'dijadwalkan' => $counts['dijadwalkan'] ?? 0,
            'dikerjakan' => $counts['dikerjakan'] ?? 0,
            'selesai' => $counts['selesai'] ?? 0,
        ];
    }

    /**
     * Rekap penugasan per area dalam periode.
     *
     * @param  array{dari?: string|null, sampai?: string|null, id_petugas?: int|null}  $filter
     * @return array<string, mixed>
     *
     * @throws ValidationException
     */
    public function perArea(array $filter = []): array
    {
        $this->validasiPeriode($filter);
        $periode = $this->resolvePeriode($filter);

        $areas = Area::with([
            'penugasan' => function ($q) use ($periode, $filter): void {
                $q->whereBetween('tanggal_tugas', [$periode['dari'], $periode['sampai']]);
                if (! empty($filter['id_petugas'])) {
                    $q->where('id_petugas', $filter['id_petugas']);
                }
            },
            'laporanAreaKotor' => fn ($q) => $q->whereBetween(
                'waktu_lapor',
                [$periode['dari'].' 00:00:00', $periode['sampai'].' 23:59:59']
            ),
        ])->get();

        return $areas->map(fn ($area) => [
            'id' => $area->id,
            'nama_area' => $area->nama_area,
            'total_penugasan' => $area->penugasan->count(),
            'penugasan_selesai' => $area->penugasan->where('status_penugasan', 'selesai')->count(),
            'laporan_area_kotor' => $area->laporanAreaKotor->count(),
        ])->values()->all();
    }

    /**
     * Riwayat laporan pekerjaan berstatus `disetujui` dalam periode.
     *
     * @param  array{dari?: string|null, sampai?: string|null, id_petugas?: int|null}  $filter
     * @return array<string, mixed>
     *
     * @throws ValidationException
     */
    public function riwayat(array $filter = []): array
    {
        $this->validasiPeriode($filter);
        $periode = $this->resolvePeriode($filter);

        $query = LaporanPekerjaan::where('status_laporan', 'disetujui')
            ->whereBetween('waktu_lapor', [
                $periode['dari'].' 00:00:00',
                $periode['sampai'].' 23:59:59',
            ])
            ->with(['petugas:id,nama_lengkap', 'penugasan.area:id,nama_area']);

        if (! empty($filter['id_petugas'])) {
            $query->where('id_petugas', $filter['id_petugas']);
        }

        $laporans = $query->orderByDesc('waktu_lapor')->get();

        return [
            'periode' => $periode,
            'laporans' => $laporans,
        ];
    }

    /**
     * Monitoring kondisi kebersihan — laporan area kotor untuk manajemen.
     *
     * @param  array{dari?: string|null, sampai?: string|null, status?: string|null}  $filter
     * @return array<string, mixed>
     */
    public function monitoring(array $filter = []): array
    {
        $dari = $filter['dari'] ?? now()->subDays(29)->toDateString();
        $sampai = $filter['sampai'] ?? now()->toDateString();

        $query = LaporanAreaKotor::with([
            'area:id,nama_area,lokasi',
            'pelapor:id,nama_lengkap',
            'petugasDitugaskan:id,nama_lengkap',
        ])
            ->whereBetween('waktu_lapor', [
                $dari.' 00:00:00',
                $sampai.' 23:59:59',
            ])
            ->orderByDesc('waktu_lapor');

        if (! empty($filter['status'])) {
            $query->where('status_tindak_lanjut', $filter['status']);
        }

        $laporan = $query->get();

        $areaFrequency = $laporan->groupBy('id_area')
            ->map(fn ($items) => [
                'id_area' => $items->first()->id_area,
                'nama_area' => $items->first()->area?->nama_area ?? '-',
                'lokasi' => $items->first()->area?->lokasi,
                'jumlah_laporan' => $items->count(),
                'masih_baru' => $items->where('status_tindak_lanjut', 'baru')->count(),
            ])
            ->values()
            ->sortByDesc('jumlah_laporan')
            ->take(5)
            ->values();

        $statusCounts = $laporan->groupBy('status_tindak_lanjut')->map->count();

        return [
            'periode' => ['dari' => $dari, 'sampai' => $sampai],
            'ringkasan_status' => [
                'baru' => $statusCounts['baru'] ?? 0,
                'diproses' => $statusCounts['diproses'] ?? 0,
                'selesai' => $statusCounts['selesai'] ?? 0,
                'total' => $laporan->count(),
            ],
            'area_sering_dilaporkan' => $areaFrequency,
            'laporans' => $laporan,
        ];
    }

    /**
     * Statistik kinerja per petugas dalam periode.
     *
     * @param  array{dari?: string|null, sampai?: string|null}  $filter
     * @return array<string, mixed>
     *
     * @throws ValidationException
     */
    public function statistikPetugas(array $filter = []): array
    {
        $this->validasiPeriode($filter);
        $periode = $this->resolvePeriode($filter);

        $petugas = User::where('peran', 'petugas')
            ->orderBy('nama_lengkap')
            ->get(['id', 'nama_lengkap', 'status_aktif']);

        $result = $petugas->map(function (User $p) use ($periode): array {
            $penugasan = Penugasan::where('id_petugas', $p->id)
                ->whereBetween('tanggal_tugas', [$periode['dari'], $periode['sampai']])
                ->get(['id', 'status_penugasan']);

            $totalDiberikan = $penugasan->count();
            $totalSelesai = $penugasan->where('status_penugasan', 'selesai')->count();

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

        return [
            'periode' => $periode,
            'petugas' => $result,
        ];
    }
}
