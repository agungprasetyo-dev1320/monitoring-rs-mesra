<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('penugasan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('id_petugas')->constrained('users');
            $table->foreignId('id_area')->constrained('areas');
            $table->foreignId('id_pembuat')->constrained('users');
            $table->date('tanggal_tugas');
            $table->time('jam_mulai_rencana');
            $table->time('jam_selesai_rencana');
            $table->text('instruksi')->nullable();
            $table->enum('status_penugasan', ['dijadwalkan', 'dikerjakan', 'selesai'])->default('dijadwalkan');
            $table->timestamps();
            $table->index('id_petugas', 'idx_penugasan_id_petugas');
            $table->index('id_area', 'idx_penugasan_id_area');
            $table->index('status_penugasan', 'idx_penugasan_status');
            $table->index('tanggal_tugas', 'idx_penugasan_tanggal_tugas');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('penugasan');
    }
};
