<?php

namespace Modules\Pemberdayaan\Services;

use Illuminate\Support\Collection;
use Modules\Pemberdayaan\Models\KelasPelatihan;
use Modules\Pemberdayaan\Models\KelasPeserta;
use Modules\Pemberdayaan\Models\PesertaSeleksi;
use RuntimeException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;
use ZipArchive;

class SiapKerjaExportService
{
    /**
     * Kolom-kolom kode/angka panjang yang wajib diberi tanda petik (') / quotePrefix Text
     * agar NIK, No HP (08...), Nomor Rekening, Kode Transaksi, VIN, Course Code tidak rusak di Excel.
     *
     * @var list<string>
     */
    private const TEXT_PROTECTED_COLUMNS = [
        'Kode Transaksi Pelatihan',
        'NIK',
        'No HP',
        'Nomor Rekening Bank',
        'VIN_Code',
        'Course Code',
        'Kode Skema Sertifikasi Kompetensi Pasca Pelatihan',
        'Instruktur NIK',
        'No. Sertifikat Sisnaker',
    ];

    /**
     * Kolom tambahan pada Sheet 2 (Nominatif Lengkap Kelas & Daftar Ulang & Kebekerjaan).
     *
     * @var list<string>
     */
    private const EXTRA_KELAS_HEADERS = [
        'Nama Pemilik Rekening',
        'Tempat Lahir',
        'Tanggal Lahir',
        'Pendidikan Terakhir',
        'Ukuran Baju',
        'Status Peserta Kelas',
        'Status Verifikasi Daftar Ulang',
        'Status Kebekerjaan Terkini',
        'Tempat Bekerja / Usaha',
        'Jabatan / Posisi',
        'Bidang Usaha',
        'Tanggal Mulai Bekerja',
        'Pendapatan Bulanan',
        'Terakhir Update Kebekerjaan',
    ];

    /**
     * Export Full Nominatif Kelas Pelatihan (.xlsx 2-sheet atau .csv dengan proteksi tanda petik ').
     *
     * @param  Collection<int, KelasPeserta>  $kelasPesertaList
     */
    public function exportKelasNominatif(
        KelasPelatihan $kelas,
        Collection $kelasPesertaList,
        string $format = 'xlsx',
        string $filenameBase = 'nominatif-kelas'
    ): BinaryFileResponse|StreamedResponse {
        $siapHeaders = SiapKerjaImportService::SIAPKERJA_HEADERS;
        $fullHeaders = [...$siapHeaders, ...self::EXTRA_KELAS_HEADERS];

        $siapRows = [];
        $fullRows = [];

        foreach ($kelasPesertaList as $kp) {
            $p = $kp->peserta;
            if (! $p) {
                continue;
            }

            $siapRow = $this->buildSiapKerjaRowFromKelasPeserta($kelas, $kp, $p, $siapHeaders);
            $siapRows[] = $siapRow;

            $extraMap = [
                'Nama Pemilik Rekening' => (string) ($kp->nama_pemilik_rekening ?: ($kp->nomor_rekening ? $p->nama : '')),
                'Tempat Lahir' => (string) ($kp->tempat_lahir ?? ''),
                'Tanggal Lahir' => $kp->tanggal_lahir ? $kp->tanggal_lahir->format('Y-m-d') : '',
                'Pendidikan Terakhir' => (string) ($kp->pendidikan_terakhir ?? ''),
                'Ukuran Baju' => (string) ($kp->ukuran_baju ?? ''),
                'Status Peserta Kelas' => strtoupper((string) $kp->status),
                'Status Verifikasi Daftar Ulang' => (string) ($kp->status_daftar_ulang ?? 'belum'),
                'Status Kebekerjaan Terkini' => (string) ($kp->status_kebekerjaan ?? 'belum_bekerja'),
                'Tempat Bekerja / Usaha' => (string) ($kp->tempat_bekerja ?? ''),
                'Jabatan / Posisi' => (string) ($kp->jabatan_kerja ?? ''),
                'Bidang Usaha' => (string) ($kp->bidang_usaha ?? ''),
                'Tanggal Mulai Bekerja' => $kp->tanggal_mulai_kerja ? $kp->tanggal_mulai_kerja->format('Y-m-d') : '',
                'Pendapatan Bulanan' => (string) ($kp->pendapatan_bulanan ?? ''),
                'Terakhir Update Kebekerjaan' => $kp->kebekerjaan_updated_at ? $kp->kebekerjaan_updated_at->format('Y-m-d H:i') : '',
            ];

            $fullRow = $siapRow;
            foreach (self::EXTRA_KELAS_HEADERS as $col) {
                $fullRow[$col] = $extraMap[$col] ?? '';
            }
            $fullRows[] = $fullRow;
        }

        if (strtolower($format) === 'csv') {
            return $this->streamProtectedCsv($siapHeaders, $siapRows, $filenameBase.'.csv');
        }

        $tempPath = $this->generateXlsxWorkbook([
            [
                'name' => 'Transaksi SIAPKerja',
                'headers' => $siapHeaders,
                'rows' => $siapRows,
            ],
            [
                'name' => 'Nominatif Lengkap Kelas',
                'headers' => $fullHeaders,
                'rows' => $fullRows,
            ],
        ]);

        return response()->download($tempPath, $filenameBase.'.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend(true);
    }

    /**
     * Export Peserta Seleksi dalam format 40 kolom SIAPKerja (.xlsx atau .csv dengan tanda ').
     *
     * @param  Collection<int, PesertaSeleksi>  $pesertaList
     */
    public function exportSeleksiSiapKerja(
        Collection $pesertaList,
        string $format = 'xlsx',
        string $filenameBase = 'transaksi-siapkerja'
    ): BinaryFileResponse|StreamedResponse {
        $headers = SiapKerjaImportService::SIAPKERJA_HEADERS;
        $rows = [];

        foreach ($pesertaList as $p) {
            $rows[] = $this->buildSiapKerjaRowFromPeserta($p, $headers);
        }

        if (strtolower($format) === 'csv') {
            return $this->streamProtectedCsv($headers, $rows, $filenameBase.'.csv');
        }

        $tempPath = $this->generateXlsxWorkbook([
            [
                'name' => 'Transaksi SIAPKerja',
                'headers' => $headers,
                'rows' => $rows,
            ],
        ]);

        return response()->download($tempPath, $filenameBase.'.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend(true);
    }

    /**
     * Susun 40 kolom asli transaksi SIAPKerja dari PesertaSeleksi + update terbaru Daftar Ulang Kelas.
     *
     * @param  list<string>  $headers
     * @return array<string, string>
     */
    private function buildSiapKerjaRowFromKelasPeserta(
        KelasPelatihan $kelas,
        KelasPeserta $kp,
        PesertaSeleksi $p,
        array $headers
    ): array {
        $base = $this->buildSiapKerjaRowFromPeserta($p, $headers);

        // Timpa dengan data terbaru hasil verifikasi Daftar Ulang & penetapan Kelas bila terisi
        if (! empty($kp->nomor_rekening)) {
            $base['Nomor Rekening Bank'] = (string) $kp->nomor_rekening;
        }
        if (! empty($kp->nama_bank)) {
            $base['Nama/Jenis Bank'] = (string) $kp->nama_bank;
        }
        if (! empty($kelas->program_pelatihan) && $base['Name Program Pelatihan'] === '') {
            $base['Name Program Pelatihan'] = (string) $kelas->program_pelatihan;
        }
        if (! empty($kelas->kejuruan) && $base['Name Kejuruan'] === '') {
            $base['Name Kejuruan'] = (string) $kelas->kejuruan;
        }
        if ($kelas->tanggal_mulai) {
            $base['Tanggal Mulai Pelatihan'] = $kelas->tanggal_mulai->format('Y-m-d');
        }
        if ($kelas->tanggal_selesai) {
            $base['Tanggal Selesai Pelatihan'] = $kelas->tanggal_selesai->format('Y-m-d');
        }
        if (in_array($kp->status_kebekerjaan, ['bekerja', 'wirausaha', 'magang'], true) && ($base['Status Kebekerjaan 1'] === '' || $base['Status Kebekerjaan 1'] === '0')) {
            $labelKerja = match ($kp->status_kebekerjaan) {
                'bekerja' => 'Bekerja'.($kp->tempat_bekerja ? ' - '.$kp->tempat_bekerja : ''),
                'wirausaha' => 'Wirausaha'.($kp->tempat_bekerja ? ' - '.$kp->tempat_bekerja : ''),
                'magang' => 'Magang'.($kp->tempat_bekerja ? ' - '.$kp->tempat_bekerja : ''),
                default => '',
            };
            if ($labelKerja !== '') {
                $base['Status Kebekerjaan 1'] = $labelKerja;
            }
        }

        return $base;
    }

    /**
     * @param  list<string>  $headers
     * @return array<string, string>
     */
    private function buildSiapKerjaRowFromPeserta(PesertaSeleksi $p, array $headers): array
    {
        $raw = is_array($p->siapkerja_raw) ? $p->siapkerja_raw : [];

        // Prioritaskan data biodata terkini di model (mis. jika diperbaiki saat daftar ulang), fallback ke siapkerja_raw
        $liveOverrides = [
            'Kode Transaksi Pelatihan' => $p->kode_transaksi ?: ($raw['Kode Transaksi Pelatihan'] ?? ''),
            'NIK' => $p->nik ?: ($raw['NIK'] ?? ''),
            'Name' => $p->nama ?: ($raw['Name'] ?? ''),
            'No HP' => $p->no_hp ?: ($raw['No HP'] ?? ''),
            'Email' => $p->email ?: ($raw['Email'] ?? ''),
            'Gender' => $p->gender ?: ($raw['Gender'] ?? ''),
            'Alamat' => $p->alamat ?: ($raw['Alamat'] ?? ''),
            'VIN_Code' => $p->vin_code ?: ($raw['VIN_Code'] ?? ''),
            'Name Program Pelatihan' => $p->program_pelatihan ?: ($raw['Name Program Pelatihan'] ?? ''),
            'Course Code' => $p->course_code ?: ($raw['Course Code'] ?? ''),
            'Name Kejuruan' => $p->kejuruan ?: ($raw['Name Kejuruan'] ?? ''),
            'Metode Pelatihan' => $p->metode_pelatihan ?: ($raw['Metode Pelatihan'] ?? ''),
            'Tanggal Mulai Pelatihan' => $p->tanggal_mulai ? $p->tanggal_mulai->format('Y-m-d') : ($raw['Tanggal Mulai Pelatihan'] ?? ''),
            'Tanggal Selesai Pelatihan' => $p->tanggal_selesai ? $p->tanggal_selesai->format('Y-m-d') : ($raw['Tanggal Selesai Pelatihan'] ?? ''),
        ];

        $result = [];
        foreach ($headers as $col) {
            $val = array_key_exists($col, $liveOverrides)
                ? $liveOverrides[$col]
                : ($raw[$col] ?? '');
            $clean = ltrim(trim((string) $val), "'");
            $result[$col] = $clean;
        }

        return $result;
    }

    private function needsApostropheProtection(string $columnName, string $value): bool
    {
        if ($value === '') {
            return false;
        }

        if (in_array($columnName, self::TEXT_PROTECTED_COLUMNS, true)) {
            return true;
        }

        // Proteksi semua string angka yang diawali 0 / + atau panjang >= 10 digit agar tidak berubah jadi E+15
        if (preg_match('/^([0+]\d+|\d{10,})$/', $value) === 1) {
            return true;
        }

        return false;
    }

    /**
     * Stream CSV dengan tanda petik tunggal (') di depan NIK, No HP, No Rekening, Kode Transaksi, dll.
     *
     * @param  list<string>  $headers
     * @param  list<array<string, string>>  $rows
     */
    private function streamProtectedCsv(array $headers, array $rows, string $filename): StreamedResponse
    {
        return response()->streamDownload(function () use ($headers, $rows): void {
            $handle = fopen('php://output', 'w');
            if ($handle === false) {
                return;
            }

            // UTF-8 BOM agar karakter Indonesia terbaca rapi di Microsoft Excel
            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, $headers);

            foreach ($rows as $row) {
                $line = [];
                foreach ($headers as $col) {
                    $val = (string) ($row[$col] ?? '');
                    if ($this->needsApostropheProtection($col, $val)) {
                        $val = "'".$val;
                    }
                    $line[] = $val;
                }
                fputcsv($handle, $line);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * Buat file .xlsx valid menggunakan ZipArchive dengan style Text (@) + quotePrefix="1" (tanda ')
     * sehingga di Microsoft Excel otomatis bertanda ' di formula bar dan tidak pernah merusak NIK / No HP / Rekening.
     *
     * @param  list<array{name: string, headers: list<string>, rows: list<array<string, string>>}>  $sheets
     */
    private function generateXlsxWorkbook(array $sheets): string
    {
        if (! class_exists(ZipArchive::class)) {
            throw new RuntimeException('Ekstensi ZipArchive tidak tersedia untuk membuat file .xlsx.');
        }

        $tempDir = storage_path('app/temp');
        if (! is_dir($tempDir)) {
            @mkdir($tempDir, 0775, true);
        }

        $tempFile = $tempDir.DIRECTORY_SEPARATOR.'siapkerja-export-'.uniqid('', true).'.xlsx';

        $zip = new ZipArchive;
        if ($zip->open($tempFile, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('Gagal membuat file sementara .xlsx.');
        }

        try {
            $sheetOverrides = '';
            $workbookRels = '';
            $workbookSheets = '';

            foreach ($sheets as $idx => $sheet) {
                $sheetNum = $idx + 1;
                $rId = 'rId'.$sheetNum;
                $safeName = htmlspecialchars(mb_substr($sheet['name'], 0, 31, 'UTF-8'), ENT_XML1 | ENT_QUOTES, 'UTF-8');

                $sheetOverrides .= '<Override PartName="/xl/worksheets/sheet'.$sheetNum.'.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>';
                $workbookRels .= '<Relationship Id="'.$rId.'" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet'.$sheetNum.'.xml"/>';
                $workbookSheets .= '<sheet name="'.$safeName.'" sheetId="'.$sheetNum.'" r:id="'.$rId.'"/>';

                $zip->addFromString(
                    'xl/worksheets/sheet'.$sheetNum.'.xml',
                    $this->buildWorksheetXml($sheet['headers'], $sheet['rows'])
                );
            }

            $stylesRId = 'rId'.(count($sheets) + 1);
            $workbookRels .= '<Relationship Id="'.$stylesRId.'" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>';

            $contentTypesXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                .'<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
                .'<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
                .'<Default Extension="xml" ContentType="application/xml"/>'
                .'<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
                .$sheetOverrides
                .'<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
                .'</Types>';

            $rootRelsXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
                .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
                .'</Relationships>';

            $workbookXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                .'<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
                .'<sheets>'.$workbookSheets.'</sheets>'
                .'</workbook>';

            $workbookRelsXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
                .$workbookRels
                .'</Relationships>';

            // Style 0: Default, Style 1: Header Bold, Style 2: Text (@) + quotePrefix="1" (tanda petik '), Style 3: Text (@) normal
            $stylesXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                .'<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
                .'<fonts count="2">'
                .'<font><sz val="11"/><name val="Calibri"/></font>'
                .'<font><b/><sz val="11"/><name val="Calibri"/></font>'
                .'</fonts>'
                .'<fills count="3">'
                .'<fill><patternFill patternType="none"/></fill>'
                .'<fill><patternFill patternType="gray125"/></fill>'
                .'<fill><patternFill patternType="solid"><fgColor rgb="FFEFF6FF"/><bgColor indexed="64"/></patternFill></fill>'
                .'</fills>'
                .'<borders count="2">'
                .'<border><left/><right/><top/><bottom/><diagonal/></border>'
                .'<border>'
                .'<left style="thin"><color rgb="FFD4D4D8"/></left>'
                .'<right style="thin"><color rgb="FFD4D4D8"/></right>'
                .'<top style="thin"><color rgb="FFD4D4D8"/></top>'
                .'<bottom style="thin"><color rgb="FFD4D4D8"/></bottom>'
                .'<diagonal/>'
                .'</border>'
                .'</borders>'
                .'<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
                .'<cellXfs count="4">'
                .'<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
                .'<xf numFmtId="49" fontId="1" fillId="2" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1"/>'
                .'<xf numFmtId="49" fontId="0" fillId="0" borderId="1" xfId="0" quotePrefix="1" applyNumberFormat="1" applyBorder="1"/>'
                .'<xf numFmtId="49" fontId="0" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyBorder="1"/>'
                .'</cellXfs>'
                .'<cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles>'
                .'</styleSheet>';

            $zip->addFromString('[Content_Types].xml', $contentTypesXml);
            $zip->addFromString('_rels/.rels', $rootRelsXml);
            $zip->addFromString('xl/workbook.xml', $workbookXml);
            $zip->addFromString('xl/_rels/workbook.xml.rels', $workbookRelsXml);
            $zip->addFromString('xl/styles.xml', $stylesXml);
        } finally {
            $zip->close();
        }

        return $tempFile;
    }

    /**
     * @param  list<string>  $headers
     * @param  list<array<string, string>>  $rows
     */
    private function buildWorksheetXml(array $headers, array $rows): string
    {
        $colCount = count($headers);
        $lastColLetter = $this->indexToColumnLetters(max(0, $colCount - 1));
        $lastRowNum = count($rows) + 1;

        // Estimasi lebar kolom yang proporsional seperti file transaksi SIAPKerja asli
        $colsXml = '<cols>';
        foreach ($headers as $idx => $h) {
            $colNum = $idx + 1;
            $width = max(16, min(55, mb_strlen($h, 'UTF-8') + 6));
            if ($h === 'Alamat') {
                $width = 60;
            } elseif ($h === 'Name' || $h === 'Name Program Pelatihan') {
                $width = 38;
            } elseif ($h === 'NIK' || $h === 'Nomor Rekening Bank' || $h === 'Kode Transaksi Pelatihan') {
                $width = 24;
            }
            $colsXml .= '<col min="'.$colNum.'" max="'.$colNum.'" width="'.$width.'" customWidth="1"/>';
        }
        $colsXml .= '</cols>';

        $xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            .'<dimension ref="A1:'.$lastColLetter.$lastRowNum.'"/>'
            .'<sheetViews><sheetView tabSelected="1" workbookViewId="0"/></sheetViews>'
            .'<sheetFormatPr defaultRowHeight="15"/>'
            .$colsXml
            .'<sheetData>';

        // Baris 1: Header
        $xml .= '<row r="1">';
        foreach ($headers as $cIdx => $headerText) {
            $cellRef = $this->indexToColumnLetters($cIdx).'1';
            $escaped = $this->escapeXmlText($headerText);
            $xml .= '<c r="'.$cellRef.'" s="1" t="inlineStr"><is><t xml:space="preserve">'.$escaped.'</t></is></c>';
        }
        $xml .= '</row>';

        // Baris 2..N: Data Peserta
        foreach ($rows as $rIdx => $row) {
            $rowNum = $rIdx + 2;
            $xml .= '<row r="'.$rowNum.'">';
            foreach ($headers as $cIdx => $colName) {
                $val = (string) ($row[$colName] ?? '');
                $cellRef = $this->indexToColumnLetters($cIdx).$rowNum;
                $isProtected = $this->needsApostropheProtection($colName, $val);

                // Untuk kolom terproteksi (NIK, No HP, No Rek, Kode Transaksi, VIN, dll.),
                // gunakan style s="2" (Text @ + quotePrefix="1" sehingga otomatis bertanda ' di Excel)
                $styleIdx = $isProtected ? 2 : 3;
                $escaped = $this->escapeXmlText($val);
                $xml .= '<c r="'.$cellRef.'" s="'.$styleIdx.'" t="inlineStr"><is><t xml:space="preserve">'.$escaped.'</t></is></c>';
            }
            $xml .= '</row>';
        }

        $xml .= '</sheetData></worksheet>';

        return $xml;
    }

    private function indexToColumnLetters(int $index): string
    {
        $letters = '';
        $n = $index;
        while ($n >= 0) {
            $letters = chr(($n % 26) + 65).$letters;
            $n = intdiv($n, 26) - 1;
        }

        return $letters;
    }

    private function escapeXmlText(string $text): string
    {
        // Bersihkan control characters ilegal di XML 1.0 selain tab, CR, LF
        $cleaned = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $text) ?? $text;

        return htmlspecialchars($cleaned, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }
}
