<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pemberdayaan_kelas', function (Blueprint $table) {
            $table->foreignId('ketua_kelas_peserta_id')
                ->nullable()
                ->after('instruktur')
                ->constrained('pemberdayaan_peserta_seleksi')
                ->nullOnDelete();
        });

        Schema::table('pemberdayaan_kelas_dokumen', function (Blueprint $table) {
            $table->date('tanggal_dokumentasi')->nullable()->after('jenis');
            $table->unsignedInteger('hari_ke')->nullable()->after('tanggal_dokumentasi');
            $table->foreignId('uploaded_by_peserta_id')
                ->nullable()
                ->after('uploaded_by')
                ->constrained('pemberdayaan_peserta_seleksi')
                ->nullOnDelete();
        });

        Schema::table('pemberdayaan_kelas_peserta', function (Blueprint $table) {
            // Sertifikat Penyelenggara (Pelatihan)
            $table->string('sertifikat_penyelenggara_nomor', 150)->nullable()->after('kebekerjaan_updated_by');
            $table->string('sertifikat_penyelenggara_file_path')->nullable()->after('sertifikat_penyelenggara_nomor');
            $table->boolean('sertifikat_penyelenggara_ready')->default(false)->after('sertifikat_penyelenggara_file_path');
            $table->timestamp('sertifikat_penyelenggara_diambil_at')->nullable()->after('sertifikat_penyelenggara_ready');
            $table->string('sertifikat_penyelenggara_bukti_path')->nullable()->after('sertifikat_penyelenggara_diambil_at');
            $table->string('sertifikat_penyelenggara_penerima', 180)->nullable()->after('sertifikat_penyelenggara_bukti_path');

            // Sertifikat LSP (Kompetensi)
            $table->string('sertifikat_lsp_nomor', 150)->nullable()->after('sertifikat_penyelenggara_penerima');
            $table->string('sertifikat_lsp_file_path')->nullable()->after('sertifikat_lsp_nomor');
            $table->boolean('sertifikat_lsp_ready')->default(false)->after('sertifikat_lsp_file_path');
            $table->timestamp('sertifikat_lsp_diambil_at')->nullable()->after('sertifikat_lsp_ready');
            $table->string('sertifikat_lsp_bukti_path')->nullable()->after('sertifikat_lsp_diambil_at');
            $table->string('sertifikat_lsp_penerima', 180)->nullable()->after('sertifikat_lsp_bukti_path');

            $table->text('sertifikat_catatan')->nullable()->after('sertifikat_lsp_penerima');
        });
    }

    public function down(): void
    {
        Schema::table('pemberdayaan_kelas_peserta', function (Blueprint $table) {
            $table->dropColumn([
                'sertifikat_penyelenggara_nomor',
                'sertifikat_penyelenggara_file_path',
                'sertifikat_penyelenggara_ready',
                'sertifikat_penyelenggara_diambil_at',
                'sertifikat_penyelenggara_bukti_path',
                'sertifikat_penyelenggara_penerima',
                'sertifikat_lsp_nomor',
                'sertifikat_lsp_file_path',
                'sertifikat_lsp_ready',
                'sertifikat_lsp_diambil_at',
                'sertifikat_lsp_bukti_path',
                'sertifikat_lsp_penerima',
                'sertifikat_catatan',
            ]);
        });

        Schema::table('pemberdayaan_kelas_dokumen', function (Blueprint $table) {
            $table->dropConstrainedForeignId('uploaded_by_peserta_id');
            $table->dropColumn(['tanggal_dokumentasi', 'hari_ke']);
        });

        Schema::table('pemberdayaan_kelas', function (Blueprint $table) {
            $table->dropConstrainedForeignId('ketua_kelas_peserta_id');
        });
    }
};
