<?php

namespace Database\Seeders;

use App\Models\Area;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class AreaSeeder extends Seeder
{
    public function run(): void
    {
        $areas = [
            // Ruangan utama
            ['kode' => 'IGD-01',  'nama' => 'Ruang IGD',                    'jenis' => 'ruangan', 'lokasi' => 'Gedung A, Lantai 1'],
            ['kode' => 'RWI-01',  'nama' => 'Ruang Rawat Inap Kelas I',     'jenis' => 'ruangan', 'lokasi' => 'Gedung B, Lantai 2'],
            ['kode' => 'RWI-02',  'nama' => 'Ruang Rawat Inap Kelas II',    'jenis' => 'ruangan', 'lokasi' => 'Gedung B, Lantai 3'],
            ['kode' => 'RWI-03',  'nama' => 'Ruang Rawat Inap Kelas III',   'jenis' => 'ruangan', 'lokasi' => 'Gedung B, Lantai 4'],
            ['kode' => 'OK-01',   'nama' => 'Ruang Operasi',                'jenis' => 'ruangan', 'lokasi' => 'Gedung C, Lantai 2'],
            ['kode' => 'ICU-01',  'nama' => 'Ruang ICU',                    'jenis' => 'ruangan', 'lokasi' => 'Gedung C, Lantai 3'],
            ['kode' => 'NICU-01', 'nama' => 'Ruang NICU',                   'jenis' => 'ruangan', 'lokasi' => 'Gedung C, Lantai 3'],
            ['kode' => 'VK-01',   'nama' => 'Ruang VK',                     'jenis' => 'ruangan', 'lokasi' => 'Gedung C, Lantai 2'],
            // Wilayah & fasilitas
            ['kode' => 'KOR-01',  'nama' => 'Koridor Utama',                'jenis' => 'wilayah', 'lokasi' => 'Gedung A, Lantai 1'],
            ['kode' => 'TOL-01',  'nama' => 'Toilet Umum Lantai 1',         'jenis' => 'ruangan', 'lokasi' => 'Gedung A, Lantai 1'],
            ['kode' => 'TOL-02',  'nama' => 'Toilet Umum Lantai 2',         'jenis' => 'ruangan', 'lokasi' => 'Gedung B, Lantai 2'],
            ['kode' => 'TOL-03',  'nama' => 'Toilet Umum Lantai 3',         'jenis' => 'ruangan', 'lokasi' => 'Gedung B, Lantai 3'],
            ['kode' => 'SMP-01',  'nama' => 'Area Pengelolaan Sampah',      'jenis' => 'wilayah', 'lokasi' => 'Luar Gedung — Belakang RS'],
            ['kode' => 'PAR-01',  'nama' => 'Area Parkir',                  'jenis' => 'wilayah', 'lokasi' => 'Luar Gedung'],
        ];

        foreach ($areas as $area) {
            if (Area::where('kode_area', $area['kode'])->exists()) {
                continue;
            }

            Area::create([
                'kode_area' => $area['kode'],
                'nama_area' => $area['nama'],
                'jenis_area' => $area['jenis'],
                'lokasi' => $area['lokasi'],
                'deskripsi' => 'Area kebersihan '.$area['nama'],
                'status_aktif' => true,
                'qr_code_data' => 'AREA-'.$area['kode'].'-'.strtoupper(Str::random(8)),
            ]);
        }
    }
}
