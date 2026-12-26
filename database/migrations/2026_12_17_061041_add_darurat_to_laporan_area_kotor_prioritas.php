<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        /** SQLite (dipakai di test) tidak mendukung ALTER COLUMN untuk enum.
         *  Di SQLite enum di-store sebagai TEXT, jadi nilai 'darurat' sudah valid.
         *  Modifikasi kolom hanya dijalankan di MySQL/MariaDB.
         */
        if (DB::getDriverName() !== 'sqlite') {
            DB::statement("ALTER TABLE laporan_area_kotor MODIFY prioritas ENUM('rendah','normal','tinggi','darurat') NOT NULL DEFAULT 'normal'");
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'sqlite') {
            DB::statement("ALTER TABLE laporan_area_kotor MODIFY prioritas ENUM('rendah','normal','tinggi') NOT NULL DEFAULT 'normal'");
        }
    }
};
