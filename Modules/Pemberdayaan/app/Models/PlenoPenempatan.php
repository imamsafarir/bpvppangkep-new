<?php

namespace Modules\Pemberdayaan\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PlenoPenempatan extends Model
{
    protected $table = 'pemberdayaan_pleno_penempatan';

    protected $fillable = [
        'kegiatan_id',
        'kelas_id',
        'peserta_id',
        'kategori',
        'catatan',
        'last_move_note',
        'moved_by',
        'moved_at',
    ];

    protected function casts(): array
    {
        return [
            'moved_at' => 'datetime',
        ];
    }

    public function kegiatan(): BelongsTo
    {
        return $this->belongsTo(KegiatanSeleksi::class, 'kegiatan_id');
    }

    public function kelas(): BelongsTo
    {
        return $this->belongsTo(PlenoKelas::class, 'kelas_id');
    }

    public function peserta(): BelongsTo
    {
        return $this->belongsTo(PesertaSeleksi::class, 'peserta_id');
    }

    public function mover(): BelongsTo
    {
        return $this->belongsTo(User::class, 'moved_by');
    }
}
