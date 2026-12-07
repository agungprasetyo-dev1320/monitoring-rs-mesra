<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LaporanPekerjaan extends Model
{
    use HasFactory;

    protected $table = 'laporan_pekerjaan';

    protected $fillable = [
        'id_penugasan',
        'id_petugas',
        'waktu_lapor',
        'catatan_pekerjaan',
        'status_laporan',
    ];

    protected function casts(): array
    {
        return [
            'waktu_lapor' => 'datetime',
        ];
    }

    public function penugasan()
    {
        return $this->belongsTo(Penugasan::class, 'id_penugasan');
    }

    public function petugas()
    {
        return $this->belongsTo(User::class, 'id_petugas');
    }

    public function foto()
    {
        return $this->hasMany(FotoLaporan::class, 'id_laporan');
    }

    public function verifikasi()
    {
        return $this->hasOne(VerifikasiPekerjaan::class, 'id_laporan');
    }
}
