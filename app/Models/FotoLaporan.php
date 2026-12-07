<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class FotoLaporan extends Model
{
    use HasFactory;

    protected $table = 'foto_laporan';

    protected $fillable = [
        'id_laporan',
        'path_foto',
        'keterangan_foto',
        'waktu_unggah',
    ];

    protected $appends = ['url'];

    protected function casts(): array
    {
        return [
            'waktu_unggah' => 'datetime',
        ];
    }

    public function getUrlAttribute(): string
    {
        return Storage::disk('public')->url($this->path_foto);
    }

    public function laporan()
    {
        return $this->belongsTo(LaporanPekerjaan::class, 'id_laporan');
    }
}
