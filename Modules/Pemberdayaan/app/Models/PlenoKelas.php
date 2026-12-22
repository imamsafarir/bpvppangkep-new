<?php

namespace Modules\Pemberdayaan\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class PlenoKelas extends Model
{
    protected $table = 'pemberdayaan_pleno_kelas';

    protected $fillable = [
        'kegiatan_id',
        'nama_kelas',
        'kejuruan',
        'kuota_utama',
        'status',
        'keterangan',
    ];

    protected function casts(): array
    {
        return [
            'kuota_utama' => 'integer',
        ];
    }

    public function kegiatan(): BelongsTo
    {
        return $this->belongsTo(KegiatanSeleksi::class, 'kegiatan_id');
    }

    public function penempatan(): HasMany
    {
        return $this->hasMany(PlenoPenempatan::class, 'kelas_id');
    }

    public function kelasPelatihan(): HasOne
    {
        return $this->hasOne(KelasPelatihan::class, 'pleno_kelas_id');
    }
}
