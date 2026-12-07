<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Area extends Model
{
    use HasFactory;

    protected $fillable = [
        'kode_area',
        'nama_area',
        'jenis_area',
        'lokasi',
        'deskripsi',
        'status_aktif',
        'qr_code_data',
    ];

    protected function casts(): array
    {
        return [
            'status_aktif' => 'boolean',
        ];
    }

    public function penugasan()
    {
        return $this->hasMany(Penugasan::class, 'id_area');
    }

    public function laporanAreaKotor()
    {
        return $this->hasMany(LaporanAreaKotor::class, 'id_area');
    }
}
