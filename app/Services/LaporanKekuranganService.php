<?php

namespace App\Services;

use App\Models\FotoKekurangan;
use App\Models\LaporanKekurangan;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class LaporanKekuranganService
{
    /**
     * Allowed status transitions.
     *
     * @var array<string, string>
     */
    private const TRANSITION_MAP = [
        'baru' => 'diproses',
        'diproses' => 'selesai',
    ];

    /**
     * Store a new laporan kekurangan with optional photos (max 3).
     *
     * @param  array{
     *     nama_item: string,
     *     jumlah_dibutuhkan: int,
     *     satuan: string,
     *     catatan?: string|null,
     * }  $data
     * @param  array<int, UploadedFile>  $files
     */
    public function store(User $user, array $data, array $files): LaporanKekurangan
    {
        return DB::transaction(function () use ($user, $data, $files): LaporanKekurangan {
            $laporan = LaporanKekurangan::create([
                'id_petugas' => $user->id,
                'nama_item' => $data['nama_item'],
                'jumlah_dibutuhkan' => $data['jumlah_dibutuhkan'],
                'satuan' => $data['satuan'],
                'catatan' => $data['catatan'] ?? null,
                'status' => 'baru',
                'waktu_lapor' => now(),
            ]);

            foreach (array_slice($files, 0, 3) as $file) {
                $ext = $file->getClientOriginalExtension();
                $filename = Str::uuid().'.'.$ext;
                $path = $file->storeAs(
                    "laporan_kekurangan/{$laporan->id}",
                    $filename,
                    'public'
                );

                FotoKekurangan::create([
                    'id_kekurangan' => $laporan->id,
                    'path_foto' => $path,
                    'waktu_unggah' => now(),
                ]);
            }

            $laporan->load(['petugas:id,nama_lengkap', 'foto']);

            return $laporan;
        });
    }

    /**
     * Update the status of a laporan, enforcing the transition map.
     *
     * Allowed transitions: baru → diproses, diproses → selesai.
     *
     * @throws ValidationException
     */
    public function updateStatus(
        LaporanKekurangan $laporan,
        string $status,
        ?string $catatanRespons
    ): LaporanKekurangan {
        $currentStatus = $laporan->status;

        if (
            ! isset(self::TRANSITION_MAP[$currentStatus])
            || self::TRANSITION_MAP[$currentStatus] !== $status
        ) {
            throw ValidationException::withMessages([
                'status' => [
                    "Transisi dari '{$currentStatus}' ke '{$status}' tidak diizinkan.",
                    'Transisi yang diizinkan: baru → diproses, diproses → selesai.',
                ],
            ]);
        }

        $laporan->update([
            'status' => $status,
            'catatan_respons' => $catatanRespons ?? $laporan->catatan_respons,
            'updated_status_at' => now(),
        ]);

        $laporan->load(['petugas:id,nama_lengkap', 'foto']);

        return $laporan;
    }

    /**
     * Delete a laporan along with its photos, only if status is 'baru'.
     *
     * @throws ValidationException
     */
    public function destroy(User $user, LaporanKekurangan $laporan): void
    {
        if ($laporan->status !== 'baru') {
            throw ValidationException::withMessages([
                'status' => ['Laporan tidak dapat dihapus karena sudah diproses.'],
            ]);
        }

        DB::transaction(function () use ($laporan): void {
            $laporan->loadMissing('foto');

            foreach ($laporan->foto as $foto) {
                Storage::disk('public')->delete($foto->path_foto);
            }

            $laporan->delete();
        });
    }
}
