<?php

namespace Modules\Pemberdayaan\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class KegiatanSeleksi extends Model
{
    protected $table = 'pemberdayaan_kegiatan_seleksi';

    protected $fillable = [
        'nama_kegiatan',
        'tanggal_seleksi',
        'tanggal_selesai',
        'status',
        'keterangan',
        'enable_wawancara',
        'enable_ujian',
        'durasi_ujian_menit',
        'acak_soal',
        'max_pelanggaran',
        'ujian_token',
        'ujian_token_generated_at',
        'nomor_sk',
        'sk_template_path',
        'sk_draft_path',
        'sk_final_path',
        'sk_final_uploaded_at',
        'pleno_nomor_surat',
        'pleno_template_path',
        'pleno_draft_path',
        'pleno_final_path',
        'pleno_final_uploaded_at',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_seleksi' => 'date:Y-m-d',
            'tanggal_selesai' => 'date:Y-m-d',
            'enable_wawancara' => 'boolean',
            'enable_ujian' => 'boolean',
            'durasi_ujian_menit' => 'integer',
            'acak_soal' => 'boolean',
            'max_pelanggaran' => 'integer',
            'ujian_token_generated_at' => 'datetime',
            'sk_final_uploaded_at' => 'datetime',
            'pleno_final_uploaded_at' => 'datetime',
        ];
    }

    public function peserta(): HasMany
    {
        return $this->hasMany(PesertaSeleksi::class, 'kegiatan_id');
    }

    public function pertanyaan(): HasMany
    {
        return $this->hasMany(PertanyaanSeleksi::class, 'kegiatan_id')->orderBy('urutan')->orderBy('id');
    }

    public function soalUjian(): HasMany
    {
        return $this->hasMany(SoalUjian::class, 'kegiatan_id')->orderBy('urutan')->orderBy('id');
    }

    public function sesiUjian(): HasMany
    {
        return $this->hasMany(SesiUjian::class, 'kegiatan_id');
    }

    public function dokumentasi(): HasMany
    {
        return $this->hasMany(DokumentasiKegiatan::class, 'kegiatan_id')->orderByDesc('id');
    }

    public function plenoKelas(): HasMany
    {
        return $this->hasMany(PlenoKelas::class, 'kegiatan_id')->orderBy('id');
    }

    public function plenoPenempatan(): HasMany
    {
        return $this->hasMany(PlenoPenempatan::class, 'kegiatan_id');
    }
}
