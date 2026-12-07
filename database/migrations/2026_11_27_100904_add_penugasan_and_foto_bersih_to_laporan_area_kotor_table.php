<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('laporan_area_kotor', function (Blueprint $table) {
            // Siapa yang membuat laporan: supervisor atau petugas
            // id_pelapor sudah ada, tambah kolom peran pelapor agar bisa dibedakan
            $table->enum('peran_pelapor', ['supervisor', 'petugas'])->default('petugas')->after('id_pelapor');

            // Penugasan terkait (nullable — opsional, diisi saat supervisor assign petugas)
            $table->foreignId('id_penugasan_terkait')
                ->nullable()
                ->constrained('penugasan')
                ->nullOnDelete()
                ->after('peran_pelapor');

            // Petugas yang di-assign untuk membersihkan (supervisor yang assign)
            $table->foreignId('id_petugas_ditugaskan')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete()
                ->after('id_penugasan_terkait');

            // Foto hasil setelah dibersihkan oleh petugas
            $table->string('path_foto_bersih', 500)->nullable()->after('path_foto');

            // Waktu petugas mengirim foto bersih
            $table->timestamp('waktu_foto_bersih')->nullable()->after('path_foto_bersih');

            $table->index('id_penugasan_terkait', 'idx_id_penugasan_terkait');
            $table->index('id_petugas_ditugaskan', 'idx_id_petugas_ditugaskan');
            $table->index('peran_pelapor', 'idx_peran_pelapor');
        });
    }

    public function down(): void
    {
        Schema::table('laporan_area_kotor', function (Blueprint $table) {
            $table->dropForeign(['id_penugasan_terkait']);
            $table->dropForeign(['id_petugas_ditugaskan']);
            $table->dropIndex('idx_id_penugasan_terkait');
            $table->dropIndex('idx_id_petugas_ditugaskan');
            $table->dropIndex('idx_peran_pelapor');
            $table->dropColumn([
                'peran_pelapor',
                'id_penugasan_terkait',
                'id_petugas_ditugaskan',
                'path_foto_bersih',
                'waktu_foto_bersih',
            ]);
        });
    }
};
