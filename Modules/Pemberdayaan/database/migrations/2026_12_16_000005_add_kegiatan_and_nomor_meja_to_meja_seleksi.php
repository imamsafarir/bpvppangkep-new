<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pemberdayaan_meja_seleksi', function (Blueprint $table) {
            $table->foreignId('kegiatan_id')
                ->nullable()
                ->after('id')
                ->constrained('pemberdayaan_kegiatan_seleksi')
                ->cascadeOnDelete();
            $table->unsignedInteger('nomor_meja')->nullable()->after('user_id');
        });
    }

    public function down(): void
    {
        Schema::table('pemberdayaan_meja_seleksi', function (Blueprint $table) {
            $table->dropConstrainedForeignId('kegiatan_id');
            $table->dropColumn('nomor_meja');
        });
    }
};
