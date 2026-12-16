<?php

namespace Modules\Pemberdayaan\Services;

use SimpleXMLElement;
use ZipArchive;

class SiapKerjaImportService
{
    /**
     * Exact 40-column header order from SIAPKerja Kemnaker transaction export.
     *
     * @var list<string>
     */
    public const SIAPKERJA_HEADERS = [
        'Kode Transaksi Pelatihan',
        'NIK',
        'Name',
        'No HP',
        'Email',
        'Gender',
        'Alamat',
        'Nomor Rekening Bank',
        'Nama/Jenis Bank',
        'VIN_Code',
        'Nama LPK',
        'Jenis LPK',
        'Name Program Pelatihan',
        'Course Code',
        'Name Kejuruan',
        'Metode Pelatihan',
        'Durasi Program Pelatihan (Jam Pelatihan/JP)',
        'Biaya Pelatihan (Nominal Rp.)',
        'Sertifikasi Kompetensi Pasca Pelatihan',
        'Kode Skema Sertifikasi Kompetensi Pasca Pelatihan',
        'Instruktur NIK',
        'Tanggal Mulai Pelatihan',
        'Tanggal Selesai Pelatihan',
        'Nilai Peserta Pelatihan',
        'Rating',
        'Ulasan',
        'Evaluasi Kepuasan Penyelenggaraan Pelatihan',
        'Survei Kesiapan Kerja',
        'No. Sertifikat Sisnaker',
        'Link URL E-Certificate',
        'Status Selesai Pelatihan',
        'Survei Kebekerjaan 1',
        'Status Kebekerjaan 1',
        'Status Pembayaran Insetif 1',
        'Survei Kebekerjaan 2',
        'Status Kebekerjaan 2',
        'Status Pembayaran Insetif 2',
        'Survei Kebekerjaan 3',
        'Status Kebekerjaan 3',
        'Status Pembayaran Insetif 3',
    ];
    /**
     * Parse CSV or XLSX file exported from SIAPKerja Kemnaker.
     * Handles Excel string formulas (="...") and leading apostrophes (') so NIK, No HP, and codes never become null/0.
     *
     * @return array<int, array<string, ?string>>
     */
    public function parse(string $filePath, string $extension): array
    {
        $ext = strtolower($extension);

        if ($ext === 'xlsx') {
            return $this->parseXlsx($filePath);
        }

        if ($ext === 'csv' || $ext === 'txt') {
            return $this->parseCsv($filePath);
        }

        return [];
    }

    /**
     * @return array<int, array<string, ?string>>
     */
    protected function parseCsv(string $filePath): array
    {
        $handle = fopen($filePath, 'r');
        if ($handle === false) {
            return [];
        }

        $rawRows = [];
        $firstLine = fgets($handle);
        if ($firstLine === false) {
            fclose($handle);

            return [];
        }

        $delimiter = substr_count($firstLine, ';') > substr_count($firstLine, ',') ? ';' : ',';
        rewind($handle);

        while (($data = fgetcsv($handle, 0, $delimiter)) !== false) {
            $rawRows[] = array_map(fn ($cell) => $this->cleanCellValue((string) $cell), $data);
        }

        fclose($handle);

        return $this->mapRows($rawRows);
    }

    /**
     * @return array<int, array<string, ?string>>
     */
    protected function parseXlsx(string $filePath): array
    {
        $zip = new ZipArchive;
        if ($zip->open($filePath) !== true) {
            return [];
        }

        $sharedStrings = [];
        $sharedStringsXml = $zip->getFromName('xl/sharedStrings.xml');
        if ($sharedStringsXml !== false) {
            $xml = @simplexml_load_string($sharedStringsXml);
            if ($xml instanceof SimpleXMLElement) {
                foreach ($xml->si as $si) {
                    if (isset($si->t)) {
                        $sharedStrings[] = (string) $si->t;
                    } else {
                        $text = '';
                        foreach ($si->r as $run) {
                            $text .= (string) $run->t;
                        }
                        $sharedStrings[] = $text;
                    }
                }
            }
        }

        $sheetXml = $zip->getFromName('xl/worksheets/sheet1.xml');
        $zip->close();

        if ($sheetXml === false) {
            return [];
        }

        $xml = @simplexml_load_string($sheetXml);
        if (! $xml instanceof SimpleXMLElement || ! isset($xml->sheetData)) {
            return [];
        }

        $rawRows = [];
        foreach ($xml->sheetData->row as $row) {
            $rowCells = [];
            foreach ($row->c as $cell) {
                $ref = (string) $cell['r'];
                $colIndex = $this->columnLettersToIndex(preg_replace('/\d+/', '', $ref) ?? 'A');
                $type = (string) $cell['t'];

                $value = '';

                // Priority 1: Handle SIAPKerja formula strings like ="3208054408030001" where cached <v> is often 0
                if (isset($cell->f)) {
                    $formula = trim((string) $cell->f);
                    if (preg_match('/^=?"(.*)"$/s', $formula, $matches)) {
                        $value = $matches[1];
                    } elseif (isset($cell->v) && (string) $cell->v !== '') {
                        $value = (string) $cell->v;
                    }
                } elseif ($type === 's') {
                    $idx = (int) $cell->v;
                    $value = $sharedStrings[$idx] ?? '';
                } elseif ($type === 'inlineStr') {
                    if (isset($cell->is->t)) {
                        $value = (string) $cell->is->t;
                    } else {
                        foreach ($cell->is->r as $run) {
                            $value .= (string) $run->t;
                        }
                    }
                } elseif (isset($cell->v)) {
                    $value = (string) $cell->v;
                }

                $rowCells[$colIndex] = $this->cleanCellValue($value);
            }

            if (! empty($rowCells)) {
                $maxCol = max(array_keys($rowCells));
                $normalized = [];
                for ($i = 0; $i <= $maxCol; $i++) {
                    $normalized[] = $rowCells[$i] ?? '';
                }
                $rawRows[] = $normalized;
            }
        }

        return $this->mapRows($rawRows);
    }

    /**
     * Clean leading apostrophes, BOM, quotes, and whitespace.
     */
    protected function cleanCellValue(string $value): string
    {
        $value = preg_replace('/^\xEF\xBB\xBF/', '', $value) ?? $value;
        $value = trim($value);

        // Strip Excel string formula wrapper if present in CSV/raw text: ="..."
        if (preg_match('/^=\s*"(.*)"\s*$/s', $value, $matches)) {
            $value = $matches[1];
        }

        // Strip leading single quote (') used by Excel/SIAPKerja to force text format
        $value = ltrim($value, "'");

        return trim($value);
    }

    /**
     * @param  array<int, array<int, string>>  $rawRows
     * @return array<int, array<string, ?string>>
     */
    protected function mapRows(array $rawRows): array
    {
        if (count($rawRows) < 2) {
            return [];
        }

        $originalHeaders = array_map(
            fn (string $h) => trim(preg_replace('/\s+/', ' ', $h) ?? $h),
            $rawRows[0]
        );

        $headers = array_map(
            fn (string $h) => strtolower($h),
            $originalHeaders
        );

        $headerMap = [
            'kode transaksi pelatihan' => 'kode_transaksi',
            'kode transaksi' => 'kode_transaksi',
            'nik' => 'nik',
            'name' => 'nama',
            'nama' => 'nama',
            'nama lengkap' => 'nama',
            'no hp' => 'no_hp',
            'no. hp' => 'no_hp',
            'telepon' => 'no_hp',
            'phone' => 'no_hp',
            'email' => 'email',
            'gender' => 'gender',
            'jenis kelamin' => 'gender',
            'alamat' => 'alamat',
            'vin_code' => 'vin_code',
            'vin code' => 'vin_code',
            'name program pelatihan' => 'program_pelatihan',
            'program pelatihan' => 'program_pelatihan',
            'course code' => 'course_code',
            'name kejuruan' => 'kejuruan',
            'kejuruan' => 'kejuruan',
            'metode pelatihan' => 'metode_pelatihan',
            'tanggal mulai pelatihan' => 'tanggal_mulai',
            'tanggal selesai pelatihan' => 'tanggal_selesai',
        ];

        $columnKeys = [];
        foreach ($headers as $idx => $header) {
            if (isset($headerMap[$header])) {
                $columnKeys[$idx] = $headerMap[$header];
            }
        }

        $mapped = [];
        for ($r = 1; $r < count($rawRows); $r++) {
            $row = $rawRows[$r];
            $item = [];

            foreach ($columnKeys as $idx => $field) {
                $val = isset($row[$idx]) ? trim($row[$idx]) : '';
                $item[$field] = $val !== '' ? $val : null;
            }

            if (empty($item['nama'])) {
                continue;
            }

            // Normalize gender
            if (! empty($item['gender'])) {
                $g = strtoupper(substr($item['gender'], 0, 1));
                $item['gender'] = in_array($g, ['L', 'P'], true) ? $g : null;
            }

            $rawAssociative = [];
            foreach ($originalHeaders as $idx => $origHeader) {
                if ($origHeader === '') {
                    continue;
                }
                $rawAssociative[$origHeader] = isset($row[$idx]) ? trim($row[$idx]) : '';
            }
            $item['siapkerja_raw'] = $rawAssociative;

            $mapped[] = $item;
        }

        return $mapped;
    }

    protected function columnLettersToIndex(string $letters): int
    {
        $letters = strtoupper($letters);
        $index = 0;
        $len = strlen($letters);
        for ($i = 0; $i < $len; $i++) {
            $index = $index * 26 + (ord($letters[$i]) - ord('A') + 1);
        }

        return $index - 1;
    }
}
