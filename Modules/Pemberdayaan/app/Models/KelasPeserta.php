<?php

namespace Modules\Pemberdayaan\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KelasPeserta extends Model
{
    protected $table = 'pemberdayaan_kelas_peserta';

    protected $fillable = [
        'kelas_id',
        'peserta_id',
        'status',
        'sumber',
        'replaced_by_peserta_id',
        'replaces_peserta_id',
        'alasan_perubahan',
        'tempat_lahir',
        'tanggal_lahir',
        'pendidikan_terakhir',
        'ukuran_baju',
        'nama_bank',
        'nomor_rekening',
        'nama_pemilik_rekening',
        'foto_ktp_path',
        'foto_kk_path',
        'foto_ijazah_path',
        'foto_buku_rekening_path',
        'status_daftar_ulang',
        'catatan_verifikasi',
        'verified_by',
        'verified_at',
        'status_kebekerjaan',
        'tempat_bekerja',
        'jabatan_kerja',
        'bidang_usaha',
        'tanggal_mulai_kerja',
        'pendapatan_bulanan',
        'catatan_kebekerjaan',
        'kebekerjaan_updated_at',
        'kebekerjaan_updated_by',
        'sertifikat_penyelenggara_nomor',
        'sertifikat_penyelenggara_file_path',
        'sertifikat_penyelenggara_ready',
        'sertifikat_penyelenggara_diambil_at',
        'sertifikat_penyelenggara_bukti_path',
        'sertifikat_penyelenggara_penerima',
        'sertifikat_lsp_nomor',
        'sertifikat_lsp_file_path',
        'sertifikat_lsp_ready',
        'sertifikat_lsp_diambil_at',
        'sertifikat_lsp_bukti_path',
        'sertifikat_lsp_penerima',
        'sertifikat_catatan',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_lahir' => 'date:Y-m-d',
            'tanggal_mulai_kerja' => 'date:Y-m-d',
            'verified_at' => 'datetime',
            'kebekerjaan_updated_at' => 'datetime',
            'sertifikat_penyelenggara_ready' => 'boolean',
            'sertifikat_penyelenggara_diambil_at' => 'datetime',
            'sertifikat_lsp_ready' => 'boolean',
            'sertifikat_lsp_diambil_at' => 'datetime',
        ];
    }

    public function kelas(): BelongsTo
    {
        return $this->belongsTo(KelasPelatihan::class, 'kelas_id');
    }

    public function peserta(): BelongsTo
    {
        return $this->belongsTo(PesertaSeleksi::class, 'peserta_id');
    }

    public function replacedBy(): BelongsTo
    {
        return $this->belongsTo(PesertaSeleksi::class, 'replaced_by_peserta_id');
    }

    public function replaces(): BelongsTo
    {
        return $this->belongsTo(PesertaSeleksi::class, 'replaces_peserta_id');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function kebekerjaanUpdater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'kebekerjaan_updated_by');
    }
}
