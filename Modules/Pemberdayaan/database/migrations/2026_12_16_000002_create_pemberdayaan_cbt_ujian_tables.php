<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pemberdayaan_kegiatan_seleksi', function (Blueprint $table) {
            $table->boolean('enable_wawancara')->default(true)->after('status');
            $table->boolean('enable_ujian')->default(false)->after('enable_wawancara');
            $table->unsignedInteger('durasi_ujian_menit')->default(60)->after('enable_ujian');
            $table->boolean('acak_soal')->default(false)->after('durasi_ujian_menit');
            $table->unsignedInteger('max_pelanggaran')->default(3)->after('acak_soal');
            $table->string('ujian_token', 12)->nullable()->index()->after('max_pelanggaran');
            $table->timestamp('ujian_token_generated_at')->nullable()->after('ujian_token');
        });

        Schema::create('pemberdayaan_soal_ujian', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kegiatan_id')
                ->constrained('pemberdayaan_kegiatan_seleksi')
                ->cascadeOnDelete();
            $table->string('tipe', 20)->default('pg'); // pg | essay
            $table->text('pertanyaan');
            $table->string('gambar_pertanyaan')->nullable();
            $table->text('opsi_a')->nullable();
            $table->string('gambar_a')->nullable();
            $table->text('opsi_b')->nullable();
            $table->string('gambar_b')->nullable();
            $table->text('opsi_c')->nullable();
            $table->string('gambar_c')->nullable();
            $table->text('opsi_d')->nullable();
            $table->string('gambar_d')->nullable();
            $table->string('kunci_jawaban', 5)->nullable(); // A, B, C, D
            $table->unsignedInteger('bobot')->default(10);
            $table->unsignedInteger('urutan')->default(1);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('pemberdayaan_sesi_ujian', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kegiatan_id')
                ->constrained('pemberdayaan_kegiatan_seleksi')
                ->cascadeOnDelete();
            $table->foreignId('peserta_id')
                ->constrained('pemberdayaan_peserta_seleksi')
                ->cascadeOnDelete();
            $table->string('status', 25)->default('berlangsung')->index(); // berlangsung | paused | locked | selesai
            $table->unsignedInteger('remaining_seconds')->default(3600);
            $table->string('session_key', 64)->nullable();
            $table->unsignedInteger('violation_count')->default(0);
            $table->json('violation_log')->nullable();
            $table->json('question_order')->nullable();
            $table->decimal('skor_pg', 6, 2)->default(0);
            $table->decimal('skor_essay', 6, 2)->default(0);
            $table->decimal('total_skor_ujian', 6, 2)->default(0);
            $table->timestamp('last_heartbeat_at')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->timestamps();

            $table->unique(['kegiatan_id', 'peserta_id']);
        });

        Schema::create('pemberdayaan_jawaban_ujian', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sesi_ujian_id')
                ->constrained('pemberdayaan_sesi_ujian')
                ->cascadeOnDelete();
            $table->foreignId('soal_id')
                ->constrained('pemberdayaan_soal_ujian')
                ->cascadeOnDelete();
            $table->string('jawaban_pg', 5)->nullable();
            $table->text('jawaban_essay')->nullable();
            $table->decimal('skor', 6, 2)->nullable();
            $table->text('catatan_penilai')->nullable();
            $table->timestamps();

            $table->unique(['sesi_ujian_id', 'soal_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pemberdayaan_jawaban_ujian');
        Schema::dropIfExists('pemberdayaan_sesi_ujian');
        Schema::dropIfExists('pemberdayaan_soal_ujian');

        Schema::table('pemberdayaan_kegiatan_seleksi', function (Blueprint $table) {
            $table->dropColumn([
                'enable_wawancara',
                'enable_ujian',
                'durasi_ujian_menit',
                'acak_soal',
                'max_pelanggaran',
                'ujian_token',
                'ujian_token_generated_at',
            ]);
        });
    }
};
