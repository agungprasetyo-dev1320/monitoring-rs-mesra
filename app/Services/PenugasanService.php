<?php

namespace App\Services;

use App\Models\Area;
use App\Models\Penugasan;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Validation\ValidationException;

class PenugasanService
{
    /**
     * Ambil penugasan bertanggal hari ini (Asia/Jakarta) dengan filter opsional, berpaginasi.
     *
     * @param  array{status?: string, id_petugas?: string, q?: string}  $filter
     */
    public function indexHariIni(array $filter = [], int $perPage = 15): LengthAwarePaginator
    {
        $today = now('Asia/Jakarta')->toDateString();

        $query = Penugasan::with([
            'petugas:id,nama_lengkap',
            'area:id,nama_area,kode_area',
            'laporanPekerjaan:id,id_penugasan,status_laporan',
        ])
            ->whereDate('tanggal_tugas', $today)
            ->orderBy('jam_mulai_rencana');

        $this->terapkanFilterDaftar($query, $filter);

        return $query->paginate($perPage)->withQueryString();
    }

    /**
     * Ambil penugasan sebelum hari ini (Asia/Jakarta) dengan filter opsional, berpaginasi.
     *
     * @param  array{status?: string, id_petugas?: string, q?: string}  $filter
     */
    public function indexRiwayat(array $filter = [], int $perPage = 15): LengthAwarePaginator
    {
        $today = now('Asia/Jakarta')->toDateString();

        $query = Penugasan::with([
            'petugas:id,nama_lengkap',
            'area:id,nama_area,kode_area',
            'laporanPekerjaan:id,id_penugasan,status_laporan',
        ])
            ->whereDate('tanggal_tugas', '<', $today)
            ->orderByDesc('tanggal_tugas')
            ->orderBy('jam_mulai_rencana');

        $this->terapkanFilterDaftar($query, $filter);

        return $query->paginate($perPage)->withQueryString();
    }

    /**
     * Terapkan filter status efektif, petugas, dan cari area ke query.
     *
     * "terlambat"   → dijadwalkan/dikerjakan, tanggal lewat, tanpa laporan menunggu/disetujui
     * "dijadwalkan" → status DB dijadwalkan, tanggal tidak lewat
     * "dikerjakan"  → status DB dikerjakan, tanggal tidak lewat atau ada laporan aktif
     * "selesai"     → status DB selesai
     *
     * @param  array{status?: string, id_petugas?: string, q?: string}  $filter
     */
    private function terapkanFilterDaftar(Builder $query, array $filter): void
    {
        if (! empty($filter['status'])) {
            $today = now('Asia/Jakarta')->toDateString();
            $this->filterStatusEfektif($query, $filter['status'], $today);
        }

        if (! empty($filter['id_petugas'])) {
            $query->where('id_petugas', $filter['id_petugas']);
        }

        if (! empty($filter['q'])) {
            $query->whereHas('area', fn ($q) => $q->where('nama_area', 'like', '%'.$filter['q'].'%'));
        }
    }

    /**
     * Filter untuk query tugas milik petugas sendiri.
     *
     * @param  string|null  $today  Tanggal hari ini; null = ambil dari now()
     * @param  array{status?: string, q?: string}  $filter
     */
    private function terapkanFilterSaya(Builder $query, array $filter, ?string $today): void
    {
        if (! empty($filter['status'])) {
            $today = $today ?? now('Asia/Jakarta')->toDateString();
            $this->filterStatusEfektif($query, $filter['status'], $today);
        }

        if (! empty($filter['q'])) {
            $query->whereHas('area', fn ($q) => $q->where('nama_area', 'like', '%'.$filter['q'].'%'));
        }
    }

    /**
     * Terapkan kondisi WHERE yang sesuai dengan definisi statusEfektif di model Penugasan.
     * Harus selalu sinkron dengan Penugasan::getStatusEfektifAttribute().
     */
    private function filterStatusEfektif(Builder $query, string $status, string $today): void
    {
        match ($status) {
            'terlambat' => $query
                ->whereIn('status_penugasan', ['dijadwalkan', 'dikerjakan'])
                ->whereDate('tanggal_tugas', '<', $today)
                ->whereDoesntHave('laporanPekerjaan', fn ($q) => $q->whereIn('status_laporan', ['menunggu', 'disetujui'])),

            'dijadwalkan' => $query
                ->where('status_penugasan', 'dijadwalkan')
                ->whereDate('tanggal_tugas', '>=', $today),

            'dikerjakan' => $query
                ->where('status_penugasan', 'dikerjakan')
                ->where(fn ($q) => $q
                    ->whereDate('tanggal_tugas', '>=', $today)
                    ->orWhereHas('laporanPekerjaan', fn ($q2) => $q2->whereIn('status_laporan', ['menunggu', 'disetujui']))
                ),

            'selesai' => $query->where('status_penugasan', 'selesai'),

            default => $query->where('status_penugasan', $status),
        };
    }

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
     * Tugas hari ini milik petugas (Asia/Jakarta), urut jam mulai, berpaginasi.
     * Filter status mendukung nilai virtual "terlambat".
     *
     * @param  array{status?: string, q?: string}  $filter
     */
    public function indexSayaHariIni(User $user, array $filter = [], int $perPage = 15): LengthAwarePaginator
    {
        $today = now('Asia/Jakarta')->toDateString();

        $query = Penugasan::where('id_petugas', $user->id)
            ->whereDate('tanggal_tugas', $today)
            ->with([
                'area:id,nama_area,kode_area,lokasi',
                'laporanPekerjaan' => fn ($q) => $q->latest('waktu_lapor')->with('verifikasi'),
            ])
            ->orderBy('jam_mulai_rencana');

        $this->terapkanFilterSaya($query, $filter, $today);

        return $query->paginate($perPage)->withQueryString();
    }

    /**
     * Riwayat tugas milik petugas (tanggal sebelum hari ini, Asia/Jakarta), berpaginasi.
     * Filter status mendukung nilai virtual "terlambat".
     *
     * @param  array{status?: string, q?: string, tanggal?: string}  $filter
     */
    public function indexSayaRiwayat(User $user, array $filter = [], int $perPage = 15): LengthAwarePaginator
    {
        $today = now('Asia/Jakarta')->toDateString();

        $query = Penugasan::where('id_petugas', $user->id)
            ->whereDate('tanggal_tugas', '<', $today)
            ->with([
                'area:id,nama_area,kode_area,lokasi',
                'laporanPekerjaan' => fn ($q) => $q->latest('waktu_lapor')->with('verifikasi'),
            ])
            ->orderByDesc('tanggal_tugas')
            ->orderBy('jam_mulai_rencana');

        $this->terapkanFilterSaya($query, $filter, null);

        if (! empty($filter['tanggal'])) {
            $query->whereDate('tanggal_tugas', $filter['tanggal']);
        }

        return $query->paginate($perPage)->withQueryString();
    }

    /**
     * Hitung status efektif sebuah Penugasan.
     * Mendelegasikan ke accessor model agar logika terpusat.
     *
     * @return string status_penugasan asli atau "terlambat"
     */
    public function statusEfektif(Penugasan $penugasan): string
    {
        return $penugasan->status_efektif;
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

        // Cegah bentrok jam: petugas + tanggal yang sama dengan rentang jam yang overlap
        $bentrok = Penugasan::where('id_petugas', $data['id_petugas'])
            ->whereDate('tanggal_tugas', $data['tanggal_tugas'])
            ->where(function ($q) use ($data) {
                // overlap terjadi bila mulai_baru < selesai_lama AND selesai_baru > mulai_lama
                $q->where('jam_mulai_rencana', '<', $data['jam_selesai_rencana'])
                    ->where('jam_selesai_rencana', '>', $data['jam_mulai_rencana']);
            })
            ->exists();

        if ($bentrok) {
            throw ValidationException::withMessages([
                'duplikat' => ['Petugas sudah memiliki penugasan lain yang bentrok pada jam tersebut.'],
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

        // Tolak jika tanggal penugasan sudah lewat
        $today = now('Asia/Jakarta')->toDateString();
        if ($penugasan->tanggal_tugas->toDateString() < $today) {
            throw ValidationException::withMessages([
                'sesi' => ['Penugasan tidak dapat dimulai. Tanggal penugasan sudah lewat.'],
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
