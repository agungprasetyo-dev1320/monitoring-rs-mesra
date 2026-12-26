<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Penugasan extends Model
{
    use HasFactory;

    protected $table = 'penugasan';

    protected $fillable = [
        'id_petugas',
        'id_area',
        'id_pembuat',
        'tanggal_tugas',
        'jam_mulai_rencana',
        'jam_selesai_rencana',
        'instruksi',
        'status_penugasan',
    ];

    protected $appends = ['status_efektif'];

    protected function casts(): array
    {
        return [
            'tanggal_tugas' => 'date',
        ];
    }

    /**
     * Status yang ditampilkan ke user, termasuk status virtual "terlambat".
     *
     * Aturan:
     * - "selesai"     → status DB selesai
     * - "terlambat"   → dijadwalkan/dikerjakan, tanggal sudah lewat, tanpa laporan menunggu/disetujui
     * - lainnya       → ikut status DB
     */
    public function getStatusEfektifAttribute(): string
    {
        $statusDb = $this->status_penugasan;

        if ($statusDb === 'selesai') {
            return 'selesai';
        }

        $today = now('Asia/Jakarta')->toDateString();
        $tglTugas = $this->tanggal_tugas->toDateString();

        if ($tglTugas < $today) {
            $adaLaporanAktif = $this->relationLoaded('laporanPekerjaan')
                ? $this->laporanPekerjaan->whereIn('status_laporan', ['menunggu', 'disetujui'])->isNotEmpty()
                : $this->laporanPekerjaan()->whereIn('status_laporan', ['menunggu', 'disetujui'])->exists();

            if (! $adaLaporanAktif) {
                return 'terlambat';
            }
        }

        return $statusDb;
    }

    public function petugas()
    {
        return $this->belongsTo(User::class, 'id_petugas');
    }

    public function area()
    {
        return $this->belongsTo(Area::class, 'id_area');
    }

    public function pembuat()
    {
        return $this->belongsTo(User::class, 'id_pembuat');
    }

    public function laporanPekerjaan()
    {
        return $this->hasMany(LaporanPekerjaan::class, 'id_penugasan');
    }
}
