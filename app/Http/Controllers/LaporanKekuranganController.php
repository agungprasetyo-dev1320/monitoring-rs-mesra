<?php

namespace App\Http\Controllers;

use App\Models\LaporanKekurangan;
use App\Services\LaporanKekuranganService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LaporanKekuranganController extends Controller
{
    public function __construct(private LaporanKekuranganService $service) {}

    // ── Shared relations ─────────────────────────────────────────

    private function withRelations()
    {
        return LaporanKekurangan::with([
            'petugas:id,nama_lengkap',
            'foto',
        ]);
    }

    // ── Index — supervisor melihat semua ─────────────────────────

    public function index(Request $request): JsonResponse
    {
        $query = $this->withRelations();

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $laporan = $query->orderBy('waktu_lapor', 'desc')->get();

        return response()->json(['data' => $laporan]);
    }

    // ── Index milik petugas ───────────────────────────────────────

    public function indexSaya(Request $request): JsonResponse
    {
        $laporan = $this->withRelations()
            ->where('id_petugas', $request->user()->id)
            ->orderBy('waktu_lapor', 'desc')
            ->get();

        return response()->json(['data' => $laporan]);
    }

    // ── Show ──────────────────────────────────────────────────────

    public function show(Request $request, string $id): JsonResponse
    {
        $laporan = $this->withRelations()->findOrFail($id);

        // Petugas hanya bisa akses miliknya
        if ($request->user()->peran === 'petugas'
            && $laporan->id_petugas !== $request->user()->id) {
            return response()->json(['message' => 'Akses ditolak.'], 403);
        }

        return response()->json(['data' => $laporan]);
    }

    // ── Store — petugas melaporkan kekurangan ─────────────────────

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'nama_item' => 'required|string|max:200',
            'jumlah_dibutuhkan' => 'required|integer|min:1|max:9999',
            'satuan' => 'required|string|max:50',
            'catatan' => 'nullable|string|max:1000',
            'foto' => 'nullable|array|max:3',
            'foto.*' => 'file|mimes:jpeg,jpg,png,webp|max:5120',
        ]);

        $files = $request->hasFile('foto') ? $request->file('foto') : [];
        $laporan = $this->service->store($request->user(), $validated, $files);

        return response()->json(['data' => $laporan], 201);
    }

    // ── Update status + respons — supervisor ──────────────────────

    public function updateStatus(Request $request, string $id): JsonResponse
    {
        $laporan = LaporanKekurangan::findOrFail($id);

        $validated = $request->validate([
            'status' => 'required|in:diproses,selesai',
            'catatan_respons' => 'nullable|string|max:1000',
        ]);

        $laporan = $this->service->updateStatus(
            $laporan,
            $validated['status'],
            $validated['catatan_respons'] ?? null
        );

        return response()->json(['data' => $laporan]);
    }

    // ── Destroy — petugas hapus laporan berstatus baru ────────────

    public function destroy(Request $request, string $id): JsonResponse
    {
        $laporan = LaporanKekurangan::with('foto')->findOrFail($id);

        if ($laporan->id_petugas !== $request->user()->id) {
            return response()->json(['message' => 'Akses ditolak.'], 403);
        }

        $this->service->destroy($request->user(), $laporan);

        return response()->json(['message' => 'Laporan berhasil dihapus.']);
    }
}
