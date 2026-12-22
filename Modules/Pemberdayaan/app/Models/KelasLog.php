<?php

namespace Modules\Pemberdayaan\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KelasLog extends Model
{
    protected $table = 'pemberdayaan_kelas_logs';

    protected $fillable = [
        'kelas_id',
        'peserta_id',
        'aksi',
        'deskripsi',
        'alasan',
        'user_id',
    ];

    public function kelas(): BelongsTo
    {
        return $this->belongsTo(KelasPelatihan::class, 'kelas_id');
    }

    public function peserta(): BelongsTo
    {
        return $this->belongsTo(PesertaSeleksi::class, 'peserta_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
