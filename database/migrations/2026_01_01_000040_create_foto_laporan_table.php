<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('foto_laporan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('id_laporan')->constrained('laporan_pekerjaan')->onDelete('cascade');
            $table->string('path_foto', 500);
            $table->text('keterangan_foto')->nullable();
            $table->timestamp('waktu_unggah');
            $table->timestamps();
            $table->index('id_laporan', 'idx_foto_laporan_id_laporan');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('foto_laporan');
    }
};
