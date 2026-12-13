<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LaporanKekurangan extends Model
{
    protected $table = 'laporan_kekurangan';

    protected $fillable = [
        'id_petugas',
        'nama_item',
        'jumlah_dibutuhkan',
        'satuan',
        'catatan',
        'status',
        'catatan_respons',
        'waktu_lapor',
        'updated_status_at',
    ];

    protected function casts(): array
    {
        return [
            'waktu_lapor' => 'datetime',
            'updated_status_at' => 'datetime',
        ];
    }

    public function petugas()
    {
        return $this->belongsTo(User::class, 'id_petugas');
    }

    public function foto()
    {
        return $this->hasMany(FotoKekurangan::class, 'id_kekurangan');
    }
}
