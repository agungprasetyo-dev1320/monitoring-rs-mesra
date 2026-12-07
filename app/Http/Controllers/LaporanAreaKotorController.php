<?php

namespace App\Http\Controllers;

use App\Models\LaporanAreaKotor;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class LaporanAreaKotorController extends Controller
{
    // ── Shared with ──────────────────────────────────────────────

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

    // ── Index milik petugas ────────────────────────────────────────

    public function indexSaya(Request $request): JsonResponse
    {
        // Petugas melihat:
        // 1. Laporan yang dia buat sendiri
        // 2. Laporan dari supervisor yang di-assign ke dia
        $laporan = $this->withRelations()
            ->where(function ($q) use ($request) {
                $q->where('id_pelapor', $request->user()->id)
                    ->orWhere('id_petugas_ditugaskan', $request->user()->id);
            })
            ->orderBy('waktu_lapor', 'desc')
            ->get();

        return response()->json(['data' => $laporan]);
    }

    // ── Store — supervisor atau petugas bisa laporkan ─────────────

    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'id_area' => 'required|integer|exists:areas,id',
            'deskripsi_kondisi' => 'required|string|min:10|max:500',
            'foto' => 'required|file|mimes:jpeg,jpg,png,webp|max:5120',
            'prioritas' => 'required|in:rendah,normal,tinggi,darurat',
            // Supervisor bisa assign petugas langsung saat membuat laporan
            'id_petugas_ditugaskan' => 'nullable|integer|exists:users,id',
        ]);

        // Validasi petugas yang di-assign harus berperan petugas
        if ($request->filled('id_petugas_ditugaskan')) {
            $petugas = User::find($request->id_petugas_ditugaskan);
            if (! $petugas || $petugas->peran !== 'petugas') {
                return response()->json([
                    'message' => 'Pengguna yang dipilih bukan petugas.',
                    'errors' => ['id_petugas_ditugaskan' => ['Harus memilih pengguna berperan petugas.']],
                ], 422);
            }
        }

        $file = $request->file('foto');
        $ext = $file->getClientOriginalExtension();
        $filename = Str::uuid().'.'.$ext;
        $tempPath = $file->storeAs('laporan_area_kotor/tmp', $filename, 'public');

        $peranPelapor = $request->user()->peran === 'supervisor' ? 'supervisor' : 'petugas';

        $laporan = LaporanAreaKotor::create([
            'id_area' => $request->id_area,
            'id_pelapor' => $request->user()->id,
            'peran_pelapor' => $peranPelapor,
            'id_petugas_ditugaskan' => $request->id_petugas_ditugaskan,
            'deskripsi_kondisi' => $request->deskripsi_kondisi,
            'path_foto' => $tempPath,
            'prioritas' => $request->prioritas,
            'status_tindak_lanjut' => 'baru',
            'waktu_lapor' => now(),
        ]);

        $finalPath = "laporan_area_kotor/{$laporan->id}/{$filename}";
        Storage::disk('public')->move($tempPath, $finalPath);
        $laporan->update(['path_foto' => $finalPath]);

        $laporan->load(['area:id,nama_area', 'pelapor:id,nama_lengkap', 'petugasDitugaskan:id,nama_lengkap']);

        return response()->json(['data' => $laporan], 201);
    }

    // ── Show ──────────────────────────────────────────────────────

    public function show(Request $request, string $id): JsonResponse
    {
        $laporan = $this->withRelations()->findOrFail($id);

        // Petugas hanya bisa akses jika dia pelapor atau petugas yang ditugaskan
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

    // ── Assign petugas — supervisor ───────────��───────────────────

    public function assignPetugas(Request $request, string $id): JsonResponse
    {
        $laporan = LaporanAreaKotor::findOrFail($id);

        $request->validate([
            'id_petugas_ditugaskan' => 'required|integer|exists:users,id',
        ]);

        $petugas = User::find($request->id_petugas_ditugaskan);
        if (! $petugas || $petugas->peran !== 'petugas') {
            return response()->json([
                'message' => 'Pengguna yang dipilih bukan petugas.',
                'errors' => ['id_petugas_ditugaskan' => ['Harus memilih pengguna berperan petugas.']],
            ], 422);
        }

        $laporan->update([
            'id_petugas_ditugaskan' => $request->id_petugas_ditugaskan,
            'status_tindak_lanjut' => 'diproses',
            'updated_status_at' => now(),
        ]);

        $laporan->load(['area:id,nama_area', 'pelapor:id,nama_lengkap', 'petugasDitugaskan:id,nama_lengkap']);

        return response()->json(['data' => $laporan]);
    }

    // ── Kirim foto bersih — petugas ───────────────────────────────

    public function kirimFotoBersih(Request $request, string $id): JsonResponse
    {
        $laporan = LaporanAreaKotor::findOrFail($id);

        // Hanya petugas yang ditugaskan yang boleh kirim foto bersih
        if ($laporan->id_petugas_ditugaskan !== $request->user()->id) {
            return response()->json(['message' => 'Anda tidak ditugaskan untuk laporan ini.'], 403);
        }

        if ($laporan->status_tindak_lanjut === 'selesai') {
            return response()->json(['message' => 'Laporan sudah selesai.'], 422);
        }

        $request->validate([
            'foto_bersih' => 'required|file|mimes:jpeg,jpg,png,webp|max:5120',
        ]);

        // Hapus foto bersih lama jika ada
        if ($laporan->path_foto_bersih) {
            Storage::disk('public')->delete($laporan->path_foto_bersih);
        }

        $file = $request->file('foto_bersih');
        $ext = $file->getClientOriginalExtension();
        $filename = Str::uuid().'_bersih.'.$ext;
        $path = $file->storeAs("laporan_area_kotor/{$laporan->id}", $filename, 'public');

        $laporan->update([
            'path_foto_bersih' => $path,
            'waktu_foto_bersih' => now(),
            'status_tindak_lanjut' => 'selesai',
            'updated_status_at' => now(),
        ]);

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

        $newStatus = $request->status_tindak_lanjut;
        $currentStatus = $laporan->status_tindak_lanjut;

        $allowedTransitions = [
            'baru' => 'diproses',
            'diproses' => 'selesai',
        ];

        if (! isset($allowedTransitions[$currentStatus]) || $allowedTransitions[$currentStatus] !== $newStatus) {
            return response()->json([
                'message' => 'Transisi status tidak valid.',
                'errors' => [
                    'status_tindak_lanjut' => [
                        "Transisi dari '{$currentStatus}' ke '{$newStatus}' tidak diizinkan.",
                        'Transisi yang diizinkan: baru → diproses, diproses → selesai.',
                    ],
                ],
            ], 422);
        }

        $laporan->update([
            'status_tindak_lanjut' => $newStatus,
            'updated_status_at' => now(),
        ]);

        $laporan->load(['area:id,nama_area', 'pelapor:id,nama_lengkap', 'petugasDitugaskan:id,nama_lengkap']);

        return response()->json(['data' => $laporan->fresh()]);
    }
}
