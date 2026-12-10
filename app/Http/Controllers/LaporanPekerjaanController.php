<?php

namespace App\Http\Controllers;

use App\Models\FotoLaporan;
use App\Models\LaporanPekerjaan;
use App\Models\Penugasan;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class LaporanPekerjaanController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = LaporanPekerjaan::with([
            'penugasan.area:id,nama_area',
            'petugas:id,nama_lengkap',
            'foto',
            'verifikasi.supervisor:id,nama_lengkap',
        ]);

        if ($request->filled('status_verifikasi')) {
            if ($request->status_verifikasi === 'menunggu') {
                $query->where('status_laporan', 'menunggu');
            } else {
                $query->where('status_laporan', $request->status_verifikasi);
            }
        }

        $laporan = $query->orderBy('waktu_lapor', 'desc')->get();

        return response()->json(['data' => $laporan]);
    }

    public function indexSaya(Request $request): JsonResponse
    {
        $laporan = LaporanPekerjaan::where('id_petugas', $request->user()->id)
            ->with([
                'penugasan.area:id,nama_area',
                'foto',
                'verifikasi',
            ])
            ->orderBy('waktu_lapor', 'desc')
            ->get();

        return response()->json(['data' => $laporan]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'id_penugasan' => 'required|integer|exists:penugasan,id',
            'catatan_pekerjaan' => 'nullable|string',
            'foto' => 'required|array|min:1',
            'foto.*' => 'required|file|mimes:jpeg,jpg,png,webp|max:5120',
        ]);

        // Cek penugasan milik petugas yang login
        $penugasan = Penugasan::findOrFail($validated['id_penugasan']);
        if ($penugasan->id_petugas !== $request->user()->id) {
            return response()->json(['message' => 'Akses ditolak. Penugasan bukan milik Anda.'], 403);
        }

        // Penugasan harus dalam status dikerjakan sebelum bisa dilaporkan
        if ($penugasan->status_penugasan !== 'dikerjakan') {
            return response()->json([
                'message' => 'Penugasan belum dimulai atau sudah selesai. Mulai tugas terlebih dahulu.',
                'error_code' => 'BELUM_MULAI',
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

        DB::beginTransaction();
        try {
            // Buat laporan dengan server timestamp
            $laporan = LaporanPekerjaan::create([
                'id_penugasan' => $validated['id_penugasan'],
                'id_petugas' => $request->user()->id,
                'waktu_lapor' => now(),
                'catatan_pekerjaan' => $validated['catatan_pekerjaan'] ?? null,
                'status_laporan' => 'menunggu',
            ]);

            // Simpan setiap foto
            foreach ($request->file('foto') as $file) {
                $ext = $file->getClientOriginalExtension();
                $filename = Str::uuid().'.'.$ext;
                $path = $file->storeAs("laporan_pekerjaan/{$laporan->id}", $filename, 'public');

                FotoLaporan::create([
                    'id_laporan' => $laporan->id,
                    'path_foto' => $path,
                    'keterangan_foto' => null,
                    'waktu_unggah' => now(),
                ]);
            }

            // Update status penugasan menjadi selesai saat laporan dikirim
            $penugasan->update(['status_penugasan' => 'selesai']);

            DB::commit();

            $laporan->load(['foto', 'penugasan.area:id,nama_area']);

            return response()->json(['data' => $laporan], 201);
        } catch (\Throwable $e) {
            DB::rollBack();
            throw $e;
        }
    }

    public function show(Request $request, string $id): JsonResponse
    {
        $laporan = LaporanPekerjaan::with([
            'penugasan.area:id,nama_area,kode_area',
            'petugas:id,nama_lengkap',
            'foto',
            'verifikasi.supervisor:id,nama_lengkap',
        ])->findOrFail($id);

        // Petugas hanya bisa akses laporan miliknya
        if ($request->user()->peran === 'petugas' && $laporan->id_petugas !== $request->user()->id) {
            return response()->json(['message' => 'Akses ditolak.'], 403);
        }

        return response()->json(['data' => $laporan]);
    }

    /**
     * Edit catatan + tambah/ganti foto — hanya laporan berstatus 'menunggu'.
     * Foto lama yang tidak disertakan dalam request tidak dihapus (append).
     * Jika request menyertakan foto baru, foto baru ditambahkan ke laporan.
     */
    public function update(Request $request, string $id): JsonResponse
    {
        $laporan = LaporanPekerjaan::with('foto')->findOrFail($id);

        // Hanya milik petugas sendiri
        if ($laporan->id_petugas !== $request->user()->id) {
            return response()->json(['message' => 'Akses ditolak.'], 403);
        }

        // Hanya laporan yang masih menunggu yang bisa diubah
        if ($laporan->status_laporan !== 'menunggu') {
            return response()->json([
                'message' => 'Laporan tidak dapat diubah karena sudah diverifikasi.',
            ], 422);
        }

        $request->validate([
            'catatan_pekerjaan' => 'nullable|string|max:1000',
            'foto_baru' => 'nullable|array',
            'foto_baru.*' => 'file|mimes:jpeg,jpg,png,webp|max:5120',
            'hapus_foto_ids' => 'nullable|array',
            'hapus_foto_ids.*' => 'integer',
        ]);

        DB::beginTransaction();
        try {
            // Update catatan
            $laporan->update([
                'catatan_pekerjaan' => $request->input('catatan_pekerjaan'),
            ]);

            // Hapus foto yang diminta
            if ($request->filled('hapus_foto_ids')) {
                foreach ($request->hapus_foto_ids as $fotoId) {
                    $foto = FotoLaporan::where('id', $fotoId)
                        ->where('id_laporan', $laporan->id)
                        ->first();
                    if ($foto) {
                        Storage::disk('public')->delete($foto->path_foto);
                        $foto->delete();
                    }
                }
            }

            // Tambah foto baru jika ada
            if ($request->hasFile('foto_baru')) {
                foreach ($request->file('foto_baru') as $file) {
                    $ext = $file->getClientOriginalExtension();
                    $filename = Str::uuid().'.'.$ext;
                    $path = $file->storeAs("laporan_pekerjaan/{$laporan->id}", $filename, 'public');

                    FotoLaporan::create([
                        'id_laporan' => $laporan->id,
                        'path_foto' => $path,
                        'keterangan_foto' => null,
                        'waktu_unggah' => now(),
                    ]);
                }
            }

            // Pastikan minimal 1 foto masih ada
            if ($laporan->fresh()->foto()->count() === 0) {
                DB::rollBack();

                return response()->json([
                    'message' => 'Laporan harus memiliki minimal 1 foto.',
                ], 422);
            }

            DB::commit();

            $laporan->load(['foto', 'penugasan.area:id,nama_area']);

            return response()->json(['data' => $laporan]);
        } catch (\Throwable $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Hapus laporan — hanya jika masih berstatus 'menunggu'.
     * Mengembalikan status penugasan ke 'dijadwalkan' jika tidak ada laporan lain.
     */
    public function destroy(Request $request, string $id): JsonResponse
    {
        $laporan = LaporanPekerjaan::with('foto')->findOrFail($id);

        if ($laporan->id_petugas !== $request->user()->id) {
            return response()->json(['message' => 'Akses ditolak.'], 403);
        }

        if ($laporan->status_laporan !== 'menunggu') {
            return response()->json([
                'message' => 'Laporan tidak dapat dihapus karena sudah diverifikasi.',
            ], 422);
        }

        DB::beginTransaction();
        try {
            // Hapus semua file foto dari storage
            foreach ($laporan->foto as $foto) {
                Storage::disk('public')->delete($foto->path_foto);
            }

            // Hapus record laporan (foto terhapus cascade)
            $laporan->delete();

            // Jika penugasan tidak punya laporan lain, kembalikan ke 'dijadwalkan'
            $penugasan = Penugasan::find($laporan->id_penugasan);
            if ($penugasan && $penugasan->laporanPekerjaan()->count() === 0) {
                $penugasan->update(['status_penugasan' => 'dijadwalkan']);
            }

            DB::commit();

            return response()->json(['message' => 'Laporan berhasil dihapus.']);
        } catch (\Throwable $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Periksa apakah waktu sekarang berada di luar sesi penugasan.
     *
     * Mengembalikan string pesan error jika di luar sesi, atau null jika valid.
     *
     * @param  string  $jamMulai  Format "HH:MM"
     * @param  string  $jamSelesai  Format "HH:MM"
     */
    private function cekLuarSesi(string $jamMulai, string $jamSelesai): ?string
    {
        $sekarangMenit = $this->jamKeMenit(now()->format('H:i'));
        $mulaiMenit = $this->jamKeMenit($jamMulai);
        $selesaiMenit = $this->jamKeMenit($jamSelesai);

        // Sesi malam melewati tengah malam (mis. 22:00–06:00)
        $dalamSesi = ($mulaiMenit <= $selesaiMenit)
            ? ($sekarangMenit >= $mulaiMenit && $sekarangMenit < $selesaiMenit)
            : ($sekarangMenit >= $mulaiMenit || $sekarangMenit < $selesaiMenit);

        if ($dalamSesi) {
            return null;
        }

        return "Laporan hanya bisa dikirim pada sesi {$jamMulai}–{$jamSelesai}. "
            .'Silakan tunggu hingga sesi Anda dimulai.';
    }

    /**
     * Konversi jam format "HH:MM" ke menit sejak tengah malam.
     */
    private function jamKeMenit(string $jam): int
    {
        [$h, $m] = array_map('intval', explode(':', $jam));

        return $h * 60 + $m;
    }
}
