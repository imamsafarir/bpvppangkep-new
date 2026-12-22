<?php

namespace Modules\Pemberdayaan\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SoalUjian extends Model
{
    protected $table = 'pemberdayaan_soal_ujian';

    protected $fillable = [
        'kegiatan_id',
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

    public function kegiatan(): BelongsTo
    {
        return $this->belongsTo(KegiatanSeleksi::class, 'kegiatan_id');
    }
}
