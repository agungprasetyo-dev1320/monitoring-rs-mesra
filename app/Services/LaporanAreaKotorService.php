<?php

namespace App\Services;

use App\Models\LaporanAreaKotor;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class LaporanAreaKotorService
{
    /** Peta transisi status: status saat ini → status berikutnya yang diizinkan. */
    private const TRANSITIONS = [
        'baru' => 'diproses',
        'diproses' => 'selesai',
    ];

    /**
     * Simpan laporan area kotor baru berstatus 'baru'.
     *
     * - Timestamp_Server dicatat backend: waktu_lapor = now().
     * - Foto disimpan pada disk public: laporan_area_kotor/{id}/{uuid}.{ext}.
     * - Supervisor boleh menyertakan penugasan petugas secara opsional;
     *   pengguna yang ditugaskan harus berperan petugas (status laporan tetap 'baru').
     *
     * @param  User  $user  Pengguna pelapor (petugas atau supervisor).
     * @param  array{id_area: int, deskripsi_kondisi: string, prioritas: string, id_petugas_ditugaskan?: int|null}  $data  Data laporan tervalidasi.
     * @param  UploadedFile  $file  File foto bukti tervalidasi.
     *
     * @throws ValidationException 422 bila pengguna yang ditugaskan bukan berperan petugas.
     */
    public function store(User $user, array $data, UploadedFile $file): LaporanAreaKotor
    {
        $idPetugas = $data['id_petugas_ditugaskan'] ?? null;

        if ($idPetugas !== null) {
            $petugas = User::find($idPetugas);

            if (! $petugas || $petugas->peran !== 'petugas') {
                throw ValidationException::withMessages([
                    'id_petugas_ditugaskan' => ['Harus memilih pengguna berperan petugas.'],
                ]);
            }
        }

        $ext = $file->getClientOriginalExtension();
        $filename = Str::uuid().'.'.$ext;

        return DB::transaction(function () use ($user, $data, $file, $idPetugas, $filename) {
            // Simpan sementara agar ID laporan tersedia untuk path final.
            $tempPath = $file->storeAs('laporan_area_kotor/tmp', $filename, 'public');

            $laporan = LaporanAreaKotor::create([
                'id_area' => $data['id_area'],
                'id_pelapor' => $user->id,
                'peran_pelapor' => $user->peran === 'supervisor' ? 'supervisor' : 'petugas',
                'id_petugas_ditugaskan' => $idPetugas,
                'deskripsi_kondisi' => $data['deskripsi_kondisi'],
                'path_foto' => $tempPath,
                'prioritas' => $data['prioritas'],
                'status_tindak_lanjut' => 'baru',
                'waktu_lapor' => now(),
            ]);

            $finalPath = "laporan_area_kotor/{$laporan->id}/{$filename}";
            Storage::disk('public')->move($tempPath, $finalPath);
            $laporan->update(['path_foto' => $finalPath]);

            return $laporan->fresh();
        });
    }

    /**
     * Tugaskan satu petugas pada laporan dan ubah statusnya baru → diproses.
     *
     * updated_status_at selalu dicatat backend (Timestamp_Server) saat perubahan.
     *
     * @throws ValidationException 422 bila pengguna yang ditugaskan bukan berperan petugas.
     */
    public function assignPetugas(LaporanAreaKotor $laporan, int $idPetugas): LaporanAreaKotor
    {
        $petugas = User::find($idPetugas);

        if (! $petugas || $petugas->peran !== 'petugas') {
            throw ValidationException::withMessages([
                'id_petugas_ditugaskan' => ['Harus memilih pengguna berperan petugas.'],
            ]);
        }

        $laporan->update([
            'id_petugas_ditugaskan' => $idPetugas,
            'status_tindak_lanjut' => 'diproses',
            'updated_status_at' => now(),
        ]);

        return $laporan->fresh();
    }

    /**
     * Perbarui status tindak lanjut dengan menegakkan peta transisi
     * baru → diproses → selesai dan mencatat updated_status_at = now().
     *
     * @throws ValidationException 422 untuk setiap transisi yang tidak valid.
     */
    public function updateStatus(LaporanAreaKotor $laporan, string $status): LaporanAreaKotor
    {
        $current = $laporan->status_tindak_lanjut;

        if (! isset(self::TRANSITIONS[$current]) || self::TRANSITIONS[$current] !== $status) {
            throw ValidationException::withMessages([
                'status_tindak_lanjut' => [
                    "Transisi dari '{$current}' ke '{$status}' tidak diizinkan.",
                    'Transisi yang diizinkan: baru → diproses, diproses → selesai.',
                ],
            ]);
        }

        $laporan->update([
            'status_tindak_lanjut' => $status,
            'updated_status_at' => now(),
        ]);

        return $laporan->fresh();
    }

    /**
     * Simpan foto bersih untuk laporan dan ubah statusnya menjadi selesai.
     *
     * Prasyarat:
     * - $user harus id_petugas_ditugaskan pada laporan.
     * - Laporan belum berstatus selesai.
     *
     * Efek samping:
     * - Mengganti berkas foto bersih lama bila ada (berkas lama dihapus dari disk public).
     * - Menyimpan berkas baru pada laporan_area_kotor/{id}/{uuid}_bersih.{ext}.
     * - Mencatat waktu_foto_bersih = now() (Timestamp_Server),
     *   status_tindak_lanjut = 'selesai', dan updated_status_at = now().
     *
     * @throws ValidationException 422 bila user bukan petugas yang ditugaskan
     *                             atau laporan sudah selesai.
     */
    public function kirimFotoBersih(User $user, LaporanAreaKotor $laporan, UploadedFile $file): LaporanAreaKotor
    {
        if ($laporan->id_petugas_ditugaskan !== $user->id) {
            throw ValidationException::withMessages([
                'foto_bersih' => ['Anda tidak ditugaskan untuk laporan ini.'],
            ]);
        }

        if ($laporan->status_tindak_lanjut === 'selesai') {
            throw ValidationException::withMessages([
                'foto_bersih' => ['Laporan sudah selesai.'],
            ]);
        }

        return DB::transaction(function () use ($laporan, $file) {
            // Hapus foto bersih sebelumnya bila ada.
            if ($laporan->path_foto_bersih) {
                Storage::disk('public')->delete($laporan->path_foto_bersih);
            }

            $ext = $file->getClientOriginalExtension();
            $filename = Str::uuid().'_bersih.'.$ext;
            $path = $file->storeAs("laporan_area_kotor/{$laporan->id}", $filename, 'public');

            $laporan->update([
                'path_foto_bersih' => $path,
                'waktu_foto_bersih' => now(),
                'status_tindak_lanjut' => 'selesai',
                'updated_status_at' => now(),
            ]);

            return $laporan->fresh();
        });
    }
}
