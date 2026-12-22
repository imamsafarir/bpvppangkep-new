<?php

namespace Modules\Pemberdayaan\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SesiUjian extends Model
{
    protected $table = 'pemberdayaan_sesi_ujian';

    protected $fillable = [
        'kegiatan_id',
        'peserta_id',
        'status',
        'remaining_seconds',
        'session_key',
        'violation_count',
        'violation_log',
        'question_order',
        'skor_pg',
        'skor_essay',
        'total_skor_ujian',
        'last_heartbeat_at',
        'started_at',
        'finished_at',
    ];

    protected function casts(): array
    {
        return [
            'remaining_seconds' => 'integer',
            'violation_count' => 'integer',
            'violation_log' => 'array',
            'question_order' => 'array',
            'skor_pg' => 'float',
            'skor_essay' => 'float',
            'total_skor_ujian' => 'float',
            'last_heartbeat_at' => 'datetime',
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
        ];
    }

    public function kegiatan(): BelongsTo
    {
        return $this->belongsTo(KegiatanSeleksi::class, 'kegiatan_id');
    }

    public function peserta(): BelongsTo
    {
        return $this->belongsTo(PesertaSeleksi::class, 'peserta_id');
    }

    public function jawaban(): HasMany
    {
        return $this->hasMany(JawabanUjian::class, 'sesi_ujian_id');
    }
}
