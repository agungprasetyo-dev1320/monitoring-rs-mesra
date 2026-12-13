<?php

namespace App\Http\Controllers;

use App\Models\Area;
use App\Models\Penugasan;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PenugasanController extends Controller
{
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
        $penugasan = Penugasan::where('id_petugas', $request->user()->id)
            ->with([
                'area:id,nama_area,kode_area,lokasi',
                'laporanPekerjaan' => function ($q) {
                    $q->latest('waktu_lapor')->with(['verifikasi']);
                },
            ])
            ->orderBy('tanggal_tugas', 'desc')
            ->get();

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

        // Cek petugas benar-benar berperan petugas
        $petugas = User::find($validated['id_petugas']);
        if (! $petugas || $petugas->peran !== 'petugas') {
            return response()->json([
                'message' => 'The selected id_petugas is invalid.',
                'errors' => ['id_petugas' => ['Pengguna bukan merupakan petugas kebersihan.']],
            ], 422);
        }

        // Cek area aktif
        $area = Area::find($validated['id_area']);
        if (! $area || ! $area->status_aktif) {
            return response()->json([
                'message' => 'The selected id_area is invalid.',
                'errors' => ['id_area' => ['Area tidak aktif atau tidak ditemukan.']],
            ], 422);
        }

        $validated['id_pembuat'] = $request->user()->id;
        $validated['status_penugasan'] = 'dijadwalkan';

        // Cegah duplikasi: petugas + area + tanggal + jam mulai yang sama
        $sudahAda = Penugasan::where('id_petugas', $validated['id_petugas'])
            ->where('id_area', $validated['id_area'])
            ->where('tanggal_tugas', $validated['tanggal_tugas'])
            ->where('jam_mulai_rencana', $validated['jam_mulai_rencana'])
            ->exists();

        if ($sudahAda) {
            return response()->json([
                'message' => 'Penugasan duplikat.',
                'errors' => ['duplikat' => ['Penugasan dengan petugas, area, tanggal, dan jam yang sama sudah ada.']],
            ], 422);
        }

        $penugasan = Penugasan::create($validated);
        $penugasan->load(['petugas:id,nama_lengkap', 'area:id,nama_area,kode_area']);

        return response()->json(['data' => $penugasan], 201);
    }

    public function update(Request $request, string $id): JsonResponse
    {
        $penugasan = Penugasan::findOrFail($id);

        // Hanya boleh edit jika masih dijadwalkan
        if ($penugasan->status_penugasan !== 'dijadwalkan') {
            return response()->json([
                'message' => 'Penugasan tidak dapat diubah karena sudah dikerjakan atau selesai.',
            ], 422);
        }

        $validated = $request->validate([
            'jam_mulai_rencana' => 'required|date_format:H:i',
            'jam_selesai_rencana' => 'required|date_format:H:i',
        ]);

        $penugasan->update($validated);
        $penugasan->load(['petugas:id,nama_lengkap', 'area:id,nama_area,kode_area,lokasi']);

        return response()->json(['data' => $penugasan]);
    }

    public function destroy(string $id): JsonResponse
    {
        $penugasan = Penugasan::findOrFail($id);

        // Hanya boleh hapus jika masih dijadwalkan
        if ($penugasan->status_penugasan !== 'dijadwalkan') {
            return response()->json([
                'message' => 'Penugasan tidak dapat dihapus karena sudah dikerjakan atau selesai.',
            ], 422);
        }

        $penugasan->delete();

        return response()->json(['message' => 'Penugasan berhasil dihapus.']);
    }

    public function mulai(Request $request, string $id): JsonResponse
    {
        $penugasan = Penugasan::with('area')->findOrFail($id);

        // Hanya milik petugas yang login
        if ($penugasan->id_petugas !== $request->user()->id) {
            return response()->json(['message' => 'Akses ditolak.'], 403);
        }

        // Hanya bisa mulai jika masih dijadwalkan
        if ($penugasan->status_penugasan !== 'dijadwalkan') {
            return response()->json([
                'message' => 'Penugasan sudah dimulai atau selesai.',
            ], 422);
        }

        // Validasi sesi: jam sekarang harus berada dalam rentang sesi penugasan
        $pelanggaranSesi = $this->cekLuarSesi($penugasan->jam_mulai_rencana, $penugasan->jam_selesai_rencana);
        if ($pelanggaranSesi !== null) {
            return response()->json([
                'message' => $pelanggaranSesi,
                'error_code' => 'LUAR_SESI',
            ], 422);
        }

        // Validasi qr_code_data yang dikirim petugas
        $validated = $request->validate([
            'qr_code_data' => 'required|string',
        ]);

        // Cocokkan QR dengan area penugasan
        if ($penugasan->area->qr_code_data !== $validated['qr_code_data']) {
            $namaArea = $penugasan->area->nama_area;

            return response()->json([
                'message' => "QR ini bukan untuk area {$namaArea}.",
                'area_seharusnya' => $namaArea,
            ], 422);
        }

        $penugasan->update(['status_penugasan' => 'dikerjakan']);
        $penugasan->load(['area:id,nama_area,kode_area,lokasi', 'petugas:id,nama_lengkap']);

        return response()->json(['data' => $penugasan]);
    }

    /**
     * Periksa apakah waktu sekarang berada di luar sesi penugasan.
     *
     * - Jika sesi belum mulai  → kembalikan pesan error (tidak boleh mulai lebih awal).
     * - Jika sesi sudah lewat  → tetap null (boleh dikerjakan meski terlambat).
     * - Jika sedang dalam sesi → null (boleh).
     *
     * @param  string  $jamMulai  Format "HH:MM"
     * @param  string  $jamSelesai  Format "HH:MM"
     */
    private function cekLuarSesi(string $jamMulai, string $jamSelesai): ?string
    {
        $sekarangMenit = $this->jamKeMenit(now()->format('H:i'));
        $mulaiMenit = $this->jamKeMenit($jamMulai);

        // Sesi belum dimulai: jam sekarang masih sebelum jam mulai sesi.
        // Untuk sesi malam (mis. mulai 22:00), "belum mulai" berarti
        // sekarang antara 06:00–22:00 (bukan lewat tengah malam).
        $belumMulai = ($sekarangMenit < $mulaiMenit);

        // Khusus sesi malam yang mulai >= 22:00 dan sekarang masih pagi/siang/sore:
        // sekarangMenit < mulaiMenit sudah cukup mendeteksinya.

        if ($belumMulai) {
            return "Tugas ini baru bisa dimulai pukul {$jamMulai}. "
                .'Silakan tunggu hingga sesi Anda dimulai.';
        }

        return null;
    }

    /**
     * Konversi jam format "HH:MM" ke menit sejak tengah malam.
     */
    private function jamKeMenit(string $jam): int
    {
        [$h, $m] = array_map('intval', explode(':', $jam));

        return $h * 60 + $m;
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
