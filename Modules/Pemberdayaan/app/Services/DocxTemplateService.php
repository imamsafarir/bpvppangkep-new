<?php

namespace Modules\Pemberdayaan\Services;

use Carbon\Carbon;
use DOMDocument;
use DOMElement;
use DOMXPath;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Modules\Pemberdayaan\Models\KegiatanSeleksi;
use Modules\Pemberdayaan\Models\KelasPelatihan;
use Modules\Pemberdayaan\Models\PesertaSeleksi;
use Modules\Pemberdayaan\Models\PlenoKelas;
use Modules\Pemberdayaan\Models\PlenoPenempatan;
use Modules\Pemberdayaan\Models\TimSeleksi;
use RuntimeException;
use ZipArchive;

class DocxTemplateService
{
    private const BULAN_ID = [
        1 => 'Januari',
        2 => 'Februari',
        3 => 'Maret',
        4 => 'April',
        5 => 'Mei',
        6 => 'Juni',
        7 => 'Juli',
        8 => 'Agustus',
        9 => 'September',
        10 => 'Oktober',
        11 => 'November',
        12 => 'Desember',
    ];

    /**
     * Daftar placeholder yang didukung di template SK (.docx).
     *
     * @return array<string, string>
     */
    public static function availablePlaceholders(): array
    {
        return [
            '${NAMA_KEGIATAN}' => 'Nama kegiatan seleksi',
            '${NOMOR_SK}' => 'Nomor SK kegiatan',
            '${TANGGAL_MULAI}' => 'Tanggal mulai seleksi (format Indonesia)',
            '${TANGGAL_SELESAI}' => 'Tanggal selesai seleksi (format Indonesia)',
            '${RENTANG_TANGGAL}' => 'Rentang tanggal seleksi (Mulai s.d. Selesai)',
            '${TAHUN}' => 'Tahun pelaksanaan seleksi',
            '${TANGGAL_HARI_INI}' => 'Tanggal saat draft SK digenerate',
            '${DAFTAR_TIM_SELEKSI}' => 'Daftar nama petugas Tim Seleksi',
            '${JUMLAH_PESERTA}' => 'Jumlah peserta terdaftar pada kegiatan',
        ];
    }

    /**
     * Daftar placeholder yang didukung di template Laporan Hasil Pleno (.docx).
     *
     * @return array<string, string>
     */
    public static function availablePlenoPlaceholders(): array
    {
        return [
            '${NAMA_KEGIATAN}' => 'Nama kegiatan seleksi',
            '${NOMOR_SK}' => 'Nomor SK kegiatan seleksi',
            '${NOMOR_SURAT_PLENO}' => 'Nomor surat / berita acara hasil pleno',
            '${TANGGAL_MULAI}' => 'Tanggal mulai seleksi (format Indonesia)',
            '${TANGGAL_SELESAI}' => 'Tanggal selesai seleksi (format Indonesia)',
            '${RENTANG_TANGGAL}' => 'Rentang tanggal seleksi',
            '${TAHUN}' => 'Tahun pelaksanaan seleksi',
            '${TANGGAL_HARI_INI}' => 'Tanggal saat draft laporan digenerate',
            '${TOTAL_PESERTA_PLENO}' => 'Total peserta selesai seleksi yang masuk pleno',
            '${TOTAL_KELAS}' => 'Total kelas rencana pada rapat pleno',
            '${TOTAL_UTAMA}' => 'Total peserta ditetapkan Utama (Lulus)',
            '${TOTAL_CADANGAN}' => 'Total peserta ditetapkan Cadangan',
            '${TOTAL_TIDAK_LULUS}' => 'Total peserta ditetapkan Tidak Lulus',
            '${RINGKASAN_KELAS}' => 'Ringkasan daftar kelas beserta kuota Utama & Cadangan',
            '${DAFTAR_PESERTA_UTAMA}' => 'Daftar nama peserta Lulus (Utama) per kelas',
            '${DAFTAR_PESERTA_CADANGAN}' => 'Daftar nama peserta Cadangan per kelas',
        ];
    }

    /**
     * Daftar placeholder untuk Template SK Penyelenggara Kelas (.docx).
     *
     * @return array<string, string>
     */
    public static function availableKelasSkPlaceholders(): array
    {
        return [
            '${NOMOR_SK_PENYELENGGARA}' => 'Nomor SK Penyelenggara Kelas',
            '${PROGRAM_PELATIHAN}' => 'Nama program pelatihan',
            '${NAMA_KELAS}' => 'Nama kelas pelatihan',
            '${KEJURUAN}' => 'Kejuruan pelatihan',
            '${BATCH}' => 'Batch pelatihan (mis. Batch 1)',
            '${TANGGAL_MULAI}' => 'Tanggal mulai pelaksanaan kelas',
            '${TANGGAL_SELESAI}' => 'Tanggal selesai pelaksanaan kelas',
            '${RENTANG_TANGGAL}' => 'Rentang tanggal pelaksanaan (Mulai s.d. Selesai)',
            '${TAHUN}' => 'Tahun pelaksanaan kelas',
            '${INSTRUKTUR}' => 'Nama instruktur kelas',
            '${TANGGAL_HARI_INI}' => 'Tanggal saat draft SK digenerate',
            '${JUMLAH_PESERTA_AKTIF}' => 'Jumlah peserta aktif (lulus utama)',
            '${JUMLAH_CADANGAN}' => 'Jumlah peserta cadangan',
            '${DAFTAR_PESERTA}' => 'Daftar bernomor peserta aktif + NIK',
            '${DAFTAR_PESERTA_REKENING}' => 'Daftar bernomor peserta aktif + NIK + Bank & Nomor Rekening',
            '${PESERTA_1} s/d ${PESERTA_20}' => 'Nama peserta aktif baris ke-1 s/d ke-20 (lampiran tabel SK)',
            '${NIK_1} s/d ${NIK_20}' => 'NIK peserta aktif baris ke-1 s/d ke-20',
            '${JK_1} s/d ${JK_20}' => 'Jenis kelamin (L/P) peserta baris ke-1 s/d ke-20',
            '${ALAMAT_1} s/d ${ALAMAT_20}' => 'Alamat peserta baris ke-1 s/d ke-20',
        ];
    }

    /**
     * Daftar placeholder untuk Template Daftar Hadir Kelas (.docx).
     *
     * @return array<string, string>
     */
    public static function availableKelasDaftarHadirPlaceholders(): array
    {
        return [
            '${PROGRAM_PELATIHAN}' => 'Nama program pelatihan',
            '${NAMA_KELAS}' => 'Nama kelas pelatihan',
            '${KEJURUAN}' => 'Kejuruan pelatihan',
            '${BATCH}' => 'Batch pelatihan',
            '${TANGGAL_MULAI}' => 'Tanggal mulai kelas',
            '${TANGGAL_SELESAI}' => 'Tanggal selesai kelas',
            '${RENTANG_TANGGAL}' => 'Rentang tanggal kelas',
            '${TAHUN}' => 'Tahun pelaksanaan',
            '${INSTRUKTUR}' => 'Nama instruktur pengajar',
            '${TANGGAL_HARI_INI}' => 'Tanggal cetak daftar hadir',
            '${JUMLAH_PESERTA_AKTIF}' => 'Total peserta aktif pada daftar hadir',
            '${PESERTA_1} s/d ${PESERTA_20}' => 'Nama peserta aktif baris ke-1 s/d ke-20 pada tabel Daftar Hadir',
            '${NIK_1} s/d ${NIK_20}' => 'NIK peserta baris ke-1 s/d ke-20',
            '${HP_1} s/d ${HP_20}' => 'Nomor HP peserta baris ke-1 s/d ke-20',
            '${JK_1} s/d ${JK_20}' => 'Jenis kelamin (L/P) peserta baris ke-1 s/d ke-20',
            '${ALAMAT_1} s/d ${ALAMAT_20}' => 'Alamat peserta baris ke-1 s/d ke-20',
            '${BANK_1} s/d ${BANK_20}' => 'Nama bank rekening peserta baris ke-1 s/d ke-20',
            '${NOREK_1} s/d ${NOREK_20}' => 'Nomor rekening peserta baris ke-1 s/d ke-20',
            '${ATAS_NAMA_REK_1} s/d ${ATAS_NAMA_REK_20}' => 'Nama pemilik rekening peserta baris ke-1 s/d ke-20',
            '${UKURAN_BAJU_1} s/d ${UKURAN_BAJU_20}' => 'Ukuran baju praktik peserta baris ke-1 s/d ke-20',
            '${TTL_1} s/d ${TTL_20}' => 'Tempat, tanggal lahir peserta baris ke-1 s/d ke-20',
            '${NO_SERTIFIKAT_1} s/d ${NO_SERTIFIKAT_20}' => 'Nomor sertifikat penyelenggara peserta baris ke-1 s/d ke-20',
            '${NO_SERTIFIKAT_LSP_1} s/d ${NO_SERTIFIKAT_LSP_20}' => 'Nomor sertifikat LSP peserta baris ke-1 s/d ke-20',
            '${KETUA_KELAS}' => 'Nama ketua kelas yang ditunjuk',
            '${JUDUL_DOKUMEN}' => 'Judul dokumen yang sedang digenerate',
            '${DAFTAR_PESERTA}' => 'Daftar bernomor peserta aktif + NIK (format paragraf)',
        ];
    }

    /**
     * Backward-compatible alias.
     *
     * @return array<string, string>
     */
    public static function availableKelasPlaceholders(): array
    {
        return self::availableKelasDaftarHadirPlaceholders();
    }

    /**
     * Generate file Draft SK (.docx) dari template SK kegiatan yang tersimpan di disk public.
     * Mengembalikan relative path di disk public (pemberdayaan/sk/drafts/...).
     */
    public function generateDraft(KegiatanSeleksi $kegiatan): ?string
    {
        if (! $kegiatan->sk_template_path || ! Storage::disk('public')->exists($kegiatan->sk_template_path)) {
            return null;
        }

        $disk = Storage::disk('public');
        $slug = Str::slug($kegiatan->nama_kegiatan) ?: 'kegiatan-'.$kegiatan->id;
        $draftRelativePath = 'pemberdayaan/sk/drafts/draft-sk-'.$kegiatan->id.'-'.Str::limit($slug, 60, '').'-'.now()->format('YmdHis').'.docx';

        $disk->makeDirectory('pemberdayaan/sk/drafts');

        $this->processDocxFile(
            $disk->path($kegiatan->sk_template_path),
            $disk->path($draftRelativePath),
            $this->buildReplacements($kegiatan)
        );

        // Hapus draft lama jika ada
        if ($kegiatan->sk_draft_path && $kegiatan->sk_draft_path !== $draftRelativePath && $disk->exists($kegiatan->sk_draft_path)) {
            $disk->delete($kegiatan->sk_draft_path);
        }

        $kegiatan->update([
            'sk_draft_path' => $draftRelativePath,
        ]);

        return $draftRelativePath;
    }

    /**
     * Generate file Draft Laporan Hasil Pleno (.docx) dari template yang tersimpan di disk public.
     * Mengembalikan relative path di disk public (pemberdayaan/pleno/drafts/...).
     */
    public function generatePlenoDraft(KegiatanSeleksi $kegiatan): ?string
    {
        if (! $kegiatan->pleno_template_path || ! Storage::disk('public')->exists($kegiatan->pleno_template_path)) {
            return null;
        }

        $disk = Storage::disk('public');
        $slug = Str::slug($kegiatan->nama_kegiatan) ?: 'kegiatan-'.$kegiatan->id;
        $draftRelativePath = 'pemberdayaan/pleno/drafts/draft-laporan-pleno-'.$kegiatan->id.'-'.Str::limit($slug, 55, '').'-'.now()->format('YmdHis').'.docx';

        $disk->makeDirectory('pemberdayaan/pleno/drafts');

        $this->processDocxFile(
            $disk->path($kegiatan->pleno_template_path),
            $disk->path($draftRelativePath),
            $this->buildPlenoReplacements($kegiatan)
        );

        if ($kegiatan->pleno_draft_path && $kegiatan->pleno_draft_path !== $draftRelativePath && $disk->exists($kegiatan->pleno_draft_path)) {
            $disk->delete($kegiatan->pleno_draft_path);
        }

        $kegiatan->update([
            'pleno_draft_path' => $draftRelativePath,
        ]);

        return $draftRelativePath;
    }

    /**
     * Generate Draft SK Penyelenggara (.docx) untuk Kelas Pelatihan.
     */
    public function generateKelasSkDraft(KelasPelatihan $kelas): ?string
    {
        if (! $kelas->sk_template_path || ! Storage::disk('public')->exists($kelas->sk_template_path)) {
            return null;
        }

        $disk = Storage::disk('public');
        $slug = Str::slug($kelas->program_pelatihan ?: $kelas->nama_kelas) ?: 'kelas-'.$kelas->id;
        $draftRelativePath = 'pemberdayaan/kelas/sk-drafts/draft-sk-penyelenggara-'.$kelas->id.'-'.Str::limit($slug, 50, '').'-'.now()->format('YmdHis').'.docx';

        $disk->makeDirectory('pemberdayaan/kelas/sk-drafts');

        $this->processDocxFile(
            $disk->path($kelas->sk_template_path),
            $disk->path($draftRelativePath),
            $this->buildKelasReplacements($kelas)
        );

        if ($kelas->sk_draft_path && $kelas->sk_draft_path !== $draftRelativePath && $disk->exists($kelas->sk_draft_path)) {
            $disk->delete($kelas->sk_draft_path);
        }

        $kelas->update([
            'sk_draft_path' => $draftRelativePath,
        ]);

        return $draftRelativePath;
    }

    /**
     * Generate file Daftar Hadir (.docx) dari template yang diupload pada Kelas Pelatihan.
     */
    public function generateKelasDaftarHadir(KelasPelatihan $kelas): ?string
    {
        if (! $kelas->daftar_hadir_template_path || ! Storage::disk('public')->exists($kelas->daftar_hadir_template_path)) {
            return null;
        }

        $disk = Storage::disk('public');
        $slug = Str::slug($kelas->program_pelatihan ?: $kelas->nama_kelas) ?: 'kelas-'.$kelas->id;
        $outputRelativePath = 'pemberdayaan/kelas/daftar-hadir/daftar-hadir-'.$kelas->id.'-'.Str::limit($slug, 50, '').'-'.now()->format('YmdHis').'.docx';

        $disk->makeDirectory('pemberdayaan/kelas/daftar-hadir');

        $this->processDocxFile(
            $disk->path($kelas->daftar_hadir_template_path),
            $disk->path($outputRelativePath),
            $this->buildKelasReplacements($kelas)
        );

        if ($kelas->daftar_hadir_generated_path && $kelas->daftar_hadir_generated_path !== $outputRelativePath && $disk->exists($kelas->daftar_hadir_generated_path)) {
            $disk->delete($kelas->daftar_hadir_generated_path);
        }

        $kelas->update([
            'daftar_hadir_generated_path' => $outputRelativePath,
            'daftar_hadir_generated_at' => now(),
        ]);

        return $outputRelativePath;
    }

    /**
     * Generate file .docx kelas dari path template custom apa pun ke path output tujuan.
     *
     * @param  array<string, string>  $extraReplacements
     */
    public function generateCustomKelasDocx(
        string $templateFullPath,
        string $outputFullPath,
        KelasPelatihan $kelas,
        array $extraReplacements = []
    ): void {
        $replacements = array_merge($this->buildKelasReplacements($kelas), $extraReplacements);
        $this->processDocxFile($templateFullPath, $outputFullPath, $replacements);
    }

    /**
     * Bangun peta placeholder => nilai dari data KelasPelatihan & peserta aktifnya.
     *
     * @return array<string, string>
     */
    public function buildKelasReplacements(KelasPelatihan $kelas): array
    {
        $mulai = $kelas->tanggal_mulai ? Carbon::parse($kelas->tanggal_mulai) : null;
        $selesai = $kelas->tanggal_selesai ? Carbon::parse($kelas->tanggal_selesai) : $mulai;

        $mulaiStr = $this->formatTanggalIndonesia($mulai);
        $selesaiStr = $this->formatTanggalIndonesia($selesai);
        $rentang = ($mulai && $selesai && ! $mulai->isSameDay($selesai))
            ? $mulaiStr.' s.d. '.$selesaiStr
            : $mulaiStr;

        $aktifList = $kelas->pesertaKelas()
            ->where('status', 'aktif')
            ->with('peserta:id,nama,nik,no_hp,email,gender,alamat')
            ->orderBy('id')
            ->get();

        $cadanganCount = $kelas->pesertaKelas()->where('status', 'cadangan')->count();
        $kelas->loadMissing('ketuaKelas:id,nama');

        $daftarLines = [];
        $daftarRekLines = [];
        foreach ($aktifList as $idx => $kp) {
            $p = $kp->peserta;
            $nikText = $p?->nik ? ' (NIK: '.$p->nik.')' : '';
            $daftarLines[] = ($idx + 1).'. '.($p?->nama ?? '-').$nikText;

            $rekInfo = $kp->nomor_rekening
                ? ' — '.($kp->nama_bank ?: 'Bank').': '.$kp->nomor_rekening.' a.n. '.($kp->nama_pemilik_rekening ?: ($p?->nama ?? '-'))
                : '';
            $daftarRekLines[] = ($idx + 1).'. '.($p?->nama ?? '-').$nikText.$rekInfo;
        }

        $map = [
            '${NAMA_KELAS}' => (string) $kelas->nama_kelas,
            '${PROGRAM_PELATIHAN}' => (string) $kelas->program_pelatihan,
            '${KEJURUAN}' => $kelas->kejuruan ? (string) $kelas->kejuruan : '-',
            '${BATCH}' => $kelas->batch ? (string) $kelas->batch : '-',
            '${TANGGAL_MULAI}' => $mulaiStr,
            '${TANGGAL_SELESAI}' => $selesaiStr,
            '${RENTANG_TANGGAL}' => $rentang,
            '${TAHUN}' => $mulai ? (string) $mulai->year : (string) now()->year,
            '${INSTRUKTUR}' => $kelas->instruktur ? (string) $kelas->instruktur : '-',
            '${KETUA_KELAS}' => $kelas->ketuaKelas?->nama ? (string) $kelas->ketuaKelas->nama : '-',
            '${NOMOR_SK_PENYELENGGARA}' => $kelas->sk_nomor ? (string) $kelas->sk_nomor : '-',
            '${TANGGAL_HARI_INI}' => $this->formatTanggalIndonesia(now()),
            '${JUMLAH_PESERTA_AKTIF}' => (string) $aktifList->count(),
            '${JUMLAH_CADANGAN}' => (string) $cadanganCount,
            '${DAFTAR_PESERTA}' => $daftarLines !== [] ? implode("\n", $daftarLines) : '-',
            '${DAFTAR_PESERTA_REKENING}' => $daftarRekLines !== [] ? implode("\n", $daftarRekLines) : '-',
        ];

        // Placeholder per baris tabel Daftar Hadir / Lampiran SK / Tanda Terima (1..20)
        for ($i = 1; $i <= 20; $i++) {
            $kp = $aktifList->get($i - 1);
            $p = $kp?->peserta;
            $tglLahir = $kp?->tanggal_lahir ? $this->formatTanggalIndonesia(Carbon::parse($kp->tanggal_lahir)) : '';
            $ttl = trim(($kp?->tempat_lahir ? $kp->tempat_lahir.', ' : '').$tglLahir, ', ');

            $map['${PESERTA_'.$i.'}'] = $p?->nama ? (string) $p->nama : '';
            $map['${NIK_'.$i.'}'] = $p?->nik ? (string) $p->nik : '';
            $map['${HP_'.$i.'}'] = $p?->no_hp ? (string) $p->no_hp : '';
            $map['${JK_'.$i.'}'] = $p?->gender ? (string) $p->gender : '';
            $map['${ALAMAT_'.$i.'}'] = $p?->alamat ? (string) $p->alamat : '';
            $map['${BANK_'.$i.'}'] = $kp?->nama_bank ? (string) $kp->nama_bank : '';
            $map['${NOREK_'.$i.'}'] = $kp?->nomor_rekening ? (string) $kp->nomor_rekening : '';
            $map['${ATAS_NAMA_REK_'.$i.'}'] = $kp?->nama_pemilik_rekening ? (string) $kp->nama_pemilik_rekening : '';
            $map['${UKURAN_BAJU_'.$i.'}'] = $kp?->ukuran_baju ? (string) $kp->ukuran_baju : '';
            $map['${TTL_'.$i.'}'] = $ttl;
            $map['${NO_SERTIFIKAT_'.$i.'}'] = $kp?->sertifikat_penyelenggara_nomor ? (string) $kp->sertifikat_penyelenggara_nomor : '';
            $map['${NO_SERTIFIKAT_LSP_'.$i.'}'] = $kp?->sertifikat_lsp_nomor ? (string) $kp->sertifikat_lsp_nomor : '';
        }

        return $map;
    }

    /**
     * Salin file .docx template ke path tujuan lalu ganti seluruh placeholder pada XML dokumen, header, dan footer.
     *
     * @param  array<string, string>  $replacements
     */
    private function processDocxFile(string $templateFullPath, string $draftFullPath, array $replacements): void
    {
        if (! class_exists(ZipArchive::class)) {
            throw new RuntimeException('Ekstensi PHP ZipArchive tidak tersedia untuk memproses file .docx.');
        }

        if (! copy($templateFullPath, $draftFullPath)) {
            throw new RuntimeException('Gagal menyalin template .docx untuk membuat draft.');
        }

        $zip = new ZipArchive;
        if ($zip->open($draftFullPath) !== true) {
            @unlink($draftFullPath);
            throw new RuntimeException('File template .docx tidak valid atau rusak.');
        }

        try {
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $entryName = $zip->getNameIndex($i);
                if (! is_string($entryName)) {
                    continue;
                }

                if (
                    $entryName === 'word/document.xml'
                    || preg_match('#^word/(header|footer)\d*\.xml$#', $entryName) === 1
                ) {
                    $xmlContent = $zip->getFromIndex($i);
                    if (is_string($xmlContent) && str_contains($xmlContent, '$')) {
                        $updatedXml = $this->replacePlaceholdersInXml($xmlContent, $replacements);
                        $zip->addFromString($entryName, $updatedXml);
                    }
                }
            }
        } finally {
            $zip->close();
        }
    }

    /**
     * Bangun peta placeholder => nilai dari data Rapat Pleno KegiatanSeleksi.
     *
     * @return array<string, string>
     */
    private function buildPlenoReplacements(KegiatanSeleksi $kegiatan): array
    {
        $base = $this->buildReplacements($kegiatan);

        $totalPesertaPleno = PesertaSeleksi::query()
            ->where('kegiatan_id', $kegiatan->id)
            ->where(function ($q) {
                $q->where('status', 'selesai')
                    ->orWhereHas('sesiUjian', fn ($s) => $s->where('status', 'selesai'));
            })
            ->count();

        $kelasList = PlenoKelas::query()
            ->where('kegiatan_id', $kegiatan->id)
            ->with([
                'penempatan' => fn ($q) => $q
                    ->with('peserta:id,nomor_antrian,nama,nik,total_skor')
                    ->orderBy('id'),
            ])
            ->orderBy('id')
            ->get();

        $totalUtama = PlenoPenempatan::where('kegiatan_id', $kegiatan->id)->where('kategori', 'utama')->count();
        $totalCadangan = PlenoPenempatan::where('kegiatan_id', $kegiatan->id)->where('kategori', 'cadangan')->count();
        $totalTidakLulus = PlenoPenempatan::where('kegiatan_id', $kegiatan->id)->where('kategori', 'tidak_lulus')->count();

        $ringkasanLines = [];
        $utamaLines = [];
        $cadanganLines = [];

        foreach ($kelasList as $idx => $kelas) {
            $utama = $kelas->penempatan->where('kategori', 'utama')->values();
            $cadangan = $kelas->penempatan->where('kategori', 'cadangan')->values();

            $kejuruanLabel = $kelas->kejuruan ? ' ('.$kelas->kejuruan.')' : '';
            $ringkasanLines[] = ($idx + 1).'. '.$kelas->nama_kelas.$kejuruanLabel
                .' — Utama: '.$utama->count().'/'.$kelas->kuota_utama
                .', Cadangan: '.$cadangan->count();

            $utamaHeader = ($idx + 1).'. '.$kelas->nama_kelas.$kejuruanLabel.':';
            if ($utama->isEmpty()) {
                $utamaLines[] = $utamaHeader.' (Belum ada peserta utama)';
            } else {
                $utamaLines[] = $utamaHeader;
                foreach ($utama as $uIdx => $pen) {
                    $p = $pen->peserta;
                    $nikText = $p?->nik ? ' (NIK: '.$p->nik.')' : '';
                    $utamaLines[] = '   '.($uIdx + 1).'. '.($p?->nama ?? '-').$nikText;
                }
            }

            if ($cadangan->isNotEmpty()) {
                $cadanganLines[] = ($idx + 1).'. '.$kelas->nama_kelas.$kejuruanLabel.':';
                foreach ($cadangan as $cIdx => $pen) {
                    $p = $pen->peserta;
                    $nikText = $p?->nik ? ' (NIK: '.$p->nik.')' : '';
                    $cadanganLines[] = '   '.($cIdx + 1).'. '.($p?->nama ?? '-').$nikText;
                }
            }
        }

        return [
            ...$base,
            '${NOMOR_SURAT_PLENO}' => $kegiatan->pleno_nomor_surat ? (string) $kegiatan->pleno_nomor_surat : '-',
            '${TOTAL_PESERTA_PLENO}' => (string) $totalPesertaPleno,
            '${TOTAL_KELAS}' => (string) $kelasList->count(),
            '${TOTAL_UTAMA}' => (string) $totalUtama,
            '${TOTAL_CADANGAN}' => (string) $totalCadangan,
            '${TOTAL_TIDAK_LULUS}' => (string) $totalTidakLulus,
            '${RINGKASAN_KELAS}' => $ringkasanLines !== [] ? implode("\n", $ringkasanLines) : '-',
            '${DAFTAR_PESERTA_UTAMA}' => $utamaLines !== [] ? implode("\n", $utamaLines) : '-',
            '${DAFTAR_PESERTA_CADANGAN}' => $cadanganLines !== [] ? implode("\n", $cadanganLines) : '-',
        ];
    }

    /**
     * Bangun peta placeholder => nilai dari data KegiatanSeleksi.
     *
     * @return array<string, string>
     */
    private function buildReplacements(KegiatanSeleksi $kegiatan): array
    {
        $mulai = $kegiatan->tanggal_seleksi ? Carbon::parse($kegiatan->tanggal_seleksi) : null;
        $selesai = $kegiatan->tanggal_selesai ? Carbon::parse($kegiatan->tanggal_selesai) : $mulai;

        $tanggalMulaiStr = $this->formatTanggalIndonesia($mulai);
        $tanggalSelesaiStr = $this->formatTanggalIndonesia($selesai);

        $rentangTanggal = $tanggalMulaiStr;
        if ($mulai && $selesai && ! $mulai->isSameDay($selesai)) {
            $rentangTanggal = $tanggalMulaiStr.' s.d. '.$tanggalSelesaiStr;
        }

        $timNames = TimSeleksi::query()
            ->with('user:id,name')
            ->orderBy('id')
            ->get()
            ->map(fn (TimSeleksi $t) => $t->user?->name)
            ->filter()
            ->values();

        $daftarTim = $timNames->isEmpty()
            ? '-'
            : $timNames->map(fn (string $name, int $idx) => ($idx + 1).'. '.$name)->implode(', ');

        $jumlahPeserta = (string) $kegiatan->peserta()->count();

        return [
            '${NAMA_KEGIATAN}' => (string) $kegiatan->nama_kegiatan,
            '${NOMOR_SK}' => $kegiatan->nomor_sk ? (string) $kegiatan->nomor_sk : '-',
            '${TANGGAL_MULAI}' => $tanggalMulaiStr,
            '${TANGGAL_SELESAI}' => $tanggalSelesaiStr,
            '${RENTANG_TANGGAL}' => $rentangTanggal,
            '${TAHUN}' => $mulai ? (string) $mulai->year : (string) now()->year,
            '${TANGGAL_HARI_INI}' => $this->formatTanggalIndonesia(now()),
            '${DAFTAR_TIM_SELEKSI}' => $daftarTim,
            '${JUMLAH_PESERTA}' => $jumlahPeserta,
        ];
    }

    private function formatTanggalIndonesia(?Carbon $date): string
    {
        if (! $date) {
            return '-';
        }

        $bulan = self::BULAN_ID[$date->month] ?? $date->format('F');

        return $date->day.' '.$bulan.' '.$date->year;
    }

    /**
     * Ganti placeholder ${...} di XML Word secara aman meskipun Microsoft Word
     * memecah teks placeholder ke beberapa node <w:t>.
     *
     * @param  array<string, string>  $replacements
     */
    private function replacePlaceholdersInXml(string $xmlContent, array $replacements): string
    {
        $dom = new DOMDocument('1.0', 'UTF-8');
        $dom->preserveWhiteSpace = true;
        $dom->formatOutput = false;

        $previousUseErrors = libxml_use_internal_errors(true);
        $loaded = $dom->loadXML($xmlContent);
        libxml_clear_errors();
        libxml_use_internal_errors($previousUseErrors);

        if (! $loaded) {
            // Fallback sederhana jika XML tidak dapat diparse DOM
            $escaped = array_map(
                fn (string $v) => htmlspecialchars($v, ENT_XML1 | ENT_QUOTES, 'UTF-8'),
                $replacements
            );

            return strtr($xmlContent, $escaped);
        }

        $xpath = new DOMXPath($dom);
        $xpath->registerNamespace('w', 'http://schemas.openxmlformats.org/wordprocessingml/2006/main');

        $paragraphs = $xpath->query('//w:p');
        if ($paragraphs === false) {
            return $xmlContent;
        }

        foreach ($paragraphs as $paragraph) {
            $textNodes = $xpath->query('.//w:t', $paragraph);
            if ($textNodes === false || $textNodes->length === 0) {
                continue;
            }

            /** @var array<int, array{node: DOMElement, start: int, end: int, text: string}> $segments */
            $segments = [];
            $fullText = '';

            foreach ($textNodes as $node) {
                if (! $node instanceof DOMElement) {
                    continue;
                }
                $text = $node->nodeValue ?? '';
                $len = mb_strlen($text, 'UTF-8');
                $start = mb_strlen($fullText, 'UTF-8');
                $fullText .= $text;
                $segments[] = [
                    'node' => $node,
                    'start' => $start,
                    'end' => $start + $len,
                    'text' => $text,
                ];
            }

            if (! str_contains($fullText, '${')) {
                continue;
            }

            // Cari semua kemunculan placeholder yang terdaftar
            $matches = [];
            foreach ($replacements as $placeholder => $value) {
                $offset = 0;
                $placeholderLen = mb_strlen($placeholder, 'UTF-8');
                while (($pos = mb_strpos($fullText, $placeholder, $offset, 'UTF-8')) !== false) {
                    $matches[] = [
                        'start' => $pos,
                        'end' => $pos + $placeholderLen,
                        'value' => $value,
                    ];
                    $offset = $pos + $placeholderLen;
                }
            }

            if ($matches === []) {
                continue;
            }

            // Proses dari belakang ke depan agar indeks karakter tidak bergeser
            usort($matches, fn (array $a, array $b) => $b['start'] <=> $a['start']);

            foreach ($matches as $match) {
                $mStart = $match['start'];
                $mEnd = $match['end'];
                $replacementValue = $match['value'];

                $firstIdx = null;
                $lastIdx = null;

                foreach ($segments as $idx => $seg) {
                    if ($seg['end'] > $mStart && $seg['start'] < $mEnd) {
                        if ($firstIdx === null) {
                            $firstIdx = $idx;
                        }
                        $lastIdx = $idx;
                    }
                }

                if ($firstIdx === null || $lastIdx === null) {
                    continue;
                }

                if ($firstIdx === $lastIdx) {
                    $seg = $segments[$firstIdx];
                    $relStart = $mStart - $seg['start'];
                    $relEnd = $mEnd - $seg['start'];
                    $newText = mb_substr($seg['text'], 0, $relStart, 'UTF-8')
                        .$replacementValue
                        .mb_substr($seg['text'], $relEnd, null, 'UTF-8');
                    $segments[$firstIdx]['text'] = $newText;
                    $segments[$firstIdx]['node']->nodeValue = $newText;
                    $segments[$firstIdx]['node']->setAttribute('xml:space', 'preserve');
                } else {
                    $firstSeg = $segments[$firstIdx];
                    $lastSeg = $segments[$lastIdx];

                    $prefix = mb_substr($firstSeg['text'], 0, $mStart - $firstSeg['start'], 'UTF-8');
                    $suffix = mb_substr($lastSeg['text'], $mEnd - $lastSeg['start'], null, 'UTF-8');

                    $newFirstText = $prefix.$replacementValue;
                    $segments[$firstIdx]['text'] = $newFirstText;
                    $segments[$firstIdx]['node']->nodeValue = $newFirstText;
                    $segments[$firstIdx]['node']->setAttribute('xml:space', 'preserve');

                    for ($k = $firstIdx + 1; $k < $lastIdx; $k++) {
                        $segments[$k]['text'] = '';
                        $segments[$k]['node']->nodeValue = '';
                    }

                    $segments[$lastIdx]['text'] = $suffix;
                    $segments[$lastIdx]['node']->nodeValue = $suffix;
                    if ($suffix !== '') {
                        $segments[$lastIdx]['node']->setAttribute('xml:space', 'preserve');
                    }
                }
            }
            foreach ($segments as $seg) {
                if (str_contains($seg['text'], "\n")) {
                    $this->applyLineBreaksToTextNode($dom, $seg['node'], $seg['text']);
                }
            }
        }

        return $dom->saveXML() ?: $xmlContent;
    }

    /**
     * Pecah karakter newline (\n) di dalam node <w:t> menjadi elemen <w:br/> Word yang valid.
     */
    private function applyLineBreaksToTextNode(DOMDocument $dom, DOMElement $textNode, string $text): void
    {
        $parent = $textNode->parentNode;
        if (! $parent) {
            return;
        }

        $wNs = 'http://schemas.openxmlformats.org/wordprocessingml/2006/main';
        $lines = explode("\n", $text);

        $textNode->nodeValue = $lines[0];
        $textNode->setAttribute('xml:space', 'preserve');

        $referenceNode = $textNode->nextSibling;

        for ($i = 1; $i < count($lines); $i++) {
            $br = $dom->createElementNS($wNs, 'w:br');
            $nextT = $dom->createElementNS($wNs, 'w:t');
            $nextT->setAttribute('xml:space', 'preserve');
            $nextT->nodeValue = $lines[$i];

            if ($referenceNode) {
                $parent->insertBefore($br, $referenceNode);
                $parent->insertBefore($nextT, $referenceNode);
            } else {
                $parent->appendChild($br);
                $parent->appendChild($nextT);
            }
        }
    }
}
