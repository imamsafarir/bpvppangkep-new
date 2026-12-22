<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pemberdayaan_dokumentasi_kegiatan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kegiatan_id')
                ->constrained('pemberdayaan_kegiatan_seleksi')
                ->cascadeOnDelete();
            $table->string('tahap', 20)->index(); // seleksi | pleno
            $table->string('judul', 255);
            $table->text('keterangan')->nullable();
            $table->string('kategori', 30)->default('lainnya'); // foto | dokumen | video | lainnya
            $table->string('file_path');
            $table->string('original_name');
            $table->string('stored_name');
            $table->string('mime_type', 120)->nullable();
            $table->unsignedBigInteger('original_size')->default(0);
            $table->unsignedBigInteger('compressed_size')->default(0);
            $table->string('compression_method', 40)->default('none'); // webp | jpeg | office_recompress | gzip | none
            $table->string('storage_encoding', 20)->default('raw'); // raw | gzip
            $table->foreignId('uploaded_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->timestamps();

            $table->index(['kegiatan_id', 'tahap']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pemberdayaan_dokumentasi_kegiatan');
    }
};
