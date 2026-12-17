<?php

namespace App\Http\Controllers;

use App\Models\LaporanPekerjaan;
use App\Services\VerifikasiService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class VerifikasiController extends Controller
{
    public function __construct(private readonly VerifikasiService $verifikasiService) {}

    public function index(): JsonResponse
    {
        $laporan = $this->verifikasiService->index();

        return response()->json(['data' => $laporan]);
    }

    /**
     * Riwayat laporan yang sudah diverifikasi — filter per tanggal/bulan/tahun.
     */
    public function riwayat(Request $request): JsonResponse
    {
        $request->validate([
            'tanggal' => 'nullable|date_format:Y-m-d',
            'bulan' => 'nullable|integer|between:1,12',
            'tahun' => 'nullable|integer|min:2020|max:2100',
        ]);

        $laporan = $this->verifikasiService->riwayat($request->only(['tanggal', 'bulan', 'tahun']));

        return response()->json(['data' => $laporan]);
    }

    public function store(Request $request, string $id_laporan): JsonResponse
    {
        $laporan = LaporanPekerjaan::findOrFail($id_laporan);

        $validated = $request->validate([
            'status_verifikasi' => 'required|in:disetujui,minta_revisi,ditolak',
            'catatan_verifikasi' => 'nullable|string|max:500',
        ]);

        try {
            $verifikasi = $this->verifikasiService->store($request->user(), $laporan, $validated);
        } catch (ValidationException $e) {
            $firstMessage = collect($e->errors())->flatten()->first();

            return response()->json(['message' => $firstMessage], 422);
        }

        return response()->json(['data' => $verifikasi]);
    }
}
