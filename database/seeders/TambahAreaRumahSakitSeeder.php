<?php

namespace Database\Seeders;

use App\Models\Area;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class TambahAreaRumahSakitSeeder extends Seeder
{
    /**
     * Area tambahan yang dibutuhkan untuk jadwal harian otomatis RS Mesra.
     * Seeder ini idempoten — skip jika kode_area sudah ada.
     */
    public function run(): void
    {
        $areas = [
            // ── Rawat Inap Kelas III (kelas I & II sudah ada) ──
            [
                'kode' => 'RWI-03',
                'nama' => 'Ruang Rawat Inap Kelas III',
                'jenis' => 'ruangan',
                'lokasi' => 'Gedung B, Lantai 4',
                'deskripsi' => 'Ruang rawat inap kelas III dengan kapasitas lebih besar',
            ],

            // ── ICU ──
            [
                'kode' => 'ICU-01',
                'nama' => 'Ruang ICU',
                'jenis' => 'ruangan',
                'lokasi' => 'Gedung C, Lantai 3',
                'deskripsi' => 'Intensive Care Unit — perawatan intensif dewasa',
            ],

            // ── NICU ──
            [
                'kode' => 'NICU-01',
                'nama' => 'Ruang NICU',
                'jenis' => 'ruangan',
                'lokasi' => 'Gedung C, Lantai 3',
                'deskripsi' => 'Neonatal Intensive Care Unit — perawatan intensif bayi baru lahir',
            ],

            // ── VK (Verlos Kamer / Ruang Bersalin) ──
            [
                'kode' => 'VK-01',
                'nama' => 'Ruang VK',
                'jenis' => 'ruangan',
                'lokasi' => 'Gedung C, Lantai 2',
                'deskripsi' => 'Verlos Kamer — ruang bersalin dan persalinan',
            ],

            // ── Pengelolaan Sampah ──
            [
                'kode' => 'SMP-01',
                'nama' => 'Area Pengelolaan Sampah',
                'jenis' => 'wilayah',
                'lokasi' => 'Luar Gedung — Belakang RS',
                'deskripsi' => 'Titik pengumpulan, pemilahan, dan pembuangan sampah medis & non-medis',
            ],

            // ── Toilet Lantai 2 & 3 (pelengkap Toilet Umum L1) ──
            [
                'kode' => 'TOL-02',
                'nama' => 'Toilet Umum Lantai 2',
                'jenis' => 'ruangan',
                'lokasi' => 'Gedung B, Lantai 2',
                'deskripsi' => 'Toilet umum untuk pengunjung dan pasien rawat inap lantai 2',
            ],
            [
                'kode' => 'TOL-03',
                'nama' => 'Toilet Umum Lantai 3',
                'jenis' => 'ruangan',
                'lokasi' => 'Gedung B, Lantai 3',
                'deskripsi' => 'Toilet umum untuk pengunjung dan pasien rawat inap lantai 3',
            ],
        ];

        foreach ($areas as $area) {
            // Skip jika sudah ada berdasarkan kode_area
            if (Area::where('kode_area', $area['kode'])->exists()) {
                $this->command->line("  <comment>SKIP</comment> {$area['kode']} — sudah ada.");

                continue;
            }

            Area::create([
                'kode_area' => $area['kode'],
                'nama_area' => $area['nama'],
                'jenis_area' => $area['jenis'],
                'lokasi' => $area['lokasi'],
                'deskripsi' => $area['deskripsi'],
                'status_aktif' => true,
                'qr_code_data' => 'AREA-'.$area['kode'].'-'.strtoupper(Str::random(8)),
            ]);

            $this->command->line("  <info>OK</info>    {$area['kode']} — {$area['nama']} ditambahkan.");
        }
    }
}
