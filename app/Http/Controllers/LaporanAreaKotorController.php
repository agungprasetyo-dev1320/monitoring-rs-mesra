<?php

namespace App\Http\Controllers;

use App\Models\LaporanAreaKotor;
use App\Services\LaporanAreaKotorService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class LaporanAreaKotorController extends Controller
{
    public function __construct(private LaporanAreaKotorService $service) {}

    // ── Shared ────────────────────────────────────────────────────

    private function withRelations(): Builder
    {
        return LaporanAreaKotor::with([
            'area:id,nama_area,kode_area,lokasi',
            'pelapor:id,nama_lengkap',
            'petugasDitugaskan:id,nama_lengkap',
        ]);
    }

    // ── Index (supervisor) ────────────────────────────────────────

    public function index(): JsonResponse
    {
        $laporan = $this->withRelations()
            ->orderBy('waktu_lapor', 'desc')
            ->get();

        return response()->json(['data' => $laporan]);
    }

    // ── Index milik petugas ───────────────────────────────────────

    public function indexSaya(Request $request): JsonResponse
    {
        $laporan = $this->withRelations()
            ->where(function ($q) use ($request) {
                $q->where('id_pelapor', $request->user()->id)
                    ->orWhere('id_petugas_ditugaskan', $request->user()->id);
            })
            ->orderBy('waktu_lapor', 'desc')
            ->get();

        return response()->json(['data' => $laporan]);
    }

    // ── Store ─────────────────────────────────────────────────────

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'id_area' => 'required|integer|exists:areas,id',
            'deskripsi_kondisi' => 'required|string|min:10|max:500',
            'foto' => 'required|file|mimes:jpeg,jpg,png,webp|max:5120',
            'prioritas' => 'required|in:rendah,normal,tinggi,darurat',
            'id_petugas_ditugaskan' => 'nullable|integer|exists:users,id',
        ]);

        $laporan = $this->service->store($request->user(), $data, $request->file('foto'));

        $laporan->load(['area:id,nama_area', 'pelapor:id,nama_lengkap', 'petugasDitugaskan:id,nama_lengkap']);

        return response()->json(['data' => $laporan], 201);
    }

    // ── Show ──────────────────────────────────────────────────────

    public function show(Request $request, string $id): JsonResponse
    {
        $laporan = $this->withRelations()->findOrFail($id);

        if ($request->user()->peran === 'petugas') {
            $userId = $request->user()->id;
            $boleh = $laporan->id_pelapor === $userId
                || $laporan->id_petugas_ditugaskan === $userId;

            if (! $boleh) {
                return response()->json(['message' => 'Akses ditolak.'], 403);
            }
        }

        return response()->json(['data' => $laporan]);
    }

    // ── Assign petugas — supervisor ───────────────────────────────

    public function assignPetugas(Request $request, string $id): JsonResponse
    {
        $laporan = LaporanAreaKotor::findOrFail($id);

        $request->validate([
            'id_petugas_ditugaskan' => 'required|integer|exists:users,id',
        ]);

        $laporan = $this->service->assignPetugas($laporan, (int) $request->id_petugas_ditugaskan);

        $laporan->load(['area:id,nama_area', 'pelapor:id,nama_lengkap', 'petugasDitugaskan:id,nama_lengkap']);

        return response()->json(['data' => $laporan]);
    }

    // ── Kirim foto bersih — petugas ───────────────────────────────

    public function kirimFotoBersih(Request $request, string $id): JsonResponse
    {
        $laporan = LaporanAreaKotor::findOrFail($id);

        // Guard checks before validation so we return meaningful HTTP status codes.
        if ($laporan->id_petugas_ditugaskan !== $request->user()->id) {
            return response()->json(['message' => 'Anda tidak ditugaskan untuk laporan ini.'], 403);
        }

        if ($laporan->status_tindak_lanjut === 'selesai') {
            return response()->json(['message' => 'Laporan sudah selesai.'], 422);
        }

        $request->validate([
            'foto_bersih' => 'required|file|mimes:jpeg,jpg,png,webp|max:5120',
        ]);

        $laporan = $this->service->kirimFotoBersih($request->user(), $laporan, $request->file('foto_bersih'));

        $laporan->load(['area:id,nama_area', 'pelapor:id,nama_lengkap', 'petugasDitugaskan:id,nama_lengkap']);

        return response()->json(['data' => $laporan]);
    }

    // ── Update status — supervisor ────────────────────────────────

    public function updateStatus(Request $request, string $id): JsonResponse
    {
        $laporan = LaporanAreaKotor::findOrFail($id);

        $request->validate([
            'status_tindak_lanjut' => 'required|in:diproses,selesai',
        ]);

        try {
            $laporan = $this->service->updateStatus($laporan, $request->status_tindak_lanjut);
        } catch (ValidationException $e) {
            return response()->json([
                'message' => 'Transisi status tidak valid.',
                'errors' => $e->errors(),
            ], 422);
        }

        $laporan->load(['area:id,nama_area', 'pelapor:id,nama_lengkap', 'petugasDitugaskan:id,nama_lengkap']);

        return response()->json(['data' => $laporan]);
    }
}
