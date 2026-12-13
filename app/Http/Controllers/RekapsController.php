<?php

namespace App\Http\Controllers;

use App\Models\Area;
use App\Models\LaporanAreaKotor;
use App\Models\LaporanPekerjaan;
use App\Models\Penugasan;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class RekapsController extends Controller
{
    private function validatePeriode(Request $request): ?JsonResponse
    {
        $request->validate([
            'dari' => 'required|date',
            'sampai' => 'required|date',
            'id_petugas' => 'nullable|integer|exists:users,id',
        ]);

        if ($request->dari > $request->sampai) {
            return response()->json([
                'message' => 'Rentang tanggal tidak valid.',
                'errors' => ['dari' => ['Tanggal mulai tidak boleh lebih besar dari tanggal selesai.']],
            ], 422);
        }

        return null;
    }

    public function ringkasan(Request $request): JsonResponse
    {
        $error = $this->validatePeriode($request);
        if ($error) {
            return $error;
        }

        $query = Penugasan::select('status_penugasan', DB::raw('count(*) as total'))
            ->whereBetween('tanggal_tugas', [$request->dari, $request->sampai]);

        if ($request->filled('id_petugas')) {
            $query->where('id_petugas', $request->id_petugas);
        }

        $counts = $query->groupBy('status_penugasan')
            ->pluck('total', 'status_penugasan')
            ->toArray();

        return response()->json([
            'data' => [
                'periode' => ['dari' => $request->dari, 'sampai' => $request->sampai],
                'total' => array_sum($counts),
                'dijadwalkan' => $counts['dijadwalkan'] ?? 0,
                'dikerjakan' => $counts['dikerjakan'] ?? 0,
                'selesai' => $counts['selesai'] ?? 0,
            ],
        ]);
    }

    public function perArea(Request $request): JsonResponse
    {
        $error = $this->validatePeriode($request);
        if ($error) {
            return $error;
        }

        $areas = Area::with([
            'penugasan' => function ($q) use ($request) {
                $q->whereBetween('tanggal_tugas', [$request->dari, $request->sampai]);
                if ($request->filled('id_petugas')) {
                    $q->where('id_petugas', $request->id_petugas);
                }
            },
            'laporanAreaKotor' => fn ($q) => $q->whereBetween(
                'waktu_lapor',
                [$request->dari.' 00:00:00', $request->sampai.' 23:59:59']
            ),
        ])->get();

        $result = $areas->map(fn ($area) => [
            'id' => $area->id,
            'nama_area' => $area->nama_area,
            'total_penugasan' => $area->penugasan->count(),
            'penugasan_selesai' => $area->penugasan->where('status_penugasan', 'selesai')->count(),
            'laporan_area_kotor' => $area->laporanAreaKotor->count(),
        ]);

        return response()->json([
            'data' => [
                'periode' => ['dari' => $request->dari, 'sampai' => $request->sampai],
                'areas' => $result,
            ],
        ]);
    }

    public function riwayat(Request $request): JsonResponse
    {
        $error = $this->validatePeriode($request);
        if ($error) {
            return $error;
        }

        $query = LaporanPekerjaan::where('status_laporan', 'disetujui')
            ->whereBetween('waktu_lapor', [
                $request->dari.' 00:00:00',
                $request->sampai.' 23:59:59',
            ])
            ->with([
                'petugas:id,nama_lengkap',
                'penugasan.area:id,nama_area',
            ]);

        if ($request->filled('id_petugas')) {
            $query->where('id_petugas', $request->id_petugas);
        }

        $laporan = $query->orderBy('waktu_lapor', 'desc')
            ->get()
            ->map(fn ($l) => [
                'id' => $l->id,
                'waktu_lapor' => $l->waktu_lapor,
                'petugas' => $l->petugas?->nama_lengkap,
                'area' => $l->penugasan?->area?->nama_area,
                'catatan' => $l->catatan_pekerjaan,
            ]);

        return response()->json([
            'data' => [
                'periode' => ['dari' => $request->dari, 'sampai' => $request->sampai],
                'riwayat' => $laporan,
            ],
        ]);
    }

    /**
     * Monitoring kondisi kebersihan — laporan area kotor untuk manajemen.
     * Menampilkan semua laporan area kotor + area yang paling sering dilaporkan.
     */
    public function monitoringKebersihan(Request $request): JsonResponse
    {
        $request->validate([
            'dari' => 'nullable|date',
            'sampai' => 'nullable|date',
            'status' => 'nullable|in:baru,diproses,selesai',
        ]);

        $dari = $request->get('dari', now()->subDays(29)->toDateString());
        $sampai = $request->get('sampai', now()->toDateString());

        // Semua laporan dalam rentang waktu
        $query = LaporanAreaKotor::with([
            'area:id,nama_area,lokasi',
            'pelapor:id,nama_lengkap',
            'petugasDitugaskan:id,nama_lengkap',
        ])
        ->whereBetween('waktu_lapor', [
            $dari.' 00:00:00',
            $sampai.' 23:59:59',
        ])
        ->orderBy('waktu_lapor', 'desc');

        if ($request->filled('status')) {
            $query->where('status_tindak_lanjut', $request->status);
        }

        $laporan = $query->get();

        // Area paling sering dilaporkan (top 5)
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

        // Ringkasan status
        $statusCounts = $laporan->groupBy('status_tindak_lanjut')
            ->map->count();

        return response()->json([
            'data' => [
                'periode' => ['dari' => $dari, 'sampai' => $sampai],
                'ringkasan_status' => [
                    'baru' => $statusCounts['baru'] ?? 0,
                    'diproses' => $statusCounts['diproses'] ?? 0,
                    'selesai' => $statusCounts['selesai'] ?? 0,
                    'total' => $laporan->count(),
                ],
                'area_sering_dilaporkan' => $areaFrequency,
                'laporan' => $laporan,
            ],
        ]);
    }
}
