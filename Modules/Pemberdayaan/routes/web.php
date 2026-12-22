<?php

use Illuminate\Support\Facades\Route;
use Modules\Pemberdayaan\Http\Controllers\DokumentasiController;
use Modules\Pemberdayaan\Http\Controllers\KelasController;
use Modules\Pemberdayaan\Http\Controllers\LiveTvController;
use Modules\Pemberdayaan\Http\Controllers\PlenoController;
use Modules\Pemberdayaan\Http\Controllers\PortalDaftarUlangController;
use Modules\Pemberdayaan\Http\Controllers\PortalKetuaKelasController;
use Modules\Pemberdayaan\Http\Controllers\PortalSertifikatController;
use Modules\Pemberdayaan\Http\Controllers\PortalUjianController;
use Modules\Pemberdayaan\Http\Controllers\SeleksiController;
use Modules\Pemberdayaan\Http\Controllers\TimSeleksiController;
use Modules\Pemberdayaan\Http\Controllers\UjianAdminController;

/*
|--------------------------------------------------------------------------
| Public Live TV Antrian Seleksi & Portal Ujian CBT Peserta
|--------------------------------------------------------------------------
*/
Route::get('/pemberdayaan/live-tv', [LiveTvController::class, 'index'])->name('pemberdayaan.live-tv');
Route::get('/pemberdayaan/live-tv/data', [LiveTvController::class, 'data'])->name('pemberdayaan.live-tv.data');

Route::prefix('pemberdayaan/ujian')->name('pemberdayaan.ujian.')->group(function () {
    Route::get('/', [PortalUjianController::class, 'showLogin'])->name('login');
    Route::post('/masuk', [PortalUjianController::class, 'masuk'])->name('masuk');
    Route::get('/ruang', [PortalUjianController::class, 'ruang'])->name('ruang');
    Route::post('/heartbeat', [PortalUjianController::class, 'heartbeat'])->name('heartbeat');
    Route::post('/jawab', [PortalUjianController::class, 'jawab'])->name('jawab');
    Route::post('/pelanggaran', [PortalUjianController::class, 'pelanggaran'])->name('pelanggaran');
    Route::post('/resume', [PortalUjianController::class, 'resume'])->name('resume');
    Route::post('/selesai', [PortalUjianController::class, 'selesai'])->name('selesai');
});

Route::prefix('pemberdayaan/daftar-ulang')->name('pemberdayaan.daftar-ulang.')->group(function () {
    Route::get('/', [PortalDaftarUlangController::class, 'showLogin'])->name('login');
    Route::post('/masuk', [PortalDaftarUlangController::class, 'masuk'])->name('masuk');
    Route::get('/formulir', [PortalDaftarUlangController::class, 'formulir'])->name('formulir');
    Route::post('/simpan', [PortalDaftarUlangController::class, 'simpan'])->name('simpan');
    Route::post('/keluar', [PortalDaftarUlangController::class, 'keluar'])->name('keluar');
});

Route::prefix('pemberdayaan/ketua-kelas')->name('pemberdayaan.ketua-kelas.')->group(function () {
    Route::get('/', [PortalKetuaKelasController::class, 'showLogin'])->name('login');
    Route::post('/masuk', [PortalKetuaKelasController::class, 'masuk'])->name('masuk');
    Route::get('/panel', [PortalKetuaKelasController::class, 'panel'])->name('panel');
    Route::post('/upload', [PortalKetuaKelasController::class, 'upload'])->name('upload');
    Route::get('/dokumen/{dokumen}/preview', [PortalKetuaKelasController::class, 'preview'])->name('preview');
    Route::delete('/dokumen/{dokumen}', [PortalKetuaKelasController::class, 'hapus'])->name('hapus');
    Route::post('/keluar', [PortalKetuaKelasController::class, 'keluar'])->name('keluar');
});

Route::prefix('pemberdayaan/sertifikat')->name('pemberdayaan.sertifikat.')->group(function () {
    Route::get('/', [PortalSertifikatController::class, 'showLogin'])->name('login');
    Route::post('/masuk', [PortalSertifikatController::class, 'masuk'])->name('masuk');
    Route::get('/konfirmasi', [PortalSertifikatController::class, 'konfirmasi'])->name('konfirmasi');
    Route::post('/simpan', [PortalSertifikatController::class, 'simpan'])->name('simpan');
    Route::post('/keluar', [PortalSertifikatController::class, 'keluar'])->name('keluar');
});

/*
|--------------------------------------------------------------------------
| Bidang Pemberdayaan Routes (SELEKSI -> PLENO -> KELAS)
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'role:admin_pemberdayaan,viewer_pemberdayaan,super_admin'])
    ->prefix('admin/pemberdayaan')
    ->name('admin.pemberdayaan.')
    ->group(function () {
        Route::get('/', fn () => redirect()->route('admin.pemberdayaan.seleksi.index'))->name('index');
        Route::get('/seleksi', [SeleksiController::class, 'index'])->name('seleksi.index');
        Route::get('/seleksi/kegiatan/{kegiatan}', [SeleksiController::class, 'showKegiatan'])->name('seleksi.kegiatan.show');
        Route::get('/seleksi/kegiatan/{kegiatan}/sk/draft', [SeleksiController::class, 'downloadSkDraft'])->name('seleksi.kegiatan.sk.draft');
        Route::get('/seleksi/kegiatan/{kegiatan}/sk/final', [SeleksiController::class, 'downloadSkFinal'])->name('seleksi.kegiatan.sk.final');
        Route::get('/seleksi/kegiatan/{kegiatan}/peserta/export', [SeleksiController::class, 'exportSiapKerja'])->name('seleksi.peserta.export');
        Route::get('/pleno', [PlenoController::class, 'index'])->name('pleno.index');
        Route::get('/pleno/kegiatan/{kegiatan}', [PlenoController::class, 'show'])->name('pleno.show');
        Route::get('/pleno/{kegiatan}/laporan/draft', [PlenoController::class, 'downloadLaporanDraft'])->name('pleno.laporan.draft');
        Route::get('/pleno/{kegiatan}/laporan/final', [PlenoController::class, 'downloadLaporanFinal'])->name('pleno.laporan.final');
        Route::get('/dokumentasi/{dokumentasi}/preview', [DokumentasiController::class, 'preview'])->name('dokumentasi.preview');
        Route::get('/dokumentasi/{dokumentasi}/download', [DokumentasiController::class, 'download'])->name('dokumentasi.download');
        Route::get('/kelas', [KelasController::class, 'index'])->name('kelas.index');
        Route::get('/kelas/{kelas}', [KelasController::class, 'show'])->name('kelas.show');
        Route::get('/kelas/{kelas}/peserta/export', [KelasController::class, 'exportNominatif'])->name('kelas.peserta.export');
        Route::get('/kelas/{kelas}/sk/draft', [KelasController::class, 'downloadSkDraft'])->name('kelas.sk.draft');
        Route::get('/kelas/{kelas}/sk/final', [KelasController::class, 'downloadSkFinal'])->name('kelas.sk.final');
        Route::get('/kelas/{kelas}/daftar-hadir/download', [KelasController::class, 'downloadDaftarHadir'])->name('kelas.daftar-hadir.download');
        Route::get('/kelas/{kelas}/daftar-hadir/final', [KelasController::class, 'downloadDaftarHadirFinal'])->name('kelas.daftar-hadir.final');
        Route::get('/kelas/{kelas}/generator-paket/zip', [KelasController::class, 'generateDriveZip'])->name('kelas.generator.zip');
        Route::get('/kelas/{kelas}/generator/{slotKode}', [KelasController::class, 'generateDriveDocx'])->name('kelas.generator.docx');
        Route::get('/kelas/dokumen/{dokumen}/preview', [KelasController::class, 'previewDokumen'])->name('kelas.dokumen.preview');
        Route::get('/kelas/dokumen/{dokumen}/download', [KelasController::class, 'downloadDokumen'])->name('kelas.dokumen.download');
    });

/*
|--------------------------------------------------------------------------
| Admin Pemberdayaan Write Operations - Dokumentasi Kegiatan (Seleksi & Pleno)
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'role:admin_pemberdayaan,super_admin'])
    ->prefix('admin/pemberdayaan')
    ->name('admin.pemberdayaan.')
    ->group(function () {
        Route::post('/kegiatan/{kegiatan}/dokumentasi', [DokumentasiController::class, 'store'])->name('dokumentasi.store');
        Route::delete('/dokumentasi/{dokumentasi}', [DokumentasiController::class, 'destroy'])->name('dokumentasi.destroy');
    });

/*
|--------------------------------------------------------------------------
| Admin Pemberdayaan Write Operations (Kegiatan, Master Pertanyaan, Peserta, Tim)
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'role:admin_pemberdayaan,super_admin'])
    ->prefix('admin/pemberdayaan/seleksi')
    ->name('admin.pemberdayaan.seleksi.')
    ->group(function () {
        Route::post('/kegiatan', [SeleksiController::class, 'storeKegiatan'])->name('kegiatan.store');
        Route::put('/kegiatan/{kegiatan}', [SeleksiController::class, 'updateKegiatan'])->name('kegiatan.update');
        Route::delete('/kegiatan/{kegiatan}', [SeleksiController::class, 'destroyKegiatan'])->name('kegiatan.destroy');
        Route::post('/kegiatan/{kegiatan}/sk/regenerate', [SeleksiController::class, 'regenerateSkDraft'])->name('kegiatan.sk.regenerate');
        Route::post('/kegiatan/{kegiatan}/sk/upload-final', [SeleksiController::class, 'uploadSkFinal'])->name('kegiatan.sk.upload-final');

        Route::post('/master-pertanyaan', [SeleksiController::class, 'storeMasterPertanyaan'])->name('master-pertanyaan.store');
        Route::put('/master-pertanyaan/{masterPertanyaan}', [SeleksiController::class, 'updateMasterPertanyaan'])->name('master-pertanyaan.update');
        Route::delete('/master-pertanyaan/{masterPertanyaan}', [SeleksiController::class, 'destroyMasterPertanyaan'])->name('master-pertanyaan.destroy');

        Route::post('/master-soal', [SeleksiController::class, 'storeMasterSoal'])->name('master-soal.store');
        Route::post('/master-soal/{masterSoal}', [SeleksiController::class, 'updateMasterSoal'])->name('master-soal.update');
        Route::delete('/master-soal/{masterSoal}', [SeleksiController::class, 'destroyMasterSoal'])->name('master-soal.destroy');

        Route::post('/kegiatan/{kegiatan}/peserta', [SeleksiController::class, 'storePeserta'])->name('peserta.store');
        Route::put('/peserta/{peserta}', [SeleksiController::class, 'updatePeserta'])->name('peserta.update');
        Route::delete('/peserta/{peserta}', [SeleksiController::class, 'destroyPeserta'])->name('peserta.destroy');
        Route::post('/kegiatan/{kegiatan}/peserta/import', [SeleksiController::class, 'importSiapKerja'])->name('peserta.import');

        Route::post('/tim', [SeleksiController::class, 'storeTimSeleksi'])->name('tim.store');
        Route::delete('/tim/{timSeleksi}', [SeleksiController::class, 'destroyTimSeleksi'])->name('tim.destroy');

        Route::post('/kegiatan/{kegiatan}/pertanyaan', [SeleksiController::class, 'storePertanyaan'])->name('pertanyaan.store');
        Route::put('/pertanyaan/{pertanyaan}', [SeleksiController::class, 'updatePertanyaan'])->name('pertanyaan.update');
        Route::delete('/pertanyaan/{pertanyaan}', [SeleksiController::class, 'destroyPertanyaan'])->name('pertanyaan.destroy');

        // CBT Ujian (Settings, Token, Soal PG/Essay + Gambar, Koreksi Essay, Unlock)
        Route::put('/kegiatan/{kegiatan}/ujian/settings', [UjianAdminController::class, 'updateSettings'])->name('ujian.settings');
        Route::post('/kegiatan/{kegiatan}/ujian/token', [UjianAdminController::class, 'generateToken'])->name('ujian.token');
        Route::post('/kegiatan/{kegiatan}/ujian/soal', [UjianAdminController::class, 'storeSoal'])->name('ujian.soal.store');
        Route::post('/ujian/soal/{soal}', [UjianAdminController::class, 'updateSoal'])->name('ujian.soal.update');
        Route::delete('/ujian/soal/{soal}', [UjianAdminController::class, 'destroySoal'])->name('ujian.soal.destroy');
        Route::post('/ujian/sesi/{sesi}/grade-essay', [UjianAdminController::class, 'gradeEssay'])->name('ujian.sesi.grade-essay');
        Route::post('/ujian/sesi/{sesi}/unlock', [UjianAdminController::class, 'unlockSesi'])->name('ujian.sesi.unlock');
    });

/*
|--------------------------------------------------------------------------
| Admin Pemberdayaan Write Operations - Pleno (Kelas Rencana & Penempatan/Pindah)
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'role:admin_pemberdayaan,super_admin'])
    ->prefix('admin/pemberdayaan/pleno')
    ->name('admin.pemberdayaan.pleno.')
    ->group(function () {
        Route::post('/kelas', [PlenoController::class, 'storeKelas'])->name('kelas.store');
        Route::put('/kelas/{kelas}', [PlenoController::class, 'updateKelas'])->name('kelas.update');
        Route::delete('/kelas/{kelas}', [PlenoController::class, 'destroyKelas'])->name('kelas.destroy');
        Route::post('/assign', [PlenoController::class, 'assignPeserta'])->name('assign');
        Route::post('/{kegiatan}/laporan/upload-template', [PlenoController::class, 'uploadLaporanTemplate'])->name('laporan.upload-template');
        Route::post('/{kegiatan}/laporan/regenerate', [PlenoController::class, 'regenerateLaporanDraft'])->name('laporan.regenerate');
        Route::post('/{kegiatan}/laporan/upload-final', [PlenoController::class, 'uploadLaporanFinal'])->name('laporan.upload-final');
    });

/*
|--------------------------------------------------------------------------
| Admin Pemberdayaan Write Operations - Kelas Pelatihan (Centre Kegiatan)
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'role:admin_pemberdayaan,super_admin'])
    ->prefix('admin/pemberdayaan/kelas')
    ->name('admin.pemberdayaan.kelas.')
    ->group(function () {
        Route::post('/from-pleno', [KelasController::class, 'storeFromPleno'])->name('from-pleno');
        Route::put('/{kelas}', [KelasController::class, 'update'])->name('update');
        Route::delete('/{kelas}', [KelasController::class, 'destroy'])->name('destroy');

        Route::post('/{kelas}/peserta/replace', [KelasController::class, 'replacePeserta'])->name('peserta.replace');
        Route::post('/{kelas}/peserta/add', [KelasController::class, 'addPeserta'])->name('peserta.add');
        Route::put('/{kelas}/peserta/{kelasPeserta}/status', [KelasController::class, 'updatePesertaStatus'])->name('peserta.status');
        Route::post('/{kelas}/peserta/{kelasPeserta}/daftar-ulang', [KelasController::class, 'updateDaftarUlang'])->name('peserta.daftar-ulang');
        Route::put('/{kelas}/peserta/{kelasPeserta}/kebekerjaan', [KelasController::class, 'updateKebekerjaan'])->name('peserta.kebekerjaan');
        Route::post('/{kelas}/peserta/{kelasPeserta}/sertifikat', [KelasController::class, 'updateSertifikat'])->name('peserta.sertifikat');
        Route::post('/{kelas}/sertifikat/bulk-ready', [KelasController::class, 'bulkSetSertifikatReady'])->name('sertifikat.bulk-ready');
        Route::put('/{kelas}/ketua-kelas', [KelasController::class, 'setKetuaKelas'])->name('ketua-kelas');
        Route::post('/{kelas}/sync-pleno', [KelasController::class, 'syncFromPleno'])->name('sync-pleno');

        Route::post('/{kelas}/sk/upload-template', [KelasController::class, 'uploadSkTemplate'])->name('sk.upload-template');
        Route::post('/{kelas}/sk/regenerate', [KelasController::class, 'regenerateSkDraft'])->name('sk.regenerate');
        Route::post('/{kelas}/sk/upload-final', [KelasController::class, 'uploadSkFinal'])->name('sk.upload-final');

        Route::post('/{kelas}/daftar-hadir/upload-template', [KelasController::class, 'uploadDaftarHadirTemplate'])->name('daftar-hadir.upload-template');
        Route::post('/{kelas}/daftar-hadir/regenerate', [KelasController::class, 'regenerateDaftarHadir'])->name('daftar-hadir.regenerate');
        Route::post('/{kelas}/daftar-hadir/upload-final', [KelasController::class, 'uploadDaftarHadirFinal'])->name('daftar-hadir.upload-final');

        Route::post('/{kelas}/drive/upload', [KelasController::class, 'uploadDriveFiles'])->name('drive.upload');
        Route::post('/{kelas}/generator/{slotKode}/template', [KelasController::class, 'uploadGeneratorTemplate'])->name('generator.template.upload');
        Route::delete('/{kelas}/generator/{slotKode}/template', [KelasController::class, 'resetGeneratorTemplate'])->name('generator.template.reset');

        Route::post('/{kelas}/dokumen', [KelasController::class, 'storeDokumen'])->name('dokumen.store');
        Route::delete('/dokumen/{dokumen}', [KelasController::class, 'destroyDokumen'])->name('dokumen.destroy');
    });

/*
|--------------------------------------------------------------------------
| Dashboard Khusus Tim Seleksi Pemberdayaan (Meja, Panggil Peserta, Input Skor)
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'role:tim_seleksi_pemberdayaan,admin_pemberdayaan,super_admin'])
    ->prefix('admin/pemberdayaan/tim-seleksi')
    ->name('admin.pemberdayaan.tim-seleksi.')
    ->group(function () {
        Route::get('/', [TimSeleksiController::class, 'index'])->name('index');
        Route::post('/masuk/{kegiatan}', [TimSeleksiController::class, 'masukKegiatan'])->name('masuk');
        Route::post('/keluar', [TimSeleksiController::class, 'keluarMeja'])->name('keluar');
        Route::put('/meja/{meja}', [TimSeleksiController::class, 'updateMeja'])->name('meja.update');
        Route::post('/panggil', [TimSeleksiController::class, 'callPeserta'])->name('panggil');
        Route::post('/peserta/{peserta}/nilai', [TimSeleksiController::class, 'submitNilai'])->name('nilai.submit');
        Route::patch('/peserta/{peserta}/status', [TimSeleksiController::class, 'updateStatusPeserta'])->name('peserta.status');
    });
