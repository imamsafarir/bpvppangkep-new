<?php

namespace Modules\Pemberdayaan\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class PesertaSeleksi extends Model
{
    protected $table = 'pemberdayaan_peserta_seleksi';

    protected $fillable = [
        'kegiatan_id',
        'nomor_antrian',
        'kode_transaksi',
        'nik',
        'nama',
        'no_hp',
        'email',
        'gender',
        'alamat',
        'vin_code',
        'program_pelatihan',
        'course_code',
        'kejuruan',
        'pilihan_pelatihan',
        'metode_pelatihan',
        'tanggal_mulai',
        'tanggal_selesai',
        'siapkerja_raw',
        'status',
        'meja_id',
        'penilai_id',
        'total_skor',
        'catatan_seleksi',
        'dipanggil_at',
        'selesai_at',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_mulai' => 'date:Y-m-d',
            'tanggal_selesai' => 'date:Y-m-d',
            'pilihan_pelatihan' => 'array',
            'siapkerja_raw' => 'array',
            'total_skor' => 'float',
            'dipanggil_at' => 'datetime',
            'selesai_at' => 'datetime',
        ];
    }

    public function meja(): BelongsTo
    {
        return $this->belongsTo(MejaSeleksi::class, 'meja_id');
    }

    public function penilai(): BelongsTo
    {
        return $this->belongsTo(User::class, 'penilai_id');
    }

    public function nilai(): HasMany
    {
        return $this->hasMany(NilaiSeleksi::class, 'peserta_id');
    }

    public function sesiUjian(): HasOne
    {
        return $this->hasOne(SesiUjian::class, 'peserta_id');
    }

    public function penempatan(): HasOne
    {
        return $this->hasOne(PlenoPenempatan::class, 'peserta_id');
    }

    public function plenoLogs(): HasMany
    {
        return $this->hasMany(PlenoLog::class, 'peserta_id')->orderByDesc('id');
    }

    public static function generateNextQueueNumber(?int $kegiatanId = null): string
    {
        $last = static::query()
            ->when($kegiatanId !== null, fn ($q) => $q->where('kegiatan_id', $kegiatanId))
            ->orderByDesc('id')
            ->value('nomor_antrian');

        $nextNumber = 1;

        if (is_string($last) && preg_match('/(\d+)$/', $last, $matches)) {
            $nextNumber = ((int) $matches[1]) + 1;
        }

        return 'S-'.str_pad((string) $nextNumber, 3, '0', STR_PAD_LEFT);
    }
}
