<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pemberdayaan_kelas_dokumen', function (Blueprint $table) {
            $table->string('slot_kode', 60)->nullable()->after('jenis');
            $table->index(['kelas_id', 'slot_kode']);
        });
    }

    public function down(): void
    {
        Schema::table('pemberdayaan_kelas_dokumen', function (Blueprint $table) {
            $table->dropIndex(['kelas_id', 'slot_kode']);
            $table->dropColumn('slot_kode');
        });
    }
};
