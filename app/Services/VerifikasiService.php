<?php

namespace App\Services;

use App\Models\LaporanPekerjaan;
use App\Models\User;
use App\Models\VerifikasiPekerjaan;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class VerifikasiService
{
    /**
     * Ambil semua laporan pekerjaan yang masih berstatus 'menunggu' verifikasi,
     * diurutkan dari yang paling awal dilaporkan.
     *
     * @return Collection<int, LaporanPekerjaan>
     */
    public function index(): Collection
    {
        return LaporanPekerjaan::where('status_laporan', 'menunggu')
            ->with([
                'penugasan.area:id,nama_area',
                'petugas:id,nama_lengkap',
                'foto',
            ])
            ->orderBy('waktu_lapor')
            ->get();
    }

    /**
     * Ambil riwayat laporan yang sudah diverifikasi dengan filter opsional per tanggal/bulan/tahun.
     * Default bila tidak ada filter: hari ini.
     *
     * @param  array{tanggal?: string|null, bulan?: int|null, tahun?: int|null}  $filter
     * @return Collection<int, LaporanPekerjaan>
     */
    public function riwayat(array $filter = []): Collection
    {
        $query = LaporanPekerjaan::whereIn('status_laporan', ['disetujui', 'minta_revisi', 'ditolak'])
            ->with([
                'penugasan.area:id,nama_area,lokasi',
                'petugas:id,nama_lengkap',
                'foto',
                'verifikasi.supervisor:id,nama_lengkap',
            ]);

        if (! empty($filter['tanggal'])) {
            $query->whereDate('waktu_lapor', $filter['tanggal']);
        } elseif (! empty($filter['bulan']) && ! empty($filter['tahun'])) {
            $query->whereMonth('waktu_lapor', $filter['bulan'])
                ->whereYear('waktu_lapor', $filter['tahun']);
        } elseif (! empty($filter['tahun'])) {
            $query->whereYear('waktu_lapor', $filter['tahun']);
        } else {
            $query->whereDate('waktu_lapor', today());
        }

        return $query->orderBy('waktu_lapor', 'desc')->get();
    }

    /**
     * Simpan keputusan verifikasi laporan pekerjaan.
     *
     * Aturan bisnis:
     * - Laporan yang sudah berstatus 'disetujui' (final) tidak dapat diverifikasi ulang.
     * - Catatan wajib diisi bila status_verifikasi adalah 'minta_revisi' atau 'ditolak'.
     * - Bila disetujui, status penugasan terkait diperbarui menjadi 'selesai'.
     *
     * @param  User  $supervisor  Pengguna supervisor yang melakukan verifikasi.
     * @param  LaporanPekerjaan  $laporan  Laporan yang akan diverifikasi.
     * @param  array{status_verifikasi: string, catatan_verifikasi?: string|null}  $data  Data tervalidasi.
     *
     * @throws ValidationException 422 bila laporan sudah final atau catatan tidak diisi.
     */
    public function store(User $supervisor, LaporanPekerjaan $laporan, array $data): VerifikasiPekerjaan
    {
        if ($laporan->status_laporan === 'disetujui') {
            throw ValidationException::withMessages([
                'status_laporan' => ['Laporan sudah final dan tidak dapat diverifikasi ulang.'],
            ]);
        }

        $statusVerifikasi = $data['status_verifikasi'];
        $catatanVerifikasi = $data['catatan_verifikasi'] ?? null;

        if (in_array($statusVerifikasi, ['minta_revisi', 'ditolak']) && empty($catatanVerifikasi)) {
            throw ValidationException::withMessages([
                'catatan_verifikasi' => ['Catatan wajib diisi saat meminta revisi atau menolak laporan.'],
            ]);
        }

        return DB::transaction(function () use ($supervisor, $laporan, $statusVerifikasi, $catatanVerifikasi): VerifikasiPekerjaan {
            $verifikasi = VerifikasiPekerjaan::create([
                'id_laporan' => $laporan->id,
                'id_supervisor' => $supervisor->id,
                'status_verifikasi' => $statusVerifikasi,
                'catatan_verifikasi' => $catatanVerifikasi,
                'waktu_verifikasi' => now(),
            ]);

            $laporan->update(['status_laporan' => $statusVerifikasi]);

            if ($statusVerifikasi === 'disetujui') {
                $laporan->penugasan()->update(['status_penugasan' => 'selesai']);
            }

            $verifikasi->load(['laporan', 'supervisor:id,nama_lengkap']);

            return $verifikasi;
        });
    }
}
