<?php

namespace Modules\Pemberdayaan\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MejaSeleksi extends Model
{
    protected $table = 'pemberdayaan_meja_seleksi';

    protected $fillable = [
        'kegiatan_id',
        'user_id',
        'nomor_meja',
        'nama_meja',
        'lokasi',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'nomor_meja' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function kegiatan(): BelongsTo
    {
        return $this->belongsTo(KegiatanSeleksi::class, 'kegiatan_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function pesertaAktif(): HasMany
    {
        return $this->hasMany(PesertaSeleksi::class, 'meja_id')
            ->whereIn('status', ['dipanggil', 'sedang_seleksi'])
            ->orderBy('dipanggil_at');
    }
}
