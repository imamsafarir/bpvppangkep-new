<?php

namespace Modules\Pemberdayaan\Services;

use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Modules\Pemberdayaan\Models\KelasPelatihan;
use Modules\Pemberdayaan\Models\KelasPeserta;
use RuntimeException;
use ZipArchive;

class KelasDriveGeneratorService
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

    private const HARI_ID = [
        0 => 'Minggu',
        1 => 'Senin',
        2 => 'Selasa',
        3 => 'Rabu',
        4 => 'Kamis',
        5 => 'Jumat',
        6 => 'Sabtu',
    ];

    /**
     * Daftar 13 berkas wajib Drive Kelas yang harus dimasukkan sesuai nama agar tertandai selesai,
     * sekaligus tersedia tombol generatornya di bagian atas kartu Drive.
     *
     * @return array<int, array{
     *     nomor: int,
     *     kode: string,
     *     nama: string,
     *     kategori_drive: string,
     *     kategori_label: string,
     *     orientasi: string,
     *     deskripsi: string
     * }>
     */
    public static function requiredDocuments(): array
    {
        return [
            [
                'nomor' => 1,
                'kode' => 'sk_penyelenggara',
                'nama' => 'SK Penyelenggara',
                'kategori_drive' => 'penyelenggara',
                'kategori_label' => 'Penyelenggara & SK',
                'orientasi' => 'portrait',
                'deskripsi' => 'Surat Keputusan Penyelenggaraan Pelatihan beserta lampiran daftar peserta aktif & rekening.',
            ],
            [
                'nomor' => 2,
                'kode' => 'daftar_hadir_peserta',
                'nama' => 'Daftar Hadir Peserta',
                'kategori_drive' => 'kehadiran_jadwal',
                'kategori_label' => 'Kehadiran & Jadwal',
                'orientasi' => 'landscape',
                'deskripsi' => 'Daftar hadir harian seluruh peserta aktif selama pelaksanaan pelatihan.',
            ],
            [
                'nomor' => 3,
                'kode' => 'daftar_hadir_instruktur',
                'nama' => 'Daftar Hadir Instruktur',
                'kategori_drive' => 'kehadiran_jadwal',
                'kategori_label' => 'Kehadiran & Jadwal',
                'orientasi' => 'landscape',
                'deskripsi' => 'Daftar hadir mengajar harian instruktur beserta jam masuk, keluar, materi, dan jumlah JP.',
            ],
            [
                'nomor' => 4,
                'kode' => 'daftar_terima_konsumsi',
                'nama' => 'Daftar Terima Konsumsi',
                'kategori_drive' => 'tanda_terima',
                'kategori_label' => 'Tanda Terima',
                'orientasi' => 'landscape',
                'deskripsi' => 'Daftar tanda terima konsumsi harian (snack & makan siang) peserta dan instruktur.',
            ],
            [
                'nomor' => 5,
                'kode' => 'tanda_terima_baju_praktik',
                'nama' => 'Tanda Terima Baju Praktik',
                'kategori_drive' => 'tanda_terima',
                'kategori_label' => 'Tanda Terima',
                'orientasi' => 'portrait',
                'deskripsi' => 'Tanda terima pakaian kerja / baju praktik peserta lengkap dengan ukuran baju dari daftar ulang.',
            ],
            [
                'nomor' => 6,
                'kode' => 'tanda_terima_sertifikat',
                'nama' => 'Tanda Terima Sertifikat',
                'kategori_drive' => 'tanda_terima',
                'kategori_label' => 'Tanda Terima',
                'orientasi' => 'portrait',
                'deskripsi' => 'Tanda terima penyerahan sertifikat pelatihan kepada peserta lulus.',
            ],
            [
                'nomor' => 7,
                'kode' => 'tanda_terima_asuransi_bpjs',
                'nama' => 'Tanda Terima Asuransi BPJS',
                'kategori_drive' => 'tanda_terima',
                'kategori_label' => 'Tanda Terima',
                'orientasi' => 'portrait',
                'deskripsi' => 'Tanda terima kartu / bukti kepesertaan perlindungan asuransi BPJS Ketenagakerjaan peserta.',
            ],
            [
                'nomor' => 8,
                'kode' => 'tanda_terima_bahan',
                'nama' => 'Tanda Terima Bahan',
                'kategori_drive' => 'tanda_terima',
                'kategori_label' => 'Tanda Terima',
                'orientasi' => 'portrait',
                'deskripsi' => 'Tanda terima paket bahan pelatihan / ATK / perlengkapan praktik peserta.',
            ],
            [
                'nomor' => 9,
                'kode' => 'jadwal_pelatihan',
                'nama' => 'Jadwal Pelatihan',
                'kategori_drive' => 'kehadiran_jadwal',
                'kategori_label' => 'Kehadiran & Jadwal',
                'orientasi' => 'landscape',
                'deskripsi' => 'Jadwal pelaksanaan pelatihan per hari/sesi lengkap dengan unit kompetensi, JP, dan instruktur.',
            ],
            [
                'nomor' => 10,
                'kode' => 'jadwal_mengajar_instruktur',
                'nama' => 'Jadwal Mengajar Instruktur',
                'kategori_drive' => 'instruktur_penilaian',
                'kategori_label' => 'Instruktur & Penilaian',
                'orientasi' => 'portrait',
                'deskripsi' => 'Jadwal penugasan mengajar instruktur per hari, jam pelajaran (JP), dan materi.',
            ],
            [
                'nomor' => 11,
                'kode' => 'form_penilaian_peserta',
                'nama' => 'Form Penilaian Peserta',
                'kategori_drive' => 'instruktur_penilaian',
                'kategori_label' => 'Instruktur & Penilaian',
                'orientasi' => 'landscape',
                'deskripsi' => 'Formulir rekapitulasi nilai sikap, pengetahuan/teori, keterampilan/praktik, dan nilai akhir peserta.',
            ],
            [
                'nomor' => 12,
                'kode' => 'laporan_pemakaian_bahan',
                'nama' => 'Laporan Pemakaian Bahan',
                'kategori_drive' => 'instruktur_penilaian',
                'kategori_label' => 'Instruktur & Penilaian',
                'orientasi' => 'portrait',
                'deskripsi' => 'Laporan pertanggungjawaban volume penerimaan, pemakaian, dan sisa bahan praktik pelatihan.',
            ],
            [
                'nomor' => 13,
                'kode' => 'rekap_kehadiran_peserta',
                'nama' => 'Rekap Kehadiran Peserta',
                'kategori_drive' => 'kehadiran_jadwal',
                'kategori_label' => 'Kehadiran & Jadwal',
                'orientasi' => 'landscape',
                'deskripsi' => 'Rekapitulasi total kehadiran (Hadir, Izin, Sakit, Alpa) dan persentase kehadiran peserta aktif.',
            ],
        ];
    }

    /**
     * Ambil definisi 1 dokumen berdasarkan slot_kode.
     *
     * @return array<string, mixed>|null
     */
    public static function findSlot(string $slotKode): ?array
    {
        foreach (self::requiredDocuments() as $doc) {
            if ($doc['kode'] === $slotKode) {
                return $doc;
            }
        }

        return null;
    }

    /**
     * Normalisasi teks nama file / judul dokumen untuk pencocokan ketat kata per kata.
     */
    public static function normalizeName(string $text): string
    {
        $base = strtolower(trim($text));
        $base = preg_replace('/[^a-z0-9]+/i', ' ', $base) ?? '';

        return trim((string) preg_replace('/\s+/', ' ', $base));
    }

    /**
     * Cek apakah nama file asli sesuai dengan nama wajib slot tertentu.
     * Contoh untuk 'Tanda Terima Baju Praktik':
     * - "Tanda Terima Baju Praktik.pdf" -> true
     * - "05_Tanda_Terima_Baju_Praktik - Batch 1.docx" -> true
     * - "scan001.pdf" -> false
     */
    public static function doesFilenameMatchSlot(string $originalFilename, string $slotKode): bool
    {
        $slot = self::findSlot($slotKode);
        if (! $slot) {
            return false;
        }

        $filenameWithoutExt = pathinfo($originalFilename, PATHINFO_FILENAME);
        $normFile = self::normalizeName($filenameWithoutExt);
        $normRequired = self::normalizeName((string) $slot['nama']);

        if ($normFile === '' || $normRequired === '') {
            return false;
        }

        return preg_match('/\b'.preg_quote($normRequired, '/').'\b/', $normFile) === 1;
    }

    /**
     * Deteksi otomatis slot_kode dari nama file yang diupload ke Drive.
     * Mengembalikan null jika nama file tidak memuat salah satu dari 13 nama wajib.
     */
    public static function matchSlotByFilename(string $originalFilename): ?string
    {
        $filenameWithoutExt = pathinfo($originalFilename, PATHINFO_FILENAME);
        $normFile = self::normalizeName($filenameWithoutExt);

        if ($normFile === '') {
            return null;
        }

        $docs = self::requiredDocuments();
        // Urutkan dari frasa nama terpanjang ke terpendek agar pencocokan selalu paling spesifik
        usort($docs, fn (array $a, array $b) => strlen($b['nama']) <=> strlen($a['nama']));

        foreach ($docs as $doc) {
            $normRequired = self::normalizeName($doc['nama']);
            if ($normRequired !== '' && preg_match('/\b'.preg_quote($normRequired, '/').'\b/', $normFile) === 1) {
                return $doc['kode'];
            }
        }

        return null;
    }

    /**
     * Path master template custom (.docx) di disk public untuk slot tertentu.
     */
    public static function masterTemplateRelativePath(string $slotKode): string
    {
        return 'pemberdayaan/kelas/master-templates/'.$slotKode.'.docx';
    }

    /**
     * Daftar status ketersediaan template custom (.docx) untuk tiap slot pada kelas tertentu.
     *
     * @return array<string, array{has_custom: bool, source: string|null}>
     */
    public static function customTemplateStates(KelasPelatihan $kelas): array
    {
        $disk = Storage::disk('public');
        $states = [];

        foreach (self::requiredDocuments() as $doc) {
            $kode = $doc['kode'];
            $masterRel = self::masterTemplateRelativePath($kode);

            if ($disk->exists($masterRel)) {
                $states[$kode] = ['has_custom' => true, 'source' => 'master'];
            } elseif ($kode === 'sk_penyelenggara' && $kelas->sk_template_path && $disk->exists($kelas->sk_template_path)) {
                $states[$kode] = ['has_custom' => true, 'source' => 'kelas'];
            } elseif ($kode === 'daftar_hadir_peserta' && $kelas->daftar_hadir_template_path && $disk->exists($kelas->daftar_hadir_template_path)) {
                $states[$kode] = ['has_custom' => true, 'source' => 'kelas'];
            } else {
                $states[$kode] = ['has_custom' => false, 'source' => null];
            }
        }

        return $states;
    }

    /**
     * Nama file hasil generate yang sudah otomatis memuat nama dokumen wajib agar langsung cocok saat diupload kembali ke Drive.
     */
    public static function buildDownloadFilename(KelasPelatihan $kelas, array $slot): string
    {
        $kelasLabel = trim((string) ($kelas->program_pelatihan ?: $kelas->nama_kelas));
        $kelasSafe = trim((string) preg_replace('/[\\\\\/:*?"<>|]+/', ' ', $kelasLabel));
        $batchSafe = $kelas->batch ? ' - '.trim((string) preg_replace('/[\\\\\/:*?"<>|]+/', ' ', $kelas->batch)) : '';

        return $slot['nama'].($kelasSafe !== '' ? ' - '.Str::limit($kelasSafe, 50, '') : '').$batchSafe.'.docx';
    }

    /**
     * Generate 1 file .docx untuk slot tertentu dan kembalikan array [full_path, download_name].
     *
     * @return array{full_path: string, download_name: string, relative_path: string}
     */
    public function generateSingleDocx(
        KelasPelatihan $kelas,
        string $slotKode,
        DocxTemplateService $docxTemplateService,
        string $mode = 'auto'
    ): array {
        $slot = self::findSlot($slotKode);
        if (! $slot) {
            throw new RuntimeException("Jenis dokumen generator '{$slotKode}' tidak dikenali.");
        }

        $disk = Storage::disk('public');
        $dir = 'pemberdayaan/kelas/generated/kelas-'.$kelas->id;
        $disk->makeDirectory($dir);

        $relativePath = $dir.'/'.$slotKode.'-'.now()->format('YmdHis').'-'.Str::random(4).'.docx';
        $outputFullPath = $disk->path($relativePath);

        $customTemplatePath = null;
        if ($mode !== 'standar') {
            $masterRel = self::masterTemplateRelativePath($slotKode);
            if ($disk->exists($masterRel)) {
                $customTemplatePath = $disk->path($masterRel);
            } elseif ($slotKode === 'sk_penyelenggara' && $kelas->sk_template_path && $disk->exists($kelas->sk_template_path)) {
                $customTemplatePath = $disk->path($kelas->sk_template_path);
            } elseif ($slotKode === 'daftar_hadir_peserta' && $kelas->daftar_hadir_template_path && $disk->exists($kelas->daftar_hadir_template_path)) {
                $customTemplatePath = $disk->path($kelas->daftar_hadir_template_path);
            }
        }

        if ($customTemplatePath) {
            $docxTemplateService->generateCustomKelasDocx(
                $customTemplatePath,
                $outputFullPath,
                $kelas,
                ['${JUDUL_DOKUMEN}' => strtoupper((string) $slot['nama'])]
            );
        } else {
            $this->buildStandardDocx($outputFullPath, $kelas, $slot);
        }

        // Sinkronkan path draft legacy untuk SK & Daftar Hadir agar kartu ringkasan tetap selaras
        if ($slotKode === 'sk_penyelenggara') {
            if ($kelas->sk_draft_path && $kelas->sk_draft_path !== $relativePath && $disk->exists($kelas->sk_draft_path)) {
                $disk->delete($kelas->sk_draft_path);
            }
            $kelas->update(['sk_draft_path' => $relativePath]);
        } elseif ($slotKode === 'daftar_hadir_peserta') {
            if ($kelas->daftar_hadir_generated_path && $kelas->daftar_hadir_generated_path !== $relativePath && $disk->exists($kelas->daftar_hadir_generated_path)) {
                $disk->delete($kelas->daftar_hadir_generated_path);
            }
            $kelas->update([
                'daftar_hadir_generated_path' => $relativePath,
                'daftar_hadir_generated_at' => now(),
            ]);
        }

        return [
            'full_path' => $outputFullPath,
            'relative_path' => $relativePath,
            'download_name' => self::buildDownloadFilename($kelas, $slot),
        ];
    }

    /**
     * Generate sekaligus seluruh 13 dokumen .docx ke dalam 1 paket arsip .zip.
     *
     * @return array{full_path: string, download_name: string}
     */
    public function generateAllZip(KelasPelatihan $kelas, DocxTemplateService $docxTemplateService): array
    {
        if (! class_exists(ZipArchive::class)) {
            throw new RuntimeException('Ekstensi PHP ZipArchive tidak tersedia.');
        }

        $disk = Storage::disk('public');
        $zipDir = 'pemberdayaan/kelas/generated-zip';
        $disk->makeDirectory($zipDir);

        $slug = Str::slug($kelas->program_pelatihan ?: $kelas->nama_kelas) ?: 'kelas-'.$kelas->id;
        $zipRel = $zipDir.'/paket-13-dokumen-'.$kelas->id.'-'.now()->format('YmdHis').'.zip';
        $zipFullPath = $disk->path($zipRel);

        $zip = new ZipArchive;
        if ($zip->open($zipFullPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('Gagal membuat arsip ZIP paket dokumen kelas.');
        }

        $tempToClean = [];
        try {
            foreach (self::requiredDocuments() as $doc) {
                $generated = $this->generateSingleDocx($kelas, $doc['kode'], $docxTemplateService, 'auto');
                $numPrefix = str_pad((string) $doc['nomor'], 2, '0', STR_PAD_LEFT).'. ';
                $zip->addFile($generated['full_path'], $numPrefix.$generated['download_name']);

                if (! in_array($doc['kode'], ['sk_penyelenggara', 'daftar_hadir_peserta'], true)) {
                    $tempToClean[] = $generated['relative_path'];
                }
            }
        } finally {
            $zip->close();
            foreach ($tempToClean as $rel) {
                if ($disk->exists($rel)) {
                    $disk->delete($rel);
                }
            }
        }

        return [
            'full_path' => $zipFullPath,
            'download_name' => 'Paket-13-Dokumen-Kelas-'.Str::limit($slug, 50, '').'.zip',
        ];
    }

    /**
     * Bangun file Microsoft Word (.docx) standar siap cetak & siap edit langsung dari data Kelas & Peserta Aktif.
     *
     * @param  array<string, mixed>  $slot
     */
    private function buildStandardDocx(string $outputFullPath, KelasPelatihan $kelas, array $slot): void
    {
        if (! class_exists(ZipArchive::class)) {
            throw new RuntimeException('Ekstensi PHP ZipArchive tidak tersedia untuk membuat file .docx.');
        }

        $aktifList = $kelas->pesertaKelas()
            ->where('status', 'aktif')
            ->with('peserta:id,nama,nik,no_hp,email,gender,alamat')
            ->orderBy('id')
            ->get();

        $documentXml = $this->buildWordDocumentXml($kelas, $slot, $aktifList);

        $zip = new ZipArchive;
        if ($zip->open($outputFullPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('Gagal menulis file .docx hasil generator.');
        }

        try {
            $zip->addFromString('[Content_Types].xml', $this->contentTypesXml());
            $zip->addFromString('_rels/.rels', $this->rootRelsXml());
            $zip->addFromString('word/_rels/document.xml.rels', $this->documentRelsXml());
            $zip->addFromString('word/styles.xml', $this->stylesXml());
            $zip->addFromString('word/document.xml', $documentXml);
        } finally {
            $zip->close();
        }
    }

    /**
     * @param  array<string, mixed>  $slot
     * @param  Collection<int, KelasPeserta>  $aktifList
     */
    private function buildWordDocumentXml(KelasPelatihan $kelas, array $slot, Collection $aktifList): string
    {
        $kode = (string) $slot['kode'];
        $isLandscape = ($slot['orientasi'] ?? 'portrait') === 'landscape';

        // Ukuran halaman A4 dalam twips (1 inch = 1440 twips). Margin 0.6 inch = 864 twips.
        $pageW = $isLandscape ? 16838 : 11906;
        $pageH = $isLandscape ? 11906 : 16838;
        $margin = 864;
        $contentWidth = $pageW - ($margin * 2);

        $mulai = $kelas->tanggal_mulai ? Carbon::parse($kelas->tanggal_mulai) : null;
        $selesai = $kelas->tanggal_selesai ? Carbon::parse($kelas->tanggal_selesai) : $mulai;
        $rentangTanggal = $this->formatRentangIndonesia($mulai, $selesai);
        $tahun = $mulai ? (string) $mulai->year : (string) now()->year;
        $hariIni = $this->formatTanggalIndonesia(now());

        $totalRows = max($aktifList->count(), (int) ($kelas->kuota_utama ?: 16));

        $body = '';

        // KOP INSTANSI STANDAR
        $body .= $this->xmlParagraph('KEMENTERIAN KETENAGAKERJAAN REPUBLIK INDONESIA', ['bold' => true, 'size' => 22, 'align' => 'center', 'after' => 20]);
        $body .= $this->xmlParagraph('DIREKTORAT JENDERAL PEMBINAAN PELATIHAN VOKASI DAN PRODUKTIVITAS', ['bold' => true, 'size' => 20, 'align' => 'center', 'after' => 20]);
        $body .= $this->xmlParagraph('BALAI PELATIHAN VOKASI DAN PRODUKTIVITAS (BPVP) PANGKEP', ['bold' => true, 'size' => 24, 'align' => 'center', 'after' => 60]);
        $body .= $this->xmlHorizontalRule();

        if ($kode === 'sk_penyelenggara') {
            $body .= $this->buildSkPenyelenggaraBody($kelas, $aktifList, $totalRows, $rentangTanggal, $tahun, $hariIni, $contentWidth);
        } else {
            // JUDUL DOKUMEN
            $body .= $this->xmlParagraph(strtoupper((string) $slot['nama']).' PELATIHAN', [
                'bold' => true,
                'size' => 24,
                'align' => 'center',
                'before' => 120,
                'after' => 40,
            ]);
            $body .= $this->xmlParagraph('TAHUN ANGGARAN '.$tahun, [
                'bold' => true,
                'size' => 20,
                'align' => 'center',
                'after' => 140,
            ]);

            // METADATA KELAS
            $body .= $this->buildClassMetadataTable($kelas, $rentangTanggal, $aktifList->count(), $contentWidth);
            $body .= $this->xmlParagraph('', ['after' => 80]);

            // TABEL UTAMA SESUAI JENIS DOKUMEN
            $body .= match ($kode) {
                'daftar_hadir_peserta' => $this->buildDaftarHadirPesertaTable($aktifList, $totalRows, $contentWidth),
                'daftar_hadir_instruktur' => $this->buildDaftarHadirInstrukturTable($kelas, $mulai, $selesai, $contentWidth),
                'daftar_terima_konsumsi' => $this->buildDaftarTerimaKonsumsiTable($kelas, $aktifList, $totalRows, $contentWidth),
                'tanda_terima_baju_praktik' => $this->buildTandaTerimaBajuTable($aktifList, $totalRows, $contentWidth),
                'tanda_terima_sertifikat' => $this->buildTandaTerimaSertifikatTable($aktifList, $totalRows, $contentWidth),
                'tanda_terima_asuransi_bpjs' => $this->buildTandaTerimaBpjsTable($aktifList, $totalRows, $contentWidth),
                'tanda_terima_bahan' => $this->buildTandaTerimaBahanTable($aktifList, $totalRows, $contentWidth),
                'jadwal_pelatihan' => $this->buildJadwalPelatihanTable($kelas, $mulai, $selesai, $contentWidth),
                'jadwal_mengajar_instruktur' => $this->buildJadwalMengajarInstrukturTable($kelas, $mulai, $selesai, $contentWidth),
                'form_penilaian_peserta' => $this->buildFormPenilaianPesertaTable($aktifList, $totalRows, $contentWidth),
                'laporan_pemakaian_bahan' => $this->buildLaporanPemakaianBahanTable($contentWidth),
                'rekap_kehadiran_peserta' => $this->buildRekapKehadiranPesertaTable($aktifList, $totalRows, $contentWidth),
                default => '',
            };

            // BLOK TANDA TANGAN
            $body .= $this->xmlParagraph('', ['after' => 140]);
            $body .= $this->buildSignatureBlock($kelas, $kode, $hariIni, $contentWidth);
        }

        $orientAttr = $isLandscape ? ' w:orient="landscape"' : '';

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main">'
            .'<w:body>'
            .$body
            .'<w:sectPr>'
            .'<w:pgSz w:w="'.$pageW.'" w:h="'.$pageH.'"'.$orientAttr.'/>'
            .'<w:pgMar w:top="'.$margin.'" w:right="'.$margin.'" w:bottom="'.$margin.'" w:left="'.$margin.'" w:header="450" w:footer="450" w:gutter="0"/>'
            .'</w:sectPr>'
            .'</w:body>'
            .'</w:document>';
    }

    /**
     * Draft SK Penyelenggara + Lampiran Daftar Peserta Aktif & Rekening.
     *
     * @param  Collection<int, KelasPeserta>  $aktifList
     */
    private function buildSkPenyelenggaraBody(
        KelasPelatihan $kelas,
        Collection $aktifList,
        int $totalRows,
        string $rentangTanggal,
        string $tahun,
        string $hariIni,
        int $contentWidth
    ): string {
        $nomorSk = $kelas->sk_nomor ?: '....... / BPVP-PKP / '.$tahun;
        $program = (string) ($kelas->program_pelatihan ?: $kelas->nama_kelas);
        $kejuruan = (string) ($kelas->kejuruan ?: '-');
        $batch = (string) ($kelas->batch ?: '-');
        $instruktur = (string) ($kelas->instruktur ?: '........................................');

        $xml = '';
        $xml .= $this->xmlParagraph('KEPUTUSAN KEPALA BALAI PELATIHAN VOKASI DAN PRODUKTIVITAS PANGKEP', ['bold' => true, 'size' => 22, 'align' => 'center', 'before' => 120, 'after' => 20]);
        $xml .= $this->xmlParagraph('NOMOR: '.$nomorSk, ['bold' => true, 'size' => 20, 'align' => 'center', 'after' => 100]);
        $xml .= $this->xmlParagraph('TENTANG', ['bold' => true, 'size' => 20, 'align' => 'center', 'after' => 40]);
        $xml .= $this->xmlParagraph('PENYELENGGARAAN PELATIHAN BERBASIS KOMPETENSI PROGRAM '.strtoupper($program).' ('.strtoupper($batch).')', ['bold' => true, 'size' => 20, 'align' => 'center', 'after' => 20]);
        $xml .= $this->xmlParagraph('BIDANG PEMBERDAYAAN TAHUN ANGGARAN '.$tahun, ['bold' => true, 'size' => 20, 'align' => 'center', 'after' => 140]);

        $xml .= $this->xmlParagraph('Menimbang : bahwa dalam rangka pelaksanaan Pelatihan Berbasis Kompetensi Program '.$program.' Kejuruan '.$kejuruan.' ('.$batch.') yang dilaksanakan pada '.$rentangTanggal.', perlu menetapkan Penyelenggara, Instruktur, dan Peserta Pelatihan dengan Keputusan Kepala BPVP Pangkep.', ['size' => 20, 'after' => 80]);
        $xml .= $this->xmlParagraph('MEMUTUSKAN:', ['bold' => true, 'size' => 20, 'align' => 'center', 'before' => 60, 'after' => 80]);
        $xml .= $this->xmlParagraph('KESATU : Menetapkan penyelenggaraan pelatihan Program '.$program.' ('.$kelas->nama_kelas.' / '.$batch.') pada tanggal '.$rentangTanggal.' dengan Instruktur Pengajar: '.$instruktur.'.', ['size' => 20, 'after' => 60]);
        $xml .= $this->xmlParagraph('KEDUA : Menetapkan Daftar Peserta Pelatihan sebagaimana tercantum pada Lampiran Keputusan ini sebanyak '.$aktifList->count().' orang peserta aktif.', ['size' => 20, 'after' => 60]);
        $xml .= $this->xmlParagraph('KETIGA : Keputusan ini mulai berlaku sejak tanggal ditetapkan.', ['size' => 20, 'after' => 160]);

        // TTD Kepala Balai
        $xml .= $this->buildTwoColSignature(
            '',
            '',
            '',
            "Ditetapkan di : Pangkep\nPada tanggal : {$hariIni}\nKEPALA BPVP PANGKEP",
            '( ............................................ )',
            'NIP. ........................................',
            $contentWidth
        );

        // Page Break untuk Lampiran Peserta
        $xml .= '<w:p><w:r><w:br w:type="page"/></w:r></w:p>';
        $xml .= $this->xmlParagraph('LAMPIRAN KEPUTUSAN KEPALA BPVP PANGKEP', ['bold' => true, 'size' => 20, 'after' => 20]);
        $xml .= $this->xmlParagraph('Nomor : '.$nomorSk, ['size' => 18, 'after' => 20]);
        $xml .= $this->xmlParagraph('Program Pelatihan : '.$program.' ('.$batch.') — '.$rentangTanggal, ['size' => 18, 'after' => 120]);

        $headers = [
            ['label' => 'No', 'pct' => 6, 'align' => 'center'],
            ['label' => 'Nama Lengkap Peserta', 'pct' => 27, 'align' => 'left'],
            ['label' => 'NIK', 'pct' => 19, 'align' => 'center'],
            ['label' => 'L/P', 'pct' => 6, 'align' => 'center'],
            ['label' => 'Alamat', 'pct' => 22, 'align' => 'left'],
            ['label' => 'Bank & No. Rekening', 'pct' => 20, 'align' => 'left'],
        ];

        $rows = [];
        for ($i = 0; $i < $totalRows; $i++) {
            $kp = $aktifList->get($i);
            $p = $kp?->peserta;
            $rek = $kp?->nomor_rekening
                ? trim(($kp->nama_bank ? $kp->nama_bank.' - ' : '').$kp->nomor_rekening)
                : '';

            $rows[] = [
                (string) ($i + 1),
                (string) ($p?->nama ?? ''),
                (string) ($p?->nik ?? ''),
                (string) ($p?->gender ?? ''),
                (string) ($p?->alamat ?? ''),
                $rek,
            ];
        }

        $xml .= $this->xmlDataTable($headers, $rows, $contentWidth);
        $xml .= $this->xmlParagraph('', ['after' => 140]);
        $xml .= $this->buildTwoColSignature(
            '',
            '',
            '',
            "Pangkep, {$hariIni}\nKEPALA BPVP PANGKEP",
            '( ............................................ )',
            'NIP. ........................................',
            $contentWidth
        );

        return $xml;
    }

    /**
     * 2. Daftar Hadir Peserta (Landscape: 10 kolom pertemuan/hari).
     *
     * @param  Collection<int, KelasPeserta>  $aktifList
     */
    private function buildDaftarHadirPesertaTable(Collection $aktifList, int $totalRows, int $contentWidth): string
    {
        $headers = [
            ['label' => 'No', 'pct' => 4, 'align' => 'center'],
            ['label' => 'Nama Lengkap Peserta', 'pct' => 22, 'align' => 'left'],
            ['label' => 'NIK', 'pct' => 13, 'align' => 'center'],
            ['label' => 'L/P', 'pct' => 4, 'align' => 'center'],
        ];
        for ($d = 1; $d <= 10; $d++) {
            $headers[] = ['label' => 'H-'.$d, 'pct' => 5, 'align' => 'center'];
        }
        $headers[] = ['label' => 'Ket', 'pct' => 7, 'align' => 'center'];

        $rows = [];
        for ($i = 0; $i < $totalRows; $i++) {
            $kp = $aktifList->get($i);
            $p = $kp?->peserta;
            $row = [
                (string) ($i + 1),
                (string) ($p?->nama ?? ''),
                (string) ($p?->nik ?? ''),
                (string) ($p?->gender ?? ''),
            ];
            for ($d = 1; $d <= 10; $d++) {
                $row[] = '';
            }
            $row[] = '';
            $rows[] = $row;
        }

        return $this->xmlDataTable($headers, $rows, $contentWidth);
    }

    /**
     * 3. Daftar Hadir Instruktur (Landscape).
     */
    private function buildDaftarHadirInstrukturTable(KelasPelatihan $kelas, ?Carbon $mulai, ?Carbon $selesai, int $contentWidth): string
    {
        $headers = [
            ['label' => 'No', 'pct' => 5, 'align' => 'center'],
            ['label' => 'Hari / Tanggal', 'pct' => 17, 'align' => 'left'],
            ['label' => 'Nama Instruktur', 'pct' => 20, 'align' => 'left'],
            ['label' => 'Unit Kompetensi / Materi Pokok', 'pct' => 26, 'align' => 'left'],
            ['label' => 'Jam Masuk', 'pct' => 8, 'align' => 'center'],
            ['label' => 'Jam Keluar', 'pct' => 8, 'align' => 'center'],
            ['label' => 'Jml JP', 'pct' => 6, 'align' => 'center'],
            ['label' => 'Paraf', 'pct' => 10, 'align' => 'center'],
        ];

        $dates = $this->generateScheduleDates($mulai, $selesai, 12);
        $instruktur = (string) ($kelas->instruktur ?: '');

        $rows = [];
        foreach ($dates as $idx => $dtLabel) {
            $rows[] = [
                (string) ($idx + 1),
                $dtLabel,
                $instruktur,
                '',
                '08:00',
                '16:00',
                '8 JP',
                '',
            ];
        }

        return $this->xmlDataTable($headers, $rows, $contentWidth);
    }

    /**
     * 4. Daftar Terima Konsumsi (Landscape: Peserta Aktif + Instruktur).
     *
     * @param  Collection<int, KelasPeserta>  $aktifList
     */
    private function buildDaftarTerimaKonsumsiTable(KelasPelatihan $kelas, Collection $aktifList, int $totalRows, int $contentWidth): string
    {
        $headers = [
            ['label' => 'No', 'pct' => 4, 'align' => 'center'],
            ['label' => 'Nama Penerima', 'pct' => 23, 'align' => 'left'],
            ['label' => 'Jabatan', 'pct' => 11, 'align' => 'center'],
        ];
        for ($d = 1; $d <= 10; $d++) {
            $headers[] = ['label' => 'H-'.$d, 'pct' => 5, 'align' => 'center'];
        }
        $headers[] = ['label' => 'Ket', 'pct' => 12, 'align' => 'center'];

        $rows = [];
        for ($i = 0; $i < $totalRows; $i++) {
            $kp = $aktifList->get($i);
            $p = $kp?->peserta;
            $row = [
                (string) ($i + 1),
                (string) ($p?->nama ?? ''),
                'Peserta',
            ];
            for ($d = 1; $d <= 10; $d++) {
                $row[] = '';
            }
            $row[] = '';
            $rows[] = $row;
        }

        // Tambah baris Instruktur di bagian bawah daftar konsumsi
        $instRow = [
            (string) ($totalRows + 1),
            (string) ($kelas->instruktur ?: 'Instruktur Pengajar'),
            'Instruktur',
        ];
        for ($d = 1; $d <= 10; $d++) {
            $instRow[] = '';
        }
        $instRow[] = '';
        $rows[] = $instRow;

        return $this->xmlDataTable($headers, $rows, $contentWidth);
    }

    /**
     * 5. Tanda Terima Baju Praktik (otomatis mengisi Ukuran Baju dari Daftar Ulang).
     *
     * @param  Collection<int, KelasPeserta>  $aktifList
     */
    private function buildTandaTerimaBajuTable(Collection $aktifList, int $totalRows, int $contentWidth): string
    {
        $headers = [
            ['label' => 'No', 'pct' => 6, 'align' => 'center'],
            ['label' => 'Nama Lengkap Peserta', 'pct' => 30, 'align' => 'left'],
            ['label' => 'NIK', 'pct' => 19, 'align' => 'center'],
            ['label' => 'L/P', 'pct' => 6, 'align' => 'center'],
            ['label' => 'Ukuran', 'pct' => 9, 'align' => 'center'],
            ['label' => 'Jumlah', 'pct' => 10, 'align' => 'center'],
            ['label' => 'Tanda Tangan', 'pct' => 20, 'align' => 'left'],
        ];

        $rows = [];
        for ($i = 0; $i < $totalRows; $i++) {
            $kp = $aktifList->get($i);
            $p = $kp?->peserta;
            $num = $i + 1;
            $ttd = ($num % 2 === 1) ? "{$num}. ............" : "            {$num}. ............";

            $rows[] = [
                (string) $num,
                (string) ($p?->nama ?? ''),
                (string) ($p?->nik ?? ''),
                (string) ($p?->gender ?? ''),
                (string) ($kp?->ukuran_baju ?: ''),
                '1 Stel',
                $ttd,
            ];
        }

        return $this->xmlDataTable($headers, $rows, $contentWidth);
    }

    /**
     * 6. Tanda Terima Sertifikat (otomatis mengisi Nomor Sertifikat jika sudah diinput).
     *
     * @param  Collection<int, KelasPeserta>  $aktifList
     */
    private function buildTandaTerimaSertifikatTable(Collection $aktifList, int $totalRows, int $contentWidth): string
    {
        $headers = [
            ['label' => 'No', 'pct' => 6, 'align' => 'center'],
            ['label' => 'Nama Lengkap Peserta', 'pct' => 29, 'align' => 'left'],
            ['label' => 'NIK', 'pct' => 18, 'align' => 'center'],
            ['label' => 'Nomor Sertifikat', 'pct' => 18, 'align' => 'center'],
            ['label' => 'Tgl Terima', 'pct' => 10, 'align' => 'center'],
            ['label' => 'Tanda Tangan', 'pct' => 19, 'align' => 'left'],
        ];

        $rows = [];
        for ($i = 0; $i < $totalRows; $i++) {
            $kp = $aktifList->get($i);
            $p = $kp?->peserta;
            $num = $i + 1;
            $ttd = ($num % 2 === 1) ? "{$num}. ............" : "            {$num}. ............";

            $rows[] = [
                (string) $num,
                (string) ($p?->nama ?? ''),
                (string) ($p?->nik ?? ''),
                (string) ($kp?->sertifikat_penyelenggara_nomor ?: ''),
                $kp?->sertifikat_penyelenggara_diambil_at ? Carbon::parse($kp->sertifikat_penyelenggara_diambil_at)->format('d/m/Y') : '',
                $ttd,
            ];
        }

        return $this->xmlDataTable($headers, $rows, $contentWidth);
    }

    /**
     * 7. Tanda Terima Asuransi BPJS.
     *
     * @param  Collection<int, KelasPeserta>  $aktifList
     */
    private function buildTandaTerimaBpjsTable(Collection $aktifList, int $totalRows, int $contentWidth): string
    {
        $headers = [
            ['label' => 'No', 'pct' => 6, 'align' => 'center'],
            ['label' => 'Nama Lengkap Peserta', 'pct' => 29, 'align' => 'left'],
            ['label' => 'NIK', 'pct' => 19, 'align' => 'center'],
            ['label' => 'No. HP', 'pct' => 14, 'align' => 'center'],
            ['label' => 'No. Kepesertaan BPJS', 'pct' => 13, 'align' => 'center'],
            ['label' => 'Tanda Tangan', 'pct' => 19, 'align' => 'left'],
        ];

        $rows = [];
        for ($i = 0; $i < $totalRows; $i++) {
            $kp = $aktifList->get($i);
            $p = $kp?->peserta;
            $num = $i + 1;
            $ttd = ($num % 2 === 1) ? "{$num}. ............" : "            {$num}. ............";

            $rows[] = [
                (string) $num,
                (string) ($p?->nama ?? ''),
                (string) ($p?->nik ?? ''),
                (string) ($p?->no_hp ?? ''),
                '',
                $ttd,
            ];
        }

        return $this->xmlDataTable($headers, $rows, $contentWidth);
    }

    /**
     * 8. Tanda Terima Bahan.
     *
     * @param  Collection<int, KelasPeserta>  $aktifList
     */
    private function buildTandaTerimaBahanTable(Collection $aktifList, int $totalRows, int $contentWidth): string
    {
        $headers = [
            ['label' => 'No', 'pct' => 6, 'align' => 'center'],
            ['label' => 'Nama Lengkap Peserta', 'pct' => 29, 'align' => 'left'],
            ['label' => 'NIK', 'pct' => 18, 'align' => 'center'],
            ['label' => 'Uraian Paket Bahan / ATK', 'pct' => 19, 'align' => 'left'],
            ['label' => 'Volume', 'pct' => 9, 'align' => 'center'],
            ['label' => 'Tanda Tangan', 'pct' => 19, 'align' => 'left'],
        ];

        $rows = [];
        for ($i = 0; $i < $totalRows; $i++) {
            $kp = $aktifList->get($i);
            $p = $kp?->peserta;
            $num = $i + 1;
            $ttd = ($num % 2 === 1) ? "{$num}. ............" : "            {$num}. ............";

            $rows[] = [
                (string) $num,
                (string) ($p?->nama ?? ''),
                (string) ($p?->nik ?? ''),
                'Paket ATK & Bahan Pelatihan',
                '1 Paket',
                $ttd,
            ];
        }

        return $this->xmlDataTable($headers, $rows, $contentWidth);
    }

    /**
     * 9. Jadwal Pelatihan (Landscape).
     */
    private function buildJadwalPelatihanTable(KelasPelatihan $kelas, ?Carbon $mulai, ?Carbon $selesai, int $contentWidth): string
    {
        $headers = [
            ['label' => 'No', 'pct' => 5, 'align' => 'center'],
            ['label' => 'Hari / Tanggal', 'pct' => 18, 'align' => 'left'],
            ['label' => 'Waktu (WITA)', 'pct' => 12, 'align' => 'center'],
            ['label' => 'Unit Kompetensi / Materi Pelatihan', 'pct' => 28, 'align' => 'left'],
            ['label' => 'JP Teori', 'pct' => 7, 'align' => 'center'],
            ['label' => 'JP Praktik', 'pct' => 8, 'align' => 'center'],
            ['label' => 'Instruktur', 'pct' => 14, 'align' => 'left'],
            ['label' => 'Ruang', 'pct' => 8, 'align' => 'center'],
        ];

        $dates = $this->generateScheduleDates($mulai, $selesai, 10);
        $instruktur = (string) ($kelas->instruktur ?: '');

        $rows = [];
        foreach ($dates as $idx => $dtLabel) {
            $rows[] = [
                (string) ($idx + 1),
                $dtLabel,
                '08:00 - 16:00',
                '',
                '2',
                '6',
                $instruktur,
                'Workshop',
            ];
        }

        return $this->xmlDataTable($headers, $rows, $contentWidth);
    }

    /**
     * 10. Jadwal Mengajar Instruktur (Portrait).
     */
    private function buildJadwalMengajarInstrukturTable(KelasPelatihan $kelas, ?Carbon $mulai, ?Carbon $selesai, int $contentWidth): string
    {
        $headers = [
            ['label' => 'No', 'pct' => 6, 'align' => 'center'],
            ['label' => 'Hari / Tanggal', 'pct' => 22, 'align' => 'left'],
            ['label' => 'Jam / Pukul', 'pct' => 15, 'align' => 'center'],
            ['label' => 'Materi / Elemen Kompetensi', 'pct' => 31, 'align' => 'left'],
            ['label' => 'Jml JP', 'pct' => 10, 'align' => 'center'],
            ['label' => 'Instruktur', 'pct' => 16, 'align' => 'left'],
        ];

        $dates = $this->generateScheduleDates($mulai, $selesai, 10);
        $instruktur = (string) ($kelas->instruktur ?: '');

        $rows = [];
        foreach ($dates as $idx => $dtLabel) {
            $rows[] = [
                (string) ($idx + 1),
                $dtLabel,
                '08:00 - 16:00',
                '',
                '8 JP',
                $instruktur,
            ];
        }

        return $this->xmlDataTable($headers, $rows, $contentWidth);
    }

    /**
     * 11. Form Penilaian Peserta (Landscape).
     *
     * @param  Collection<int, KelasPeserta>  $aktifList
     */
    private function buildFormPenilaianPesertaTable(Collection $aktifList, int $totalRows, int $contentWidth): string
    {
        $headers = [
            ['label' => 'No', 'pct' => 5, 'align' => 'center'],
            ['label' => 'Nama Lengkap Peserta', 'pct' => 25, 'align' => 'left'],
            ['label' => 'NIK', 'pct' => 16, 'align' => 'center'],
            ['label' => 'Sikap / Disiplin (20%)', 'pct' => 11, 'align' => 'center'],
            ['label' => 'Pengetahuan / Teori (30%)', 'pct' => 11, 'align' => 'center'],
            ['label' => 'Keterampilan / Praktik (50%)', 'pct' => 12, 'align' => 'center'],
            ['label' => 'Nilai Akhir', 'pct' => 9, 'align' => 'center'],
            ['label' => 'Predikat / Ket', 'pct' => 11, 'align' => 'center'],
        ];

        $rows = [];
        for ($i = 0; $i < $totalRows; $i++) {
            $kp = $aktifList->get($i);
            $p = $kp?->peserta;

            $rows[] = [
                (string) ($i + 1),
                (string) ($p?->nama ?? ''),
                (string) ($p?->nik ?? ''),
                '',
                '',
                '',
                '',
                '',
            ];
        }

        return $this->xmlDataTable($headers, $rows, $contentWidth);
    }

    /**
     * 12. Laporan Pemakaian Bahan (Portrait).
     */
    private function buildLaporanPemakaianBahanTable(int $contentWidth): string
    {
        $headers = [
            ['label' => 'No', 'pct' => 6, 'align' => 'center'],
            ['label' => 'Nama Bahan / Spesifikasi', 'pct' => 34, 'align' => 'left'],
            ['label' => 'Satuan', 'pct' => 11, 'align' => 'center'],
            ['label' => 'Vol. Diterima', 'pct' => 13, 'align' => 'center'],
            ['label' => 'Vol. Terpakai', 'pct' => 13, 'align' => 'center'],
            ['label' => 'Sisa Bahan', 'pct' => 11, 'align' => 'center'],
            ['label' => 'Ket', 'pct' => 12, 'align' => 'left'],
        ];

        $rows = [];
        for ($i = 1; $i <= 15; $i++) {
            $rows[] = [(string) $i, '', '', '', '', '', ''];
        }

        return $this->xmlDataTable($headers, $rows, $contentWidth);
    }

    /**
     * 13. Rekap Kehadiran Peserta (Landscape).
     *
     * @param  Collection<int, KelasPeserta>  $aktifList
     */
    private function buildRekapKehadiranPesertaTable(Collection $aktifList, int $totalRows, int $contentWidth): string
    {
        $headers = [
            ['label' => 'No', 'pct' => 5, 'align' => 'center'],
            ['label' => 'Nama Lengkap Peserta', 'pct' => 26, 'align' => 'left'],
            ['label' => 'NIK', 'pct' => 16, 'align' => 'center'],
            ['label' => 'L/P', 'pct' => 5, 'align' => 'center'],
            ['label' => 'Total Hari/JP', 'pct' => 9, 'align' => 'center'],
            ['label' => 'Hadir (H)', 'pct' => 7, 'align' => 'center'],
            ['label' => 'Izin (I)', 'pct' => 7, 'align' => 'center'],
            ['label' => 'Sakit (S)', 'pct' => 7, 'align' => 'center'],
            ['label' => 'Alpa (A)', 'pct' => 7, 'align' => 'center'],
            ['label' => '% Hadir', 'pct' => 11, 'align' => 'center'],
        ];

        $rows = [];
        for ($i = 0; $i < $totalRows; $i++) {
            $kp = $aktifList->get($i);
            $p = $kp?->peserta;

            $rows[] = [
                (string) ($i + 1),
                (string) ($p?->nama ?? ''),
                (string) ($p?->nik ?? ''),
                (string) ($p?->gender ?? ''),
                '',
                '',
                '',
                '',
                '',
                '',
            ];
        }

        return $this->xmlDataTable($headers, $rows, $contentWidth);
    }

    /**
     * Bangun daftar tanggal hari kerja antara tanggal_mulai s/d tanggal_selesai (atau fallback Baris 1..N).
     *
     * @return array<int, string>
     */
    private function generateScheduleDates(?Carbon $mulai, ?Carbon $selesai, int $fallbackRows = 10): array
    {
        if (! $mulai) {
            $out = [];
            for ($i = 1; $i <= $fallbackRows; $i++) {
                $out[] = 'Hari ke-'.$i.' (.... / .... / ........)';
            }

            return $out;
        }

        $end = ($selesai && $selesai->greaterThanOrEqualTo($mulai)) ? $selesai->copy() : $mulai->copy()->addDays($fallbackRows - 1);
        $cursor = $mulai->copy();
        $dates = [];

        while ($cursor->lessThanOrEqualTo($end) && count($dates) < 30) {
            if (! $cursor->isSunday()) {
                $hari = self::HARI_ID[$cursor->dayOfWeek] ?? '';
                $dates[] = $hari.', '.$this->formatTanggalIndonesia($cursor);
            }
            $cursor->addDay();
        }

        return $dates !== [] ? $dates : [$this->formatTanggalIndonesia($mulai)];
    }

    /**
     * Tabel metadata kelas tanpa border di atas tabel utama.
     */
    private function buildClassMetadataTable(KelasPelatihan $kelas, string $rentangTanggal, int $jumlahAktif, int $contentWidth): string
    {
        $leftW = (int) round($contentWidth * 0.54);
        $rightW = $contentWidth - $leftW;

        $metaPairs = [
            ['Program Pelatihan', (string) ($kelas->program_pelatihan ?: '-'), 'Batch / Kelas', trim(($kelas->batch ?: '-').' / '.$kelas->nama_kelas)],
            ['Kejuruan', (string) ($kelas->kejuruan ?: '-'), 'Tanggal Pelaksanaan', $rentangTanggal],
            ['Instruktur Pengajar', (string) ($kelas->instruktur ?: '-'), 'Jumlah Peserta Aktif', $jumlahAktif.' Orang'],
        ];

        $trXml = '';
        foreach ($metaPairs as [$lKey, $lVal, $rKey, $rVal]) {
            $trXml .= '<w:tr>'
                .$this->xmlPlainCell($lKey.' : '.$lVal, $leftW)
                .$this->xmlPlainCell($rKey.' : '.$rVal, $rightW)
                .'</w:tr>';
        }

        return '<w:tbl>'
            .'<w:tblPr><w:tblW w:w="'.$contentWidth.'" w:type="dxa"/></w:tblPr>'
            .'<w:tblGrid><w:gridCol w:w="'.$leftW.'"/><w:gridCol w:w="'.$rightW.'"/></w:tblGrid>'
            .$trXml
            .'</w:tbl>';
    }

    /**
     * Blok tanda tangan 2 kolom sesuai jenis dokumen.
     */
    private function buildSignatureBlock(KelasPelatihan $kelas, string $slotKode, string $hariIni, int $contentWidth): string
    {
        $instrukturName = $kelas->instruktur ? '( '.$kelas->instruktur.' )' : '( ............................................ )';
        $isInstrukturDoc = in_array($slotKode, [
            'daftar_hadir_peserta',
            'daftar_hadir_instruktur',
            'jadwal_mengajar_instruktur',
            'form_penilaian_peserta',
            'laporan_pemakaian_bahan',
            'rekap_kehadiran_peserta',
        ], true);

        if ($isInstrukturDoc) {
            return $this->buildTwoColSignature(
                "Mengetahui,\nKoordinator Bidang Pemberdayaan",
                '( ............................................ )',
                'NIP. ........................................',
                "Pangkep, {$hariIni}\nInstruktur Pelatihan",
                $instrukturName,
                'NIP/NIK. ....................................',
                $contentWidth
            );
        }

        return $this->buildTwoColSignature(
            "Mengetahui,\nSubkoordinator / Ketua Tim Pemberdayaan",
            '( ............................................ )',
            'NIP. ........................................',
            "Pangkep, {$hariIni}\nPetugas Penyelenggara Pelatihan",
            '( ............................................ )',
            'NIP. ........................................',
            $contentWidth
        );
    }

    private function buildTwoColSignature(
        string $leftTitle,
        string $leftName,
        string $leftNip,
        string $rightTitle,
        string $rightName,
        string $rightNip,
        int $contentWidth
    ): string {
        $colW = (int) floor($contentWidth / 2);

        $leftCellContent = $this->xmlParagraph($leftTitle, ['size' => 19, 'align' => 'center', 'after' => 560])
            .$this->xmlParagraph($leftName, ['bold' => true, 'size' => 19, 'align' => 'center', 'after' => 20])
            .$this->xmlParagraph($leftNip, ['size' => 18, 'align' => 'center', 'after' => 0]);

        $rightCellContent = $this->xmlParagraph($rightTitle, ['size' => 19, 'align' => 'center', 'after' => 560])
            .$this->xmlParagraph($rightName, ['bold' => true, 'size' => 19, 'align' => 'center', 'after' => 20])
            .$this->xmlParagraph($rightNip, ['size' => 18, 'align' => 'center', 'after' => 0]);

        return '<w:tbl>'
            .'<w:tblPr><w:tblW w:w="'.$contentWidth.'" w:type="dxa"/></w:tblPr>'
            .'<w:tblGrid><w:gridCol w:w="'.$colW.'"/><w:gridCol w:w="'.$colW.'"/></w:tblGrid>'
            .'<w:tr>'
            .'<w:tc><w:tcPr><w:tcW w:w="'.$colW.'" w:type="dxa"/></w:tcPr>'.$leftCellContent.'</w:tc>'
            .'<w:tc><w:tcPr><w:tcW w:w="'.$colW.'" w:type="dxa"/></w:tcPr>'.$rightCellContent.'</w:tc>'
            .'</w:tr>'
            .'</w:tbl>';
    }

    /**
     * Render tabel Word lengkap dengan garis border, header abu-abu berulang di tiap halaman, dan lebar kolom proporsional.
     *
     * @param  array<int, array{label: string, pct: int, align: string}>  $headers
     * @param  array<int, array<int, string>>  $rows
     */
    private function xmlDataTable(array $headers, array $rows, int $contentWidth): string
    {
        $totalPct = array_sum(array_column($headers, 'pct')) ?: 100;
        $colWidths = [];
        $allocated = 0;

        foreach ($headers as $idx => $h) {
            if ($idx === count($headers) - 1) {
                $colWidths[] = max(300, $contentWidth - $allocated);
            } else {
                $w = (int) round(($h['pct'] / $totalPct) * $contentWidth);
                $colWidths[] = $w;
                $allocated += $w;
            }
        }

        $gridXml = '<w:tblGrid>';
        foreach ($colWidths as $w) {
            $gridXml .= '<w:gridCol w:w="'.$w.'"/>';
        }
        $gridXml .= '</w:tblGrid>';

        // Header Row
        $headerCells = '';
        foreach ($headers as $idx => $h) {
            $w = $colWidths[$idx];
            $p = $this->xmlParagraph($h['label'], [
                'bold' => true,
                'size' => 17,
                'align' => 'center',
                'before' => 30,
                'after' => 30,
            ]);
            $headerCells .= '<w:tc>'
                .'<w:tcPr>'
                .'<w:tcW w:w="'.$w.'" w:type="dxa"/>'
                .'<w:shd w:val="clear" w:color="auto" w:fill="E4E4E7"/>'
                .'<w:vAlign w:val="center"/>'
                .'</w:tcPr>'
                .$p
                .'</w:tc>';
        }
        $trXml = '<w:tr><w:trPr><w:tblHeader/><w:trHeight w:val="360"/></w:trPr>'.$headerCells.'</w:tr>';

        // Data Rows
        foreach ($rows as $row) {
            $cellsXml = '';
            foreach ($headers as $idx => $h) {
                $w = $colWidths[$idx];
                $val = (string) ($row[$idx] ?? '');
                $p = $this->xmlParagraph($val, [
                    'size' => 17,
                    'align' => $h['align'] ?? 'left',
                    'before' => 25,
                    'after' => 25,
                ]);
                $cellsXml .= '<w:tc>'
                    .'<w:tcPr><w:tcW w:w="'.$w.'" w:type="dxa"/><w:vAlign w:val="center"/></w:tcPr>'
                    .$p
                    .'</w:tc>';
            }
            $trXml .= '<w:tr><w:trPr><w:trHeight w:val="340"/></w:trPr>'.$cellsXml.'</w:tr>';
        }

        return '<w:tbl>'
            .'<w:tblPr>'
            .'<w:tblW w:w="'.$contentWidth.'" w:type="dxa"/>'
            .'<w:tblBorders>'
            .'<w:top w:val="single" w:sz="6" w:space="0" w:color="3F3F46"/>'
            .'<w:left w:val="single" w:sz="6" w:space="0" w:color="3F3F46"/>'
            .'<w:bottom w:val="single" w:sz="6" w:space="0" w:color="3F3F46"/>'
            .'<w:right w:val="single" w:sz="6" w:space="0" w:color="3F3F46"/>'
            .'<w:insideH w:val="single" w:sz="4" w:space="0" w:color="71717A"/>'
            .'<w:insideV w:val="single" w:sz="4" w:space="0" w:color="71717A"/>'
            .'</w:tblBorders>'
            .'<w:tblCellMar>'
            .'<w:top w:w="40" w:type="dxa"/>'
            .'<w:left w:w="75" w:type="dxa"/>'
            .'<w:bottom w:w="40" w:type="dxa"/>'
            .'<w:right w:w="75" w:type="dxa"/>'
            .'</w:tblCellMar>'
            .'</w:tblPr>'
            .$gridXml
            .$trXml
            .'</w:tbl>';
    }

    private function xmlPlainCell(string $text, int $width): string
    {
        return '<w:tc>'
            .'<w:tcPr><w:tcW w:w="'.$width.'" w:type="dxa"/></w:tcPr>'
            .$this->xmlParagraph($text, ['size' => 18, 'before' => 15, 'after' => 15])
            .'</w:tc>';
    }

    /**
     * @param  array{bold?: bool, size?: int, align?: string, before?: int, after?: int}  $opts
     */
    private function xmlParagraph(string $text, array $opts = []): string
    {
        $align = $opts['align'] ?? 'left';
        $before = $opts['before'] ?? 0;
        $after = $opts['after'] ?? 40;
        $bold = ! empty($opts['bold']);
        $size = $opts['size'] ?? 20; // half-points (20 = 10pt)

        $rPr = '<w:rPr>'
            .'<w:rFonts w:ascii="Arial" w:hAnsi="Arial" w:cs="Arial"/>'
            .($bold ? '<w:b/>' : '')
            .'<w:sz w:val="'.$size.'"/><w:szCs w:val="'.$size.'"/>'
            .'</w:rPr>';

        $lines = explode("\n", $text);
        $runs = '';
        foreach ($lines as $idx => $line) {
            $escaped = $this->xmlEscape($line);
            $br = $idx > 0 ? '<w:br/>' : '';
            $runs .= '<w:r>'.$rPr.$br.'<w:t xml:space="preserve">'.$escaped.'</w:t></w:r>';
        }

        return '<w:p>'
            .'<w:pPr>'
            .'<w:spacing w:before="'.$before.'" w:after="'.$after.'" w:line="260" w:lineRule="auto"/>'
            .'<w:jc w:val="'.$align.'"/>'
            .'</w:pPr>'
            .$runs
            .'</w:p>';
    }

    private function xmlHorizontalRule(): string
    {
        return '<w:p>'
            .'<w:pPr>'
            .'<w:pBdr><w:bottom w:val="double" w:sz="12" w:space="1" w:color="18181B"/></w:pBdr>'
            .'<w:spacing w:before="0" w:after="80"/>'
            .'</w:pPr>'
            .'</w:p>';
    }

    private function xmlEscape(string $value): string
    {
        $clean = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $value) ?? $value;

        return htmlspecialchars($clean, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }

    private function formatTanggalIndonesia(?Carbon $date): string
    {
        if (! $date) {
            return '-';
        }

        $bulan = self::BULAN_ID[$date->month] ?? $date->format('F');

        return $date->day.' '.$bulan.' '.$date->year;
    }

    private function formatRentangIndonesia(?Carbon $mulai, ?Carbon $selesai): string
    {
        if (! $mulai) {
            return 'Belum dijadwalkan';
        }
        $m = $this->formatTanggalIndonesia($mulai);
        if (! $selesai || $mulai->isSameDay($selesai)) {
            return $m;
        }

        return $m.' s.d. '.$this->formatTanggalIndonesia($selesai);
    }

    private function contentTypesXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            .'<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            .'<Default Extension="xml" ContentType="application/xml"/>'
            .'<Override PartName="/word/document.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml"/>'
            .'<Override PartName="/word/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.styles+xml"/>'
            .'</Types>';
    }

    private function rootRelsXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="word/document.xml"/>'
            .'</Relationships>';
    }

    private function documentRelsXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
            .'</Relationships>';
    }

    private function stylesXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<w:styles xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main">'
            .'<w:docDefaults>'
            .'<w:rPrDefault><w:rPr><w:rFonts w:ascii="Arial" w:hAnsi="Arial" w:cs="Arial"/><w:sz w:val="20"/><w:szCs w:val="20"/></w:rPr></w:rPrDefault>'
            .'<w:pPrDefault><w:pPr><w:spacing w:after="40" w:line="260" w:lineRule="auto"/></w:pPr></w:pPrDefault>'
            .'</w:docDefaults>'
            .'</w:styles>';
    }
}
