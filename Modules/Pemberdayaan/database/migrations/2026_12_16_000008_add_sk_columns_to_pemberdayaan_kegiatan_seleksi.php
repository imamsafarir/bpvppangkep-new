<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pemberdayaan_kegiatan_seleksi', function (Blueprint $table) {
            $table->string('nomor_sk', 150)->nullable()->after('keterangan');
            $table->string('sk_template_path')->nullable()->after('nomor_sk');
            $table->string('sk_draft_path')->nullable()->after('sk_template_path');
            $table->string('sk_final_path')->nullable()->after('sk_draft_path');
            $table->timestamp('sk_final_uploaded_at')->nullable()->after('sk_final_path');
        });
    }

    public function down(): void
    {
        Schema::table('pemberdayaan_kegiatan_seleksi', function (Blueprint $table) {
            $table->dropColumn([
                'nomor_sk',
                'sk_template_path',
                'sk_draft_path',
                'sk_final_path',
                'sk_final_uploaded_at',
            ]);
        });
    }
};
