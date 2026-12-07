<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class LaporanAreaKotor extends Model
{
    use HasFactory;

    protected $table = 'laporan_area_kotor';

    protected $fillable = [
        'id_area',
        'id_pelapor',
        'peran_pelapor',
        'id_penugasan_terkait',
        'id_petugas_ditugaskan',
        'deskripsi_kondisi',
        'path_foto',
        'path_foto_bersih',
        'waktu_foto_bersih',
        'prioritas',
        'status_tindak_lanjut',
        'waktu_lapor',
        'catatan_tindak_lanjut',
        'updated_status_at',
    ];

    protected $appends = ['foto_url', 'foto_bersih_url'];

    protected function casts(): array
    {
        return [
            'waktu_lapor' => 'datetime',
            'updated_status_at' => 'datetime',
            'waktu_foto_bersih' => 'datetime',
        ];
    }

    public function getFotoUrlAttribute(): string
    {
        return Storage::disk('public')->url($this->path_foto);
    }

    public function getFotoBersihUrlAttribute(): ?string
    {
        if (! $this->path_foto_bersih) {
            return null;
        }

        return Storage::disk('public')->url($this->path_foto_bersih);
    }

    public function area()
    {
        return $this->belongsTo(Area::class, 'id_area');
    }

    public function pelapor()
    {
        return $this->belongsTo(User::class, 'id_pelapor');
    }

    public function petugasDitugaskan()
    {
        return $this->belongsTo(User::class, 'id_petugas_ditugaskan');
    }

    public function penugasanTerkait()
    {
        return $this->belongsTo(Penugasan::class, 'id_penugasan_terkait');
    }
}
