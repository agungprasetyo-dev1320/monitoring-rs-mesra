<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('areas', function (Blueprint $table) {
            $table->id();
            $table->string('kode_area', 50)->unique();
            $table->string('nama_area', 150)->unique();
            $table->string('jenis_area', 100);
            $table->string('lokasi', 255)->nullable();
            $table->text('deskripsi')->nullable();
            $table->boolean('status_aktif')->default(true);
            $table->string('qr_code_data', 255)->unique();
            $table->timestamps();
            $table->index('kode_area', 'idx_areas_kode_area');
            $table->index('status_aktif', 'idx_areas_status_aktif');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('areas');
    }
};
