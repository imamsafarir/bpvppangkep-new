<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pemberdayaan_kegiatan_seleksi', function (Blueprint $table) {
            $table->string('pleno_nomor_surat', 150)->nullable()->after('sk_final_uploaded_at');
            $table->string('pleno_template_path')->nullable()->after('pleno_nomor_surat');
            $table->string('pleno_draft_path')->nullable()->after('pleno_template_path');
            $table->string('pleno_final_path')->nullable()->after('pleno_draft_path');
            $table->timestamp('pleno_final_uploaded_at')->nullable()->after('pleno_final_path');
        });
    }

    public function down(): void
    {
        Schema::table('pemberdayaan_kegiatan_seleksi', function (Blueprint $table) {
            $table->dropColumn([
                'pleno_nomor_surat',
                'pleno_template_path',
                'pleno_draft_path',
                'pleno_final_path',
                'pleno_final_uploaded_at',
            ]);
        });
    }
};
