<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pemberdayaan_master_soal_ujian', function (Blueprint $table) {
            $table->id();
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
            $table->string('kunci_jawaban', 5)->nullable();
            $table->unsignedInteger('bobot')->default(10);
            $table->unsignedInteger('urutan')->default(1);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pemberdayaan_master_soal_ujian');
    }
};
