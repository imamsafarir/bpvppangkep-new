<?php

namespace Modules\Pemberdayaan\Models;

use Illuminate\Database\Eloquent\Model;

class MasterPertanyaan extends Model
{
    protected $table = 'pemberdayaan_master_pertanyaan';

    protected $fillable = [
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
