<?php

namespace App\Http\Controllers;

use App\Models\Penugasan;
use App\Services\PenugasanService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PenugasanController extends Controller
{
    public function __construct(private readonly PenugasanService $penugasanService) {}

    public function index(Request $request): JsonResponse
    {
        $query = Penugasan::with(['petugas:id,nama_lengkap', 'area:id,nama_area,kode_area']);

        if ($request->filled('status')) {
            $query->where('status_penugasan', $request->status);
        }

        if ($request->filled('tanggal')) {
            $query->where('tanggal_tugas', $request->tanggal);
        }

        $penugasan = $query->orderBy('tanggal_tugas', 'desc')->orderBy('jam_mulai_rencana')->get();

        return response()->json(['data' => $penugasan]);
    }

    public function indexSaya(Request $request): JsonResponse
    {
        $filter = $request->only(['status', 'q']);
        $penugasan = $this->penugasanService->indexSaya($request->user(), $filter);

        return response()->json(['data' => $penugasan]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'id_petugas' => 'required|integer|exists:users,id',
            'id_area' => 'required|integer|exists:areas,id',
            'tanggal_tugas' => 'required|date',
            'jam_mulai_rencana' => 'required|date_format:H:i',
            'jam_selesai_rencana' => 'required|date_format:H:i',
            'instruksi' => 'nullable|string|max:1000',
        ]);

        $validated['id_pembuat'] = $request->user()->id;

        $penugasan = $this->penugasanService->store($validated);

        return response()->json(['data' => $penugasan], 201);
    }

    public function update(Request $request, string $id): JsonResponse
    {
        $penugasan = Penugasan::findOrFail($id);

        $validated = $request->validate([
            'jam_mulai_rencana' => 'required|date_format:H:i',
            'jam_selesai_rencana' => 'required|date_format:H:i',
        ]);

        $penugasan = $this->penugasanService->update($penugasan, $validated);

        return response()->json(['data' => $penugasan]);
    }

    public function destroy(string $id): JsonResponse
    {
        $penugasan = Penugasan::findOrFail($id);

        $this->penugasanService->destroy($penugasan);

        return response()->json(['message' => 'Penugasan berhasil dihapus.']);
    }

    public function mulai(Request $request, string $id): JsonResponse
    {
        $penugasan = Penugasan::with('area')->findOrFail($id);

        $validated = $request->validate([
            'qr_code_data' => 'required|string',
        ]);

        $this->penugasanService->mulai($request->user(), $penugasan, $validated['qr_code_data']);

        $penugasan->load(['area:id,nama_area,kode_area,lokasi', 'petugas:id,nama_lengkap']);

        return response()->json(['data' => $penugasan]);
    }

    public function show(Request $request, string $id): JsonResponse
    {
        $penugasan = Penugasan::with([
            'petugas:id,nama_lengkap',
            'area:id,nama_area,kode_area,lokasi',
            'laporanPekerjaan.foto',
            'laporanPekerjaan.verifikasi',
        ])->findOrFail($id);

        // Petugas hanya bisa akses penugasan miliknya
        if ($request->user()->peran === 'petugas' && $penugasan->id_petugas !== $request->user()->id) {
            return response()->json(['message' => 'Akses ditolak.'], 403);
        }

        return response()->json(['data' => $penugasan]);
    }
}
