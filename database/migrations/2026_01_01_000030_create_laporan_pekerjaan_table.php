<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('laporan_pekerjaan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('id_penugasan')->constrained('penugasan');
            $table->foreignId('id_petugas')->constrained('users');
            $table->timestamp('waktu_lapor');
            $table->text('catatan_pekerjaan')->nullable();
            $table->enum('status_laporan', ['menunggu', 'minta_revisi', 'disetujui', 'ditolak'])->default('menunggu');
            $table->timestamps();
            $table->index('id_penugasan', 'idx_lap_pekerjaan_id_penugasan');
            $table->index('id_petugas', 'idx_lap_pekerjaan_id_petugas');
            $table->index('status_laporan', 'idx_lap_pekerjaan_status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('laporan_pekerjaan');
    }
};
