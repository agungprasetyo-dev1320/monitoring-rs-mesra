<?php

namespace App\Http\Controllers;

use App\Models\FotoKekurangan;
use App\Models\LaporanKekurangan;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class LaporanKekuranganController extends Controller
{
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
        $request->validate([
            'nama_item'         => 'required|string|max:200',
            'jumlah_dibutuhkan' => 'required|integer|min:1|max:9999',
            'satuan'            => 'required|string|max:50',
            'catatan'           => 'nullable|string|max:1000',
            'foto'              => 'nullable|array|max:3',
            'foto.*'            => 'file|mimes:jpeg,jpg,png,webp|max:5120',
        ]);

        DB::beginTransaction();
        try {
            $laporan = LaporanKekurangan::create([
                'id_petugas'        => $request->user()->id,
                'nama_item'         => $request->nama_item,
                'jumlah_dibutuhkan' => $request->jumlah_dibutuhkan,
                'satuan'            => $request->satuan,
                'catatan'           => $request->catatan,
                'status'            => 'baru',
                'waktu_lapor'       => now(),
            ]);

            if ($request->hasFile('foto')) {
                foreach ($request->file('foto') as $file) {
                    $ext      = $file->getClientOriginalExtension();
                    $filename = Str::uuid().'.'.$ext;
                    $path     = $file->storeAs(
                        "laporan_kekurangan/{$laporan->id}",
                        $filename,
                        'public'
                    );
                    FotoKekurangan::create([
                        'id_kekurangan' => $laporan->id,
                        'path_foto'     => $path,
                        'waktu_unggah'  => now(),
                    ]);
                }
            }

            DB::commit();

            $laporan->load(['petugas:id,nama_lengkap', 'foto']);

            return response()->json(['data' => $laporan], 201);
        } catch (\Throwable $e) {
            DB::rollBack();
            throw $e;
        }
    }

    // ── Update status + respons — supervisor ──────────────────────

    public function updateStatus(Request $request, string $id): JsonResponse
    {
        $laporan = LaporanKekurangan::findOrFail($id);

        $request->validate([
            'status'           => 'required|in:diproses,selesai',
            'catatan_respons'  => 'nullable|string|max:1000',
        ]);

        $newStatus     = $request->status;
        $currentStatus = $laporan->status;

        $allowedTransitions = [
            'baru'     => 'diproses',
            'diproses' => 'selesai',
        ];

        if (! isset($allowedTransitions[$currentStatus])
            || $allowedTransitions[$currentStatus] !== $newStatus) {
            return response()->json([
                'message' => 'Transisi status tidak valid.',
                'errors'  => [
                    'status' => [
                        "Transisi dari '{$currentStatus}' ke '{$newStatus}' tidak diizinkan.",
                        'Transisi yang diizinkan: baru → diproses, diproses → selesai.',
                    ],
                ],
            ], 422);
        }

        $laporan->update([
            'status'           => $newStatus,
            'catatan_respons'  => $request->catatan_respons ?? $laporan->catatan_respons,
            'updated_status_at' => now(),
        ]);

        $laporan->load(['petugas:id,nama_lengkap', 'foto']);

        return response()->json(['data' => $laporan]);
    }

    // ── Destroy — petugas hapus laporan berstatus baru ────────────

    public function destroy(Request $request, string $id): JsonResponse
    {
        $laporan = LaporanKekurangan::with('foto')->findOrFail($id);

        if ($laporan->id_petugas !== $request->user()->id) {
            return response()->json(['message' => 'Akses ditolak.'], 403);
        }

        if ($laporan->status !== 'baru') {
            return response()->json([
                'message' => 'Laporan tidak dapat dihapus karena sudah diproses.',
            ], 422);
        }

        DB::beginTransaction();
        try {
            foreach ($laporan->foto as $foto) {
                Storage::disk('public')->delete($foto->path_foto);
            }

            $laporan->delete();

            DB::commit();

            return response()->json(['message' => 'Laporan berhasil dihapus.']);
        } catch (\Throwable $e) {
            DB::rollBack();
            throw $e;
        }
    }
}
