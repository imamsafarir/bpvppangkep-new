<?php

namespace Modules\Pemberdayaan\Models;

use Illuminate\Database\Eloquent\Model;

class MasterSoalUjian extends Model
{
    protected $table = 'pemberdayaan_master_soal_ujian';

    protected $fillable = [
        'tipe',
        'pertanyaan',
        'gambar_pertanyaan',
        'opsi_a',
        'gambar_a',
        'opsi_b',
        'gambar_b',
        'opsi_c',
        'gambar_c',
        'opsi_d',
        'gambar_d',
        'kunci_jawaban',
        'bobot',
        'urutan',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'bobot' => 'integer',
            'urutan' => 'integer',
            'is_active' => 'boolean',
        ];
    }
}
