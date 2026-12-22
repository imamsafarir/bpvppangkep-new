<?php

namespace Modules\Pemberdayaan\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PlenoLog extends Model
{
    protected $table = 'pemberdayaan_pleno_logs';

    protected $fillable = [
        'kegiatan_id',
        'peserta_id',
        'from_label',
        'to_label',
        'user_id',
        'catatan',
    ];

    public function peserta(): BelongsTo
    {
        return $this->belongsTo(PesertaSeleksi::class, 'peserta_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
