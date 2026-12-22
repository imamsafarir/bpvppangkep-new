<?php

namespace Modules\Pemberdayaan\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KelasDokumen extends Model
{
    protected $table = 'pemberdayaan_kelas_dokumen';

    protected $fillable = [
        'kelas_id',
        'jenis',
        'slot_kode',
        'tanggal_dokumentasi',
        'hari_ke',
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
        'uploaded_by_peserta_id',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_dokumentasi' => 'date:Y-m-d',
            'hari_ke' => 'integer',
            'original_size' => 'integer',
            'compressed_size' => 'integer',
        ];
    }

    public function kelas(): BelongsTo
    {
        return $this->belongsTo(KelasPelatihan::class, 'kelas_id');
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function pesertaUploader(): BelongsTo
    {
        return $this->belongsTo(PesertaSeleksi::class, 'uploaded_by_peserta_id');
    }
}
