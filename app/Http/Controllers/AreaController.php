<?php

namespace App\Http\Controllers;

use App\Models\Area;
use App\Models\Penugasan;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class AreaController extends Controller
{
    public function index(): JsonResponse
    {
        $areas = Area::orderBy('nama_area')->get();

        return response()->json(['data' => $areas]);
    }

    public function indexAktif(): JsonResponse
    {
        $areas = Area::where('status_aktif', true)->orderBy('nama_area')->get();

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

        $validated['status_aktif'] = true;
        $validated['qr_code_data'] = 'AREA-'.strtoupper($validated['kode_area']).'-'.strtoupper(Str::random(8));

        $area = Area::create($validated);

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

        $area->update($validated);

        return response()->json(['data' => $area->fresh()]);
    }

    public function toggleStatus(string $id): JsonResponse
    {
        $area = Area::findOrFail($id);
        $area->update(['status_aktif' => ! $area->status_aktif]);

        return response()->json(['data' => $area->fresh()]);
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
        $area = Area::where('qr_code_data', $kode)->first();

        if (! $area) {
            return response()->json(['message' => 'QR Code tidak dikenali oleh sistem.'], 404);
        }

        $penugasanAktif = Penugasan::where('id_area', $area->id)
            ->whereIn('status_penugasan', ['dijadwalkan', 'dikerjakan'])
            ->with('petugas:id,nama_lengkap')
            ->orderBy('tanggal_tugas')
            ->get();

        return response()->json([
            'data' => [
                'area' => $area,
                'penugasan_aktif' => $penugasanAktif,
            ],
        ]);
    }
}
