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

    protected function casts(): array
    {
        return [
            'tanggal_tugas' => 'date',
        ];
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
