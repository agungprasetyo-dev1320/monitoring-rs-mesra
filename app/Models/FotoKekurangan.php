<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class FotoKekurangan extends Model
{
    protected $table = 'foto_kekurangan';

    protected $fillable = [
        'id_kekurangan',
        'path_foto',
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

    public function kekurangan()
    {
        return $this->belongsTo(LaporanKekurangan::class, 'id_kekurangan');
    }
}
