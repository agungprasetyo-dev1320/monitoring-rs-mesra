<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement("ALTER TABLE laporan_area_kotor MODIFY prioritas ENUM('rendah','normal','tinggi','darurat') NOT NULL");
    }

    public function down(): void
    {
        DB::statement("ALTER TABLE laporan_area_kotor MODIFY prioritas ENUM('rendah','normal','tinggi') NOT NULL");
    }
};
