<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pemberdayaan_kelas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kegiatan_id')
                ->constrained('pemberdayaan_kegiatan_seleksi')
                ->cascadeOnDelete();
            $table->foreignId('pleno_kelas_id')
                ->nullable()
                ->constrained('pemberdayaan_pleno_kelas')
                ->nullOnDelete();
            $table->string('nama_kelas');
            $table->string('program_pelatihan');
            $table->string('kejuruan')->nullable();
            $table->string('batch', 50)->nullable();
            $table->date('tanggal_mulai')->nullable();
            $table->date('tanggal_selesai')->nullable();
            $table->string('instruktur', 500)->nullable();
            $table->string('status', 30)->default('persiapan'); // persiapan | berjalan | selesai
            $table->unsignedInteger('kuota_utama')->default(16);
            $table->text('keterangan')->nullable();

            // SK Penyelenggara (SRIKANDI)
            $table->string('sk_nomor', 150)->nullable();
            $table->string('sk_template_path')->nullable();
            $table->string('sk_draft_path')->nullable();
            $table->string('sk_final_path')->nullable();
            $table->timestamp('sk_final_uploaded_at')->nullable();

            // Template & Generated Daftar Hadir (.docx)
            $table->string('daftar_hadir_template_path')->nullable();
            $table->string('daftar_hadir_generated_path')->nullable();
            $table->timestamp('daftar_hadir_generated_at')->nullable();

            $table->foreignId('created_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->timestamps();

            $table->index(['kegiatan_id', 'status']);
        });

        Schema::create('pemberdayaan_kelas_peserta', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kelas_id')
                ->constrained('pemberdayaan_kelas')
                ->cascadeOnDelete();
            $table->foreignId('peserta_id')
                ->constrained('pemberdayaan_peserta_seleksi')
                ->cascadeOnDelete();
            $table->string('status', 30)->default('aktif'); // aktif | cadangan | diganti | mengundurkan_diri
            $table->string('sumber', 40)->default('pleno_utama'); // pleno_utama | pleno_cadangan | cadangan_kelas_lain | pool_seleksi | sinkron_pleno
            $table->foreignId('replaced_by_peserta_id')
                ->nullable()
                ->constrained('pemberdayaan_peserta_seleksi')
                ->nullOnDelete();
            $table->foreignId('replaces_peserta_id')
                ->nullable()
                ->constrained('pemberdayaan_peserta_seleksi')
                ->nullOnDelete();
            $table->text('alasan_perubahan')->nullable();
            $table->foreignId('updated_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->timestamps();

            $table->unique(['kelas_id', 'peserta_id']);
        });

        Schema::create('pemberdayaan_kelas_dokumen', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kelas_id')
                ->constrained('pemberdayaan_kelas')
                ->cascadeOnDelete();
            $table->string('jenis', 30)->default('instruktur'); // instruktur | dokumentasi | penyelenggara
            $table->string('judul');
            $table->text('keterangan')->nullable();
            $table->string('kategori', 30)->default('dokumen'); // foto | dokumen | video | lainnya
            $table->string('file_path');
            $table->string('original_name');
            $table->string('stored_name');
            $table->string('mime_type', 120)->nullable();
            $table->unsignedBigInteger('original_size')->default(0);
            $table->unsignedBigInteger('compressed_size')->default(0);
            $table->string('compression_method', 40)->default('none');
            $table->string('storage_encoding', 20)->default('raw');
            $table->foreignId('uploaded_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->timestamps();

            $table->index(['kelas_id', 'jenis']);
        });

        Schema::create('pemberdayaan_kelas_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kelas_id')
                ->constrained('pemberdayaan_kelas')
                ->cascadeOnDelete();
            $table->foreignId('peserta_id')
                ->nullable()
                ->constrained('pemberdayaan_peserta_seleksi')
                ->nullOnDelete();
            $table->string('aksi', 60);
            $table->text('deskripsi');
            $table->text('alasan')->nullable();
            $table->foreignId('user_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->timestamps();

            $table->index(['kelas_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pemberdayaan_kelas_logs');
        Schema::dropIfExists('pemberdayaan_kelas_dokumen');
        Schema::dropIfExists('pemberdayaan_kelas_peserta');
        Schema::dropIfExists('pemberdayaan_kelas');
    }
};
