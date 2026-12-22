<?php

namespace Modules\Pemberdayaan\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DokumentasiKegiatan extends Model
{
    protected $table = 'pemberdayaan_dokumentasi_kegiatan';

    protected $fillable = [
        'kegiatan_id',
        'tahap',
        'judul',
        'keterangan',
        'kategori',
        'file_path',
        'original_name',
        'stored_name',
        'mime_type',
        'original_size',
        'compressed_size',
        'compression_method',
        'storage_encoding',
        'uploaded_by',
    ];

    protected function casts(): array
    {
        return [
            'original_size' => 'integer',
            'compressed_size' => 'integer',
        ];
    }

    public function kegiatan(): BelongsTo
    {
        return $this->belongsTo(KegiatanSeleksi::class, 'kegiatan_id');
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }
}
