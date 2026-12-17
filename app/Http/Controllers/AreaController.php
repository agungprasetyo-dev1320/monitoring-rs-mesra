<?php

namespace App\Http\Controllers;

use App\Models\Area;
use App\Models\Penugasan;
use App\Services\AreaService;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AreaController extends Controller
{
    public function __construct(private readonly AreaService $areaService) {}

    public function index(): JsonResponse
    {
        $areas = $this->areaService->index();

        return response()->json(['data' => $areas]);
    }

    public function indexAktif(): JsonResponse
    {
        $areas = $this->areaService->index(['aktif' => true]);

        return response()->json(['data' => $areas]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'kode_area' => 'required|string|max:50|unique:areas,kode_area',
            'nama_area' => 'required|string|min:3|max:150|unique:areas,nama_area',
            'jenis_area' => 'required|string|max:100',
            'lokasi' => 'nullable|string|max:255',
            'deskripsi' => 'nullable|string|max:500',
        ]);

        $area = $this->areaService->store($validated);

        return response()->json(['data' => $area], 201);
    }

    public function show(string $id): JsonResponse
    {
        $area = Area::findOrFail($id);

        return response()->json(['data' => $area]);
    }

    public function update(Request $request, string $id): JsonResponse
    {
        $area = Area::findOrFail($id);

        $validated = $request->validate([
            'kode_area' => 'sometimes|string|max:50|unique:areas,kode_area,'.$id,
            'nama_area' => 'sometimes|string|min:3|max:150|unique:areas,nama_area,'.$id,
            'jenis_area' => 'sometimes|string|max:100',
            'lokasi' => 'nullable|string|max:255',
            'deskripsi' => 'nullable|string|max:500',
        ]);

        $area = $this->areaService->update($area, $validated);

        return response()->json(['data' => $area]);
    }

    public function toggleStatus(string $id): JsonResponse
    {
        $area = Area::findOrFail($id);
        $area = $this->areaService->toggleStatus($area);

        return response()->json(['data' => $area]);
    }

    public function qrcode(string $id): JsonResponse
    {
        $area = Area::findOrFail($id);

        return response()->json([
            'data' => [
                'id' => $area->id,
                'nama_area' => $area->nama_area,
                'qr_code_data' => $area->qr_code_data,
            ],
        ]);
    }

    public function qrscan(string $kode): JsonResponse
    {
        try {
            $area = $this->areaService->qrscanResolve($kode);
        } catch (ModelNotFoundException) {
            return response()->json(['message' => 'QR Code tidak dikenali oleh sistem.'], 404);
        }

        $hariIni = now()->toDateString();
        $jamSekarang = now()->format('H:i:s');

        // Semua penugasan hari ini yang belum selesai, urutkan berdasarkan jam mulai.
        $semuaHariIni = Penugasan::where('id_area', $area->id)
            ->where('tanggal_tugas', $hariIni)
            ->whereIn('status_penugasan', ['dijadwalkan', 'dikerjakan'])
            ->with('petugas:id,nama_lengkap')
            ->orderBy('jam_mulai_rencana')
            ->get();

        // Prioritas 1: penugasan yang jam-nya sedang aktif sekarang (toleransi ±15 menit)
        $sedangAktif = $semuaHariIni->filter(function ($p) use ($jamSekarang) {
            $mulaiDenganToleransi = date('H:i:s', strtotime($p->jam_mulai_rencana) - 15 * 60);
            $selesaiDenganToleransi = date('H:i:s', strtotime($p->jam_selesai_rencana) + 15 * 60);

            return $jamSekarang >= $mulaiDenganToleransi && $jamSekarang <= $selesaiDenganToleransi;
        })->values();

        if ($sedangAktif->isNotEmpty()) {
            // Ada shift aktif sekarang — kembalikan hanya shift itu
            $penugasanAktif = $sedangAktif;
        } else {
            // Prioritas 2: shift berikutnya hari ini yang belum dimulai
            $berikutnya = $semuaHariIni->filter(function ($p) use ($jamSekarang) {
                return $p->jam_mulai_rencana > $jamSekarang;
            })->first();

            if ($berikutnya) {
                // Hanya ambil shift berikutnya (bisa lebih dari 1 jika jam mulai sama)
                $penugasanAktif = $semuaHariIni->filter(function ($p) use ($berikutnya) {
                    return $p->jam_mulai_rencana === $berikutnya->jam_mulai_rencana;
                })->values();
            } else {
                // Tidak ada shift — kembalikan kosong
                $penugasanAktif = collect();
            }
        }

        return response()->json([
            'data' => [
                'area' => $area,
                'penugasan_aktif' => $penugasanAktif,
            ],
        ]);
    }
}
