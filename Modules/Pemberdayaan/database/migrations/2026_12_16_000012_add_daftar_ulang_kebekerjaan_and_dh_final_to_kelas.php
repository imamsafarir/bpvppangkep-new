<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pemberdayaan_kelas', function (Blueprint $table) {
            $table->string('daftar_hadir_final_path')->nullable()->after('daftar_hadir_generated_at');
            $table->timestamp('daftar_hadir_final_uploaded_at')->nullable()->after('daftar_hadir_final_path');
        });

        Schema::table('pemberdayaan_kelas_peserta', function (Blueprint $table) {
            // Biodata tambahan & Rekening Daftar Ulang
            $table->string('tempat_lahir', 120)->nullable()->after('alasan_perubahan');
            $table->date('tanggal_lahir')->nullable()->after('tempat_lahir');
            $table->string('pendidikan_terakhir', 100)->nullable()->after('tanggal_lahir');
            $table->string('ukuran_baju', 20)->nullable()->after('pendidikan_terakhir');
            $table->string('nama_bank', 100)->nullable()->after('ukuran_baju');
            $table->string('nomor_rekening', 80)->nullable()->after('nama_bank');
            $table->string('nama_pemilik_rekening', 180)->nullable()->after('nomor_rekening');

            // Foto / Scan Dokumen Verifikasi Daftar Ulang
            $table->string('foto_ktp_path')->nullable()->after('nama_pemilik_rekening');
            $table->string('foto_kk_path')->nullable()->after('foto_ktp_path');
            $table->string('foto_ijazah_path')->nullable()->after('foto_kk_path');
            $table->string('foto_buku_rekening_path')->nullable()->after('foto_ijazah_path');

            $table->string('status_daftar_ulang', 30)->default('belum')->after('foto_buku_rekening_path');
            $table->text('catatan_verifikasi')->nullable()->after('status_daftar_ulang');
            $table->foreignId('verified_by')->nullable()->after('catatan_verifikasi')->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable()->after('verified_by');

            // Data Kebekerjaan Peserta / Alumni
            $table->string('status_kebekerjaan', 40)->default('belum_bekerja')->after('verified_at');
            $table->string('tempat_bekerja', 255)->nullable()->after('status_kebekerjaan');
            $table->string('jabatan_kerja', 180)->nullable()->after('tempat_bekerja');
            $table->string('bidang_usaha', 180)->nullable()->after('jabatan_kerja');
            $table->date('tanggal_mulai_kerja')->nullable()->after('bidang_usaha');
            $table->string('pendapatan_bulanan', 100)->nullable()->after('tanggal_mulai_kerja');
            $table->text('catatan_kebekerjaan')->nullable()->after('pendapatan_bulanan');
            $table->timestamp('kebekerjaan_updated_at')->nullable()->after('catatan_kebekerjaan');
            $table->foreignId('kebekerjaan_updated_by')->nullable()->after('kebekerjaan_updated_at')->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('pemberdayaan_kelas_peserta', function (Blueprint $table) {
            $table->dropConstrainedForeignId('verified_by');
            $table->dropConstrainedForeignId('kebekerjaan_updated_by');
            $table->dropColumn([
                'tempat_lahir',
                'tanggal_lahir',
                'pendidikan_terakhir',
                'ukuran_baju',
                'nama_bank',
                'nomor_rekening',
                'nama_pemilik_rekening',
                'foto_ktp_path',
                'foto_kk_path',
                'foto_ijazah_path',
                'foto_buku_rekening_path',
                'status_daftar_ulang',
                'catatan_verifikasi',
                'verified_at',
                'status_kebekerjaan',
                'tempat_bekerja',
                'jabatan_kerja',
                'bidang_usaha',
                'tanggal_mulai_kerja',
                'pendapatan_bulanan',
                'catatan_kebekerjaan',
                'kebekerjaan_updated_at',
            ]);
        });

        Schema::table('pemberdayaan_kelas', function (Blueprint $table) {
            $table->dropColumn([
                'daftar_hadir_final_path',
                'daftar_hadir_final_uploaded_at',
            ]);
        });
    }
};
