<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class VerifikasiPekerjaan extends Model
{
    use HasFactory;

    protected $table = 'verifikasi_pekerjaan';

    protected $fillable = [
        'id_laporan',
        'id_supervisor',
        'status_verifikasi',
        'catatan_verifikasi',
        'waktu_verifikasi',
    ];

    protected function casts(): array
    {
        return [
            'waktu_verifikasi' => 'datetime',
        ];
    }

    public function laporan()
    {
        return $this->belongsTo(LaporanPekerjaan::class, 'id_laporan');
    }

    public function supervisor()
    {
        return $this->belongsTo(User::class, 'id_supervisor');
    }
}
