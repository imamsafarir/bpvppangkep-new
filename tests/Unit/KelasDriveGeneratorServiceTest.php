<?php

use Modules\Pemberdayaan\Services\KelasDriveGeneratorService;

it('defines all 13 required drive documents in order', function (): void {
    $docs = KelasDriveGeneratorService::requiredDocuments();

    expect($docs)->toHaveCount(13)
        ->and(array_column($docs, 'nama'))->toBe([
            'SK Penyelenggara',
            'Daftar Hadir Peserta',
            'Daftar Hadir Instruktur',
            'Daftar Terima Konsumsi',
            'Tanda Terima Baju Praktik',
            'Tanda Terima Sertifikat',
            'Tanda Terima Asuransi BPJS',
            'Tanda Terima Bahan',
            'Jadwal Pelatihan',
            'Jadwal Mengajar Instruktur',
            'Form Penilaian Peserta',
            'Laporan Pemakaian Bahan',
            'Rekap Kehadiran Peserta',
        ]);
});

it('matches uploaded filenames strictly to the 13 required document slots', function (): void {
    expect(KelasDriveGeneratorService::matchSlotByFilename('SK Penyelenggara.pdf'))->toBe('sk_penyelenggara')
        ->and(KelasDriveGeneratorService::matchSlotByFilename('02_Daftar_Hadir_Peserta - Digital Marketing Batch 1.pdf'))->toBe('daftar_hadir_peserta')
        ->and(KelasDriveGeneratorService::matchSlotByFilename('daftar-hadir-instruktur.docx'))->toBe('daftar_hadir_instruktur')
        ->and(KelasDriveGeneratorService::matchSlotByFilename('Daftar Terima Konsumsi Minggu 1.pdf'))->toBe('daftar_terima_konsumsi')
        ->and(KelasDriveGeneratorService::matchSlotByFilename('Tanda Terima Baju Praktik - Batch 1.pdf'))->toBe('tanda_terima_baju_praktik')
        ->and(KelasDriveGeneratorService::matchSlotByFilename('Tanda Terima Sertifikat.pdf'))->toBe('tanda_terima_sertifikat')
        ->and(KelasDriveGeneratorService::matchSlotByFilename('Tanda Terima Asuransi BPJS.pdf'))->toBe('tanda_terima_asuransi_bpjs')
        ->and(KelasDriveGeneratorService::matchSlotByFilename('Tanda Terima Bahan Pelatihan.pdf'))->toBe('tanda_terima_bahan')
        ->and(KelasDriveGeneratorService::matchSlotByFilename('Jadwal Pelatihan.docx'))->toBe('jadwal_pelatihan')
        ->and(KelasDriveGeneratorService::matchSlotByFilename('Jadwal Mengajar Instruktur.pdf'))->toBe('jadwal_mengajar_instruktur')
        ->and(KelasDriveGeneratorService::matchSlotByFilename('Form Penilaian Peserta.xlsx'))->toBe('form_penilaian_peserta')
        ->and(KelasDriveGeneratorService::matchSlotByFilename('Laporan Pemakaian Bahan.pdf'))->toBe('laporan_pemakaian_bahan')
        ->and(KelasDriveGeneratorService::matchSlotByFilename('Rekap Kehadiran Peserta.pdf'))->toBe('rekap_kehadiran_peserta')
        ->and(KelasDriveGeneratorService::matchSlotByFilename('scan_001_final.pdf'))->toBeNull()
        ->and(KelasDriveGeneratorService::doesFilenameMatchSlot('scan_001.pdf', 'sk_penyelenggara'))->toBeFalse()
        ->and(KelasDriveGeneratorService::doesFilenameMatchSlot('SK Penyelenggara Final.pdf', 'sk_penyelenggara'))->toBeTrue();
});
