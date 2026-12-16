<?php

namespace Modules\Pemberdayaan\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NilaiSeleksi extends Model
{
    protected $table = 'pemberdayaan_nilai_seleksi';

    protected $fillable = [
        'peserta_id',
        'pertanyaan_id',
        'penilai_id',
        'skor',
        'catatan',
    ];

    protected function casts(): array
    {
        return [
            'skor' => 'float',
        ];
    }

    public function peserta(): BelongsTo
    {
        return $this->belongsTo(PesertaSeleksi::class, 'peserta_id');
    }

    public function pertanyaan(): BelongsTo
    {
        return $this->belongsTo(PertanyaanSeleksi::class, 'pertanyaan_id');
    }

    public function penilai(): BelongsTo
    {
        return $this->belongsTo(User::class, 'penilai_id');
    }
}
