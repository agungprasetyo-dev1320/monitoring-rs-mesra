<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('laporan_area_kotor', function (Blueprint $table) {
            $table->id();
            $table->foreignId('id_area')->constrained('areas');
            $table->foreignId('id_pelapor')->constrained('users');
            $table->text('deskripsi_kondisi');
            $table->string('path_foto', 500);
            $table->enum('prioritas', ['rendah', 'normal', 'tinggi'])->default('normal');
            $table->enum('status_tindak_lanjut', ['baru', 'diproses', 'selesai'])->default('baru');
            $table->timestamp('waktu_lapor');
            $table->text('catatan_tindak_lanjut')->nullable();
            $table->timestamp('updated_status_at')->nullable();
            $table->timestamps();
            $table->index('id_area', 'idx_lap_akotor_id_area');
            $table->index('id_pelapor', 'idx_lap_akotor_id_pelapor');
            $table->index('prioritas', 'idx_lap_akotor_prioritas');
            $table->index('status_tindak_lanjut', 'idx_lap_akotor_status');
            $table->index('waktu_lapor', 'idx_lap_akotor_waktu_lapor');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('laporan_area_kotor');
    }
};
