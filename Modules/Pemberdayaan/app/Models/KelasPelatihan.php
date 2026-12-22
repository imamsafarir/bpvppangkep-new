<?php

namespace Modules\Pemberdayaan\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class KelasPelatihan extends Model
{
    protected $table = 'pemberdayaan_kelas';

    protected $fillable = [
        'kegiatan_id',
        'pleno_kelas_id',
        'nama_kelas',
        'program_pelatihan',
        'kejuruan',
        'batch',
        'tanggal_mulai',
        'tanggal_selesai',
        'instruktur',
        'ketua_kelas_peserta_id',
        'status',
        'kuota_utama',
        'keterangan',
        'sk_nomor',
        'sk_template_path',
        'sk_draft_path',
        'sk_final_path',
        'sk_final_uploaded_at',
        'daftar_hadir_template_path',
        'daftar_hadir_generated_path',
        'daftar_hadir_generated_at',
        'daftar_hadir_final_path',
        'daftar_hadir_final_uploaded_at',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_mulai' => 'date:Y-m-d',
            'tanggal_selesai' => 'date:Y-m-d',
            'kuota_utama' => 'integer',
            'sk_final_uploaded_at' => 'datetime',
            'daftar_hadir_generated_at' => 'datetime',
            'daftar_hadir_final_uploaded_at' => 'datetime',
        ];
    }

    public function kegiatan(): BelongsTo
    {
        return $this->belongsTo(KegiatanSeleksi::class, 'kegiatan_id');
    }

    public function plenoKelas(): BelongsTo
    {
        return $this->belongsTo(PlenoKelas::class, 'pleno_kelas_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function ketuaKelas(): BelongsTo
    {
        return $this->belongsTo(PesertaSeleksi::class, 'ketua_kelas_peserta_id');
    }

    public function pesertaKelas(): HasMany
    {
        return $this->hasMany(KelasPeserta::class, 'kelas_id');
    }

    public function dokumen(): HasMany
    {
        return $this->hasMany(KelasDokumen::class, 'kelas_id')->orderByDesc('id');
    }

    public function logs(): HasMany
    {
        return $this->hasMany(KelasLog::class, 'kelas_id')->orderByDesc('id');
    }
}
