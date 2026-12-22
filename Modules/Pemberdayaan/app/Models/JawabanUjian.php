<?php

namespace Modules\Pemberdayaan\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class JawabanUjian extends Model
{
    protected $table = 'pemberdayaan_jawaban_ujian';

    protected $fillable = [
        'sesi_ujian_id',
        'soal_id',
        'jawaban_pg',
        'jawaban_essay',
        'skor',
        'catatan_penilai',
    ];

    protected function casts(): array
    {
        return [
            'skor' => 'float',
        ];
    }

    public function sesi(): BelongsTo
    {
        return $this->belongsTo(SesiUjian::class, 'sesi_ujian_id');
    }

    public function soal(): BelongsTo
    {
        return $this->belongsTo(SoalUjian::class, 'soal_id');
    }
}
