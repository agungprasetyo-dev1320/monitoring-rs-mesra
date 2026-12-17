<?php

namespace App\Services;

use App\Models\Area;
use App\Models\Penugasan;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Validation\ValidationException;

class PenugasanService
{
    /**
     * Ambil daftar Penugasan milik petugas yang login, dengan filter opsional.
     *
     * @param  array{status?: string, q?: string}  $filter
     */
    public function indexSaya(User $user, array $filter = []): Collection
    {
        $query = Penugasan::where('id_petugas', $user->id)
            ->with([
                'area:id,nama_area,kode_area,lokasi',
                'laporanPekerjaan' => function ($q) {
                    $q->latest('waktu_lapor')->with(['verifikasi']);
                },
            ]);

        if (! empty($filter['status'])) {
            $query->where('status_penugasan', $filter['status']);
        }

        if (! empty($filter['q'])) {
            $query->whereHas('area', function ($q) use ($filter) {
                $q->where('nama_area', 'like', '%'.$filter['q'].'%');
            });
        }

        return $query->orderBy('tanggal_tugas', 'desc')->get();
    }

    /**
     * Buat Penugasan baru berstatus dijadwalkan.
     *
     * @param  array{id_petugas: int, id_area: int, id_pembuat: int, tanggal_tugas: string, jam_mulai_rencana: string, jam_selesai_rencana: string, instruksi?: string|null}  $data
     *
     * @throws ValidationException
     */
    public function store(array $data): Penugasan
    {
        // Pastikan petugas berperan petugas
        $petugas = User::find($data['id_petugas']);
        if (! $petugas || $petugas->peran !== 'petugas') {
            throw ValidationException::withMessages([
                'id_petugas' => ['Pengguna bukan merupakan petugas kebersihan.'],
            ]);
        }

        // Pastikan area aktif
        $area = Area::find($data['id_area']);
        if (! $area || ! $area->status_aktif) {
            throw ValidationException::withMessages([
                'id_area' => ['Area tidak aktif atau tidak ditemukan.'],
            ]);
        }

        // Cegah duplikasi: petugas + area + tanggal + jam mulai yang sama
        $sudahAda = Penugasan::where('id_petugas', $data['id_petugas'])
            ->where('id_area', $data['id_area'])
            ->where('tanggal_tugas', $data['tanggal_tugas'])
            ->where('jam_mulai_rencana', $data['jam_mulai_rencana'])
            ->exists();

        if ($sudahAda) {
            throw ValidationException::withMessages([
                'duplikat' => ['Penugasan dengan petugas, area, tanggal, dan jam yang sama sudah ada.'],
            ]);
        }

        $data['status_penugasan'] = 'dijadwalkan';

        $penugasan = Penugasan::create($data);
        $penugasan->load(['petugas:id,nama_lengkap', 'area:id,nama_area,kode_area']);

        return $penugasan;
    }

    /**
     * Perbarui jam_mulai_rencana dan jam_selesai_rencana Penugasan.
     * Hanya boleh jika status masih dijadwalkan.
     *
     * @param  array{jam_mulai_rencana: string, jam_selesai_rencana: string}  $data
     *
     * @throws ValidationException
     */
    public function update(Penugasan $penugasan, array $data): Penugasan
    {
        if ($penugasan->status_penugasan !== 'dijadwalkan') {
            throw ValidationException::withMessages([
                'status' => ['Penugasan tidak dapat diubah karena sudah dikerjakan atau selesai.'],
            ]);
        }

        $penugasan->update($data);
        $penugasan->load(['petugas:id,nama_lengkap', 'area:id,nama_area,kode_area,lokasi']);

        return $penugasan;
    }

    /**
     * Hapus Penugasan. Hanya boleh jika status masih dijadwalkan.
     *
     * @throws ValidationException
     */
    public function destroy(Penugasan $penugasan): void
    {
        if ($penugasan->status_penugasan !== 'dijadwalkan') {
            throw ValidationException::withMessages([
                'status' => ['Penugasan tidak dapat dihapus karena sudah dikerjakan atau selesai.'],
            ]);
        }

        $penugasan->delete();
    }

    /**
     * Mulai mengerjakan Penugasan.
     * Periksa kepemilikan, status, sesi, dan kesesuaian QR code.
     *
     * @throws ValidationException
     * @throws AuthorizationException
     */
    public function mulai(User $user, Penugasan $penugasan, string $qrCodeData): void
    {
        // Hanya milik petugas yang login
        if ($penugasan->id_petugas !== $user->id) {
            throw new AuthorizationException('Akses ditolak.');
        }

        // Hanya bisa mulai jika masih dijadwalkan
        if ($penugasan->status_penugasan !== 'dijadwalkan') {
            throw ValidationException::withMessages([
                'status' => ['Penugasan sudah dimulai atau selesai.'],
            ]);
        }

        // Validasi sesi: jam sekarang harus sudah mencapai jam_mulai_rencana
        if (! $this->cekSesi($penugasan)) {
            throw ValidationException::withMessages([
                'sesi' => [
                    "Tugas ini baru bisa dimulai pukul {$penugasan->jam_mulai_rencana}. "
                    .'Silakan tunggu hingga sesi Anda dimulai.',
                ],
            ]);
        }

        // Cocokkan QR dengan area penugasan
        if (! $this->cekQr($penugasan, $qrCodeData)) {
            $namaArea = $penugasan->area->nama_area ?? '';

            throw ValidationException::withMessages([
                'qr_code_data' => ["QR ini bukan untuk area {$namaArea}."],
            ]);
        }

        $penugasan->update(['status_penugasan' => 'dikerjakan']);
        $penugasan->load(['area:id,nama_area,kode_area,lokasi', 'petugas:id,nama_lengkap']);
    }

    /**
     * Periksa apakah waktu server sudah mencapai jam_mulai_rencana pada tanggal_tugas.
     * Mengembalikan true jika now() >= jam_mulai_rencana.
     */
    public function cekSesi(Penugasan $penugasan): bool
    {
        $sekarangMenit = $this->jamKeMenit(now()->format('H:i'));
        $mulaiMenit = $this->jamKeMenit($penugasan->jam_mulai_rencana);

        return $sekarangMenit >= $mulaiMenit;
    }

    /**
     * Periksa apakah qrCodeData cocok dengan qr_code_data area penugasan.
     */
    public function cekQr(Penugasan $penugasan, string $qrCodeData): bool
    {
        return $penugasan->area?->qr_code_data === $qrCodeData;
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
