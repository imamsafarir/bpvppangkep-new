<?php

use Illuminate\Support\Facades\Route;
use Modules\Pemberdayaan\Http\Controllers\KelasController;
use Modules\Pemberdayaan\Http\Controllers\LiveTvController;
use Modules\Pemberdayaan\Http\Controllers\PlenoController;
use Modules\Pemberdayaan\Http\Controllers\SeleksiController;
use Modules\Pemberdayaan\Http\Controllers\TimSeleksiController;

/*
|--------------------------------------------------------------------------
| Public Live TV Antrian Seleksi (Full-screen Display)
|--------------------------------------------------------------------------
*/
Route::get('/pemberdayaan/live-tv', [LiveTvController::class, 'index'])->name('pemberdayaan.live-tv');
Route::get('/pemberdayaan/live-tv/data', [LiveTvController::class, 'data'])->name('pemberdayaan.live-tv.data');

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
        Route::get('/seleksi/peserta/export', [SeleksiController::class, 'exportSiapKerja'])->name('seleksi.peserta.export');
        Route::get('/pleno', [PlenoController::class, 'index'])->name('pleno.index');
        Route::get('/kelas', [KelasController::class, 'index'])->name('kelas.index');
    });

/*
|--------------------------------------------------------------------------
| Admin Pemberdayaan Write Operations (Peserta, Import SIAPKerja, Tim, Pertanyaan)
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'role:admin_pemberdayaan,super_admin'])
    ->prefix('admin/pemberdayaan/seleksi')
    ->name('admin.pemberdayaan.seleksi.')
    ->group(function () {
        Route::post('/peserta', [SeleksiController::class, 'storePeserta'])->name('peserta.store');
        Route::put('/peserta/{peserta}', [SeleksiController::class, 'updatePeserta'])->name('peserta.update');
        Route::delete('/peserta/{peserta}', [SeleksiController::class, 'destroyPeserta'])->name('peserta.destroy');
        Route::post('/peserta/import', [SeleksiController::class, 'importSiapKerja'])->name('peserta.import');

        Route::post('/tim', [SeleksiController::class, 'storeTimSeleksi'])->name('tim.store');
        Route::delete('/tim/{timSeleksi}', [SeleksiController::class, 'destroyTimSeleksi'])->name('tim.destroy');

        Route::post('/pertanyaan', [SeleksiController::class, 'storePertanyaan'])->name('pertanyaan.store');
        Route::put('/pertanyaan/{pertanyaan}', [SeleksiController::class, 'updatePertanyaan'])->name('pertanyaan.update');
        Route::delete('/pertanyaan/{pertanyaan}', [SeleksiController::class, 'destroyPertanyaan'])->name('pertanyaan.destroy');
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
        Route::post('/meja', [TimSeleksiController::class, 'storeMeja'])->name('meja.store');
        Route::put('/meja/{meja}', [TimSeleksiController::class, 'updateMeja'])->name('meja.update');
        Route::post('/panggil', [TimSeleksiController::class, 'callPeserta'])->name('panggil');
        Route::post('/peserta/{peserta}/nilai', [TimSeleksiController::class, 'submitNilai'])->name('nilai.submit');
        Route::patch('/peserta/{peserta}/status', [TimSeleksiController::class, 'updateStatusPeserta'])->name('peserta.status');
    });
