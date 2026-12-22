<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pemberdayaan_peserta_seleksi', function (Blueprint $table) {
            $table->dropUnique(['nomor_antrian']);
            $table->unique(['kegiatan_id', 'nomor_antrian'], 'peserta_kegiatan_antrian_unique');
        });
    }

    public function down(): void
    {
        Schema::table('pemberdayaan_peserta_seleksi', function (Blueprint $table) {
            $table->dropUnique('peserta_kegiatan_antrian_unique');
            $table->unique('nomor_antrian');
        });
    }
};
