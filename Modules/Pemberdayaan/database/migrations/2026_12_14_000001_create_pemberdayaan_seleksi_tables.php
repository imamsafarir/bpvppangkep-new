<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pemberdayaan_tim_seleksi', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('pemberdayaan_meja_seleksi', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('nama_meja');
            $table->string('lokasi');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('pemberdayaan_pertanyaan_seleksi', function (Blueprint $table) {
            $table->id();
            $table->text('pertanyaan');
            $table->unsignedInteger('max_score')->default(10);
            $table->unsignedInteger('urutan')->default(1);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('pemberdayaan_peserta_seleksi', function (Blueprint $table) {
            $table->id();
            $table->string('nomor_antrian', 20)->unique();
            $table->string('kode_transaksi', 100)->nullable()->index();
            $table->string('nik', 32)->nullable()->index();
            $table->string('nama');
            $table->string('no_hp', 32)->nullable();
            $table->string('email')->nullable();
            $table->string('gender', 10)->nullable();
            $table->text('alamat')->nullable();
            $table->string('vin_code', 100)->nullable();
            $table->string('program_pelatihan')->nullable();
            $table->string('course_code', 100)->nullable();
            $table->string('kejuruan')->nullable();
            $table->string('metode_pelatihan', 50)->nullable();
            $table->date('tanggal_mulai')->nullable();
            $table->date('tanggal_selesai')->nullable();
            $table->string('status', 30)->default('menunggu')->index();
            $table->foreignId('meja_id')->nullable()->constrained('pemberdayaan_meja_seleksi')->nullOnDelete();
            $table->foreignId('penilai_id')->nullable()->constrained('users')->nullOnDelete();
            $table->decimal('total_skor', 6, 2)->nullable();
            $table->text('catatan_seleksi')->nullable();
            $table->timestamp('dipanggil_at')->nullable();
            $table->timestamp('selesai_at')->nullable();
            $table->timestamps();
        });

        Schema::create('pemberdayaan_nilai_seleksi', function (Blueprint $table) {
            $table->id();
            $table->foreignId('peserta_id')->constrained('pemberdayaan_peserta_seleksi')->cascadeOnDelete();
            $table->foreignId('pertanyaan_id')->constrained('pemberdayaan_pertanyaan_seleksi')->cascadeOnDelete();
            $table->foreignId('penilai_id')->nullable()->constrained('users')->nullOnDelete();
            $table->decimal('skor', 6, 2)->default(0);
            $table->text('catatan')->nullable();
            $table->timestamps();

            $table->unique(['peserta_id', 'pertanyaan_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pemberdayaan_nilai_seleksi');
        Schema::dropIfExists('pemberdayaan_peserta_seleksi');
        Schema::dropIfExists('pemberdayaan_pertanyaan_seleksi');
        Schema::dropIfExists('pemberdayaan_meja_seleksi');
        Schema::dropIfExists('pemberdayaan_tim_seleksi');
    }
};
