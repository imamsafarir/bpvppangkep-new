<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pemberdayaan_peserta_seleksi', function (Blueprint $table) {
            $table->json('pilihan_pelatihan')->nullable()->after('kejuruan');
        });

        Schema::create('pemberdayaan_pleno_kelas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kegiatan_id')
                ->constrained('pemberdayaan_kegiatan_seleksi')
                ->cascadeOnDelete();
            $table->string('nama_kelas');
            $table->string('kejuruan')->nullable();
            $table->unsignedInteger('kuota_utama')->default(16);
            $table->string('status', 30)->default('rencana')->index(); // rencana | disahkan
            $table->text('keterangan')->nullable();
            $table->timestamps();
        });

        Schema::create('pemberdayaan_pleno_penempatan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kegiatan_id')
                ->constrained('pemberdayaan_kegiatan_seleksi')
                ->cascadeOnDelete();
            $table->foreignId('kelas_id')
                ->nullable()
                ->constrained('pemberdayaan_pleno_kelas')
                ->nullOnDelete();
            $table->foreignId('peserta_id')
                ->constrained('pemberdayaan_peserta_seleksi')
                ->cascadeOnDelete();
            $table->string('kategori', 30)->default('utama')->index(); // utama | cadangan | tidak_lulus
            $table->text('catatan')->nullable();
            $table->string('last_move_note')->nullable();
            $table->foreignId('moved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('moved_at')->nullable();
            $table->timestamps();

            $table->unique(['kegiatan_id', 'peserta_id']);
        });

        Schema::create('pemberdayaan_pleno_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kegiatan_id')
                ->constrained('pemberdayaan_kegiatan_seleksi')
                ->cascadeOnDelete();
            $table->foreignId('peserta_id')
                ->constrained('pemberdayaan_peserta_seleksi')
                ->cascadeOnDelete();
            $table->string('from_label');
            $table->string('to_label');
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('catatan')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pemberdayaan_pleno_logs');
        Schema::dropIfExists('pemberdayaan_pleno_penempatan');
        Schema::dropIfExists('pemberdayaan_pleno_kelas');

        Schema::table('pemberdayaan_peserta_seleksi', function (Blueprint $table) {
            $table->dropColumn('pilihan_pelatihan');
        });
    }
};
