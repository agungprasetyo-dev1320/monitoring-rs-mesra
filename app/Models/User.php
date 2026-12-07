<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = [
        'nama_lengkap',
        'email',
        'password',
        'peran',
        'nomor_telepon',
        'status_aktif',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'status_aktif' => 'boolean',
        ];
    }

    public function penugasanSebagaiPetugas()
    {
        return $this->hasMany(Penugasan::class, 'id_petugas');
    }

    public function penugasanSebagaiPembuat()
    {
        return $this->hasMany(Penugasan::class, 'id_pembuat');
    }

    public function laporanPekerjaan()
    {
        return $this->hasMany(LaporanPekerjaan::class, 'id_petugas');
    }

    public function laporanAreaKotor()
    {
        return $this->hasMany(LaporanAreaKotor::class, 'id_pelapor');
    }

    public function verifikasiDibuat()
    {
        return $this->hasMany(VerifikasiPekerjaan::class, 'id_supervisor');
    }
}
