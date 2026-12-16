<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pemberdayaan_peserta_seleksi', function (Blueprint $table) {
            $table->json('siapkerja_raw')->nullable()->after('tanggal_selesai');
        });
    }

    public function down(): void
    {
        Schema::table('pemberdayaan_peserta_seleksi', function (Blueprint $table) {
            $table->dropColumn('siapkerja_raw');
        });
    }
};
