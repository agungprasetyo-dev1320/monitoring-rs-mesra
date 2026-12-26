<?php

namespace App\Services;

use App\Models\FotoLaporan;
use App\Models\LaporanPekerjaan;
use App\Models\Penugasan;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;

class LaporanPekerjaanService
{
    /**
     * Simpan laporan pekerjaan baru beserta foto dokumentasinya.
     *
     * Prasyarat:
     * - Penugasan harus milik $user (id_petugas === user->id).
     * - Status penugasan harus 'dikerjakan'.
     * - Waktu server sudah mencapai jam_mulai_rencana.
     *
     * Efek samping dalam DB transaction:
     * - Membuat baris LaporanPekerjaan (status 'menunggu', waktu_lapor = now()).
     * - Menyimpan setiap file foto ke disk public: laporan_pekerjaan/{id_laporan}/{uuid}.{ext}.
     * - Memperbarui status penugasan menjadi 'selesai'.
     *
     * @param  User  $user  Pengguna yang mengirimkan laporan.
     * @param  Penugasan  $penugasan  Penugasan yang dilaporkan.
     * @param  array{catatan_pekerjaan?: string|null}  $data  Data laporan tervalidasi.
     * @param  array<int, UploadedFile>  $files  Array file foto tervalidasi.
     *
     * @throws HttpException 403 bila penugasan bukan milik user.
     * @throws ValidationException 422 bila prasyarat status/sesi tidak terpenuhi.
     */
    public function store(User $user, Penugasan $penugasan, array $data, array $files): LaporanPekerjaan
    {
        if ($penugasan->id_petugas !== $user->id) {
            abort(403, 'Akses ditolak. Penugasan bukan milik Anda.');
        }

        if ($penugasan->status_penugasan !== 'dikerjakan') {
            throw ValidationException::withMessages([
                'status' => 'Penugasan belum dimulai atau sudah selesai. Mulai tugas terlebih dahulu.',
            ]);
        }

        // Tolak jika tanggal penugasan sudah berbeda hari (bukan hari yang sama lagi)
        $today = now('Asia/Jakarta')->toDateString();
        if ($penugasan->tanggal_tugas->toDateString() < $today) {
            throw ValidationException::withMessages([
                'sesi' => 'Laporan tidak dapat dikirim. Tanggal penugasan sudah lewat.',
            ]);
        }

        // Tolak jika belum mencapai jam mulai
        $pesanSesi = $this->cekLuarSesi($penugasan->jam_mulai_rencana);
        if ($pesanSesi !== null) {
            throw ValidationException::withMessages(['sesi' => $pesanSesi]);
        }

        return DB::transaction(function () use ($user, $penugasan, $data, $files) {
            $laporan = LaporanPekerjaan::create([
                'id_penugasan' => $penugasan->id,
                'id_petugas' => $user->id,
                'waktu_lapor' => now(),
                'catatan_pekerjaan' => $data['catatan_pekerjaan'] ?? null,
                'status_laporan' => 'menunggu',
            ]);

            foreach ($files as $file) {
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

            $penugasan->update(['status_penugasan' => 'selesai']);

            $laporan->load(['foto', 'penugasan.area:id,nama_area']);

            return $laporan;
        });
    }

    /**
     * Perbarui catatan dan/atau foto laporan pekerjaan yang masih berstatus 'menunggu'.
     *
     * - Hanya laporan milik $user yang berstatus 'menunggu' yang dapat diubah.
     * - Foto yang masuk $deleteIds dihapus dari disk dan database.
     * - File baru pada $newFiles ditambahkan ke laporan.
     * - Setelah penghapusan, laporan harus tetap memiliki minimal 1 foto.
     *
     * @param  User  $user  Pengguna pemilik laporan.
     * @param  LaporanPekerjaan  $laporan  Laporan yang akan diperbarui.
     * @param  array{catatan_pekerjaan?: string|null}  $data  Data perbaruan.
     * @param  array<int, UploadedFile>  $newFiles  File foto baru.
     * @param  array<int, int>  $deleteIds  ID FotoLaporan yang akan dihapus.
     *
     * @throws HttpException 403 bila laporan bukan milik user.
     * @throws ValidationException 422 bila status bukan 'menunggu' atau foto habis.
     */
    public function update(
        User $user,
        LaporanPekerjaan $laporan,
        array $data,
        array $newFiles,
        array $deleteIds,
    ): LaporanPekerjaan {
        if ($laporan->id_petugas !== $user->id) {
            abort(403, 'Akses ditolak.');
        }

        if ($laporan->status_laporan !== 'menunggu') {
            throw ValidationException::withMessages([
                'status' => 'Laporan tidak dapat diubah karena sudah diverifikasi.',
            ]);
        }

        return DB::transaction(function () use ($laporan, $data, $newFiles, $deleteIds) {
            $laporan->update([
                'catatan_pekerjaan' => $data['catatan_pekerjaan'] ?? $laporan->catatan_pekerjaan,
            ]);

            if (! empty($deleteIds)) {
                foreach ($deleteIds as $fotoId) {
                    $foto = FotoLaporan::where('id', $fotoId)
                        ->where('id_laporan', $laporan->id)
                        ->first();

                    if ($foto) {
                        Storage::disk('public')->delete($foto->path_foto);
                        $foto->delete();
                    }
                }
            }

            foreach ($newFiles as $file) {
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

            if ($laporan->fresh()->foto()->count() === 0) {
                throw ValidationException::withMessages([
                    'foto' => 'Laporan harus memiliki minimal 1 foto.',
                ]);
            }

            $laporan->load(['foto', 'penugasan.area:id,nama_area']);

            return $laporan;
        });
    }

    /**
     * Hapus laporan pekerjaan yang masih berstatus 'menunggu'.
     *
     * - Hanya laporan milik $user yang dapat dihapus.
     * - Semua file foto dihapus dari disk public.
     * - Semua baris FotoLaporan dihapus (cascade).
     * - Bila penugasan tidak memiliki laporan lain setelah penghapusan,
     *   status penugasan dikembalikan ke 'dijadwalkan'.
     *
     * @param  User  $user  Pengguna pemilik laporan.
     * @param  LaporanPekerjaan  $laporan  Laporan yang akan dihapus (harus sudah load 'foto').
     *
     * @throws HttpException 403 bila laporan bukan milik user.
     * @throws ValidationException 422 bila status bukan 'menunggu'.
     */
    public function destroy(User $user, LaporanPekerjaan $laporan): void
    {
        if ($laporan->id_petugas !== $user->id) {
            abort(403, 'Akses ditolak.');
        }

        if ($laporan->status_laporan !== 'menunggu') {
            throw ValidationException::withMessages([
                'status' => 'Laporan tidak dapat dihapus karena sudah diverifikasi.',
            ]);
        }

        DB::transaction(function () use ($laporan) {
            foreach ($laporan->foto as $foto) {
                Storage::disk('public')->delete($foto->path_foto);
            }

            $idPenugasan = $laporan->id_penugasan;
            $laporan->delete();

            $penugasan = Penugasan::find($idPenugasan);
            if ($penugasan && $penugasan->laporanPekerjaan()->count() === 0) {
                $penugasan->update(['status_penugasan' => 'dijadwalkan']);
            }
        });
    }

    /**
     * Periksa apakah waktu sekarang belum mencapai jam_mulai_rencana.
     *
     * Hanya menolak pengiriman yang terlalu awal (sebelum jam mulai).
     * Pengiriman terlambat (setelah jam selesai) tetap diperbolehkan.
     *
     * @param  string  $jamMulai  Format "HH:MM".
     * @return string|null Pesan kesalahan bila belum saatnya, atau null bila boleh.
     */
    private function cekLuarSesi(string $jamMulai): ?string
    {
        $sekarangMenit = $this->jamKeMenit(now()->format('H:i'));
        $mulaiMenit = $this->jamKeMenit($jamMulai);

        if ($sekarangMenit < $mulaiMenit) {
            return "Laporan baru bisa dikirim pukul {$jamMulai}. "
                .'Silakan tunggu hingga sesi Anda dimulai.';
        }

        return null;
    }

    /**
     * Konversi jam format "HH:MM" ke menit sejak tengah malam.
     *
     * @param  string  $jam  Format "HH:MM".
     */
    private function jamKeMenit(string $jam): int
    {
        [$h, $m] = array_map('intval', explode(':', $jam));

        return $h * 60 + $m;
    }
}
