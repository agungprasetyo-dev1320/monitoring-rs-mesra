<?php

namespace App\Http\Controllers;

use App\Models\Area;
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

        $counts = Penugasan::select('status_penugasan', DB::raw('count(*) as total'))
            ->whereBetween('tanggal_tugas', [$request->dari, $request->sampai])
            ->groupBy('status_penugasan')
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
            'penugasan' => fn ($q) => $q->whereBetween('tanggal_tugas', [$request->dari, $request->sampai]),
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

        $laporan = LaporanPekerjaan::where('status_laporan', 'disetujui')
            ->whereBetween('waktu_lapor', [
                $request->dari.' 00:00:00',
                $request->sampai.' 23:59:59',
            ])
            ->with([
                'petugas:id,nama_lengkap',
                'penugasan.area:id,nama_area',
            ])
            ->orderBy('waktu_lapor', 'desc')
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
}
