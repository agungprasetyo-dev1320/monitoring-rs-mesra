<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        User::create([
            'nama_lengkap' => 'Supervisor RS Mesra',
            'email' => 'supervisor@rs-mesra.id',
            'password' => Hash::make('password123'),
            'peran' => 'supervisor',
            'nomor_telepon' => '081234567890',
            'status_aktif' => true,
        ]);

        User::create([
            'nama_lengkap' => 'Ahmad Petugas Kebersihan',
            'email' => 'petugas1@rs-mesra.id',
            'password' => Hash::make('password123'),
            'peran' => 'petugas',
            'nomor_telepon' => '081234567891',
            'status_aktif' => true,
        ]);

        User::create([
            'nama_lengkap' => 'Budi Petugas Kebersihan',
            'email' => 'petugas2@rs-mesra.id',
            'password' => Hash::make('password123'),
            'peran' => 'petugas',
            'nomor_telepon' => '081234567892',
            'status_aktif' => true,
        ]);

        User::create([
            'nama_lengkap' => 'Manager RS Mesra',
            'email' => 'manajemen@rs-mesra.id',
            'password' => Hash::make('password123'),
            'peran' => 'manajemen',
            'nomor_telepon' => '081234567893',
            'status_aktif' => true,
        ]);
    }
}
