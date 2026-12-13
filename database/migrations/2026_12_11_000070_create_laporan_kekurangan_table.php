<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('laporan_kekurangan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('id_petugas')->constrained('users');
            $table->string('nama_item', 200);
            $table->unsignedInteger('jumlah_dibutuhkan');
            $table->string('satuan', 50);                      // pcs, liter, roll, dll
            $table->text('catatan')->nullable();
            $table->enum('status', ['baru', 'diproses', 'selesai'])->default('baru');
            $table->text('catatan_respons')->nullable();       // balasan supervisor
            $table->timestamp('waktu_lapor');
            $table->timestamp('updated_status_at')->nullable();
            $table->timestamps();

            $table->index('id_petugas', 'idx_kekurangan_id_petugas');
            $table->index('status', 'idx_kekurangan_status');
            $table->index('waktu_lapor', 'idx_kekurangan_waktu_lapor');
        });

        Schema::create('foto_kekurangan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('id_kekurangan')
                ->constrained('laporan_kekurangan')
                ->onDelete('cascade');
            $table->string('path_foto', 500);
            $table->timestamp('waktu_unggah');
            $table->timestamps();

            $table->index('id_kekurangan', 'idx_foto_kekurangan_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('foto_kekurangan');
        Schema::dropIfExists('laporan_kekurangan');
    }
};
