<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pemberdayaan_kegiatan_seleksi', function (Blueprint $table) {
            $table->id();
            $table->string('nama_kegiatan');
            $table->date('tanggal_seleksi');
            $table->string('status', 30)->default('aktif')->index();
            $table->text('keterangan')->nullable();
            $table->timestamps();
        });

        Schema::create('pemberdayaan_master_pertanyaan', function (Blueprint $table) {
            $table->id();
            $table->text('pertanyaan');
            $table->unsignedInteger('max_score')->default(20);
            $table->unsignedInteger('urutan')->default(1);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::table('pemberdayaan_peserta_seleksi', function (Blueprint $table) {
            $table->foreignId('kegiatan_id')
                ->nullable()
                ->after('id')
                ->constrained('pemberdayaan_kegiatan_seleksi')
                ->cascadeOnDelete();
        });

        Schema::table('pemberdayaan_pertanyaan_seleksi', function (Blueprint $table) {
            $table->foreignId('kegiatan_id')
                ->nullable()
                ->after('id')
                ->constrained('pemberdayaan_kegiatan_seleksi')
                ->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('pemberdayaan_pertanyaan_seleksi', function (Blueprint $table) {
            $table->dropConstrainedForeignId('kegiatan_id');
        });

        Schema::table('pemberdayaan_peserta_seleksi', function (Blueprint $table) {
            $table->dropConstrainedForeignId('kegiatan_id');
        });

        Schema::dropIfExists('pemberdayaan_master_pertanyaan');
        Schema::dropIfExists('pemberdayaan_kegiatan_seleksi');
    }
};
