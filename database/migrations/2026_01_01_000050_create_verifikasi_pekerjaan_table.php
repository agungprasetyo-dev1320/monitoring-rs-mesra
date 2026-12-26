<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('verifikasi_pekerjaan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('id_laporan')->unique()->constrained('laporan_pekerjaan');
            $table->foreignId('id_supervisor')->constrained('users');
            $table->enum('status_verifikasi', ['disetujui', 'minta_revisi', 'ditolak']);
            $table->text('catatan_verifikasi')->nullable();
            $table->timestamp('waktu_verifikasi');
            $table->timestamps();
            $table->index('id_laporan', 'idx_verifikasi_id_laporan');
            $table->index('status_verifikasi', 'idx_verifikasi_status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('verifikasi_pekerjaan');
    }
};
