<?php

namespace Modules\Pemberdayaan\Models;

use Illuminate\Database\Eloquent\Model;

class PertanyaanSeleksi extends Model
{
    protected $table = 'pemberdayaan_pertanyaan_seleksi';

    protected $fillable = [
        'kegiatan_id',
        'pertanyaan',
        'max_score',
        'urutan',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'max_score' => 'integer',
            'urutan' => 'integer',
            'is_active' => 'boolean',
        ];
    }
}
