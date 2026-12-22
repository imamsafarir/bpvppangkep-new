<?php

namespace Modules\Pemberdayaan\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Modules\Pemberdayaan\Models\DokumentasiKegiatan;
use Modules\Pemberdayaan\Models\KegiatanSeleksi;
use Modules\Pemberdayaan\Services\DokumentasiCompressionService;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DokumentasiController extends Controller
{
    /**
     * Upload satu atau banyak file dokumentasi kegiatan (Seleksi / Pleno) dengan kompresi otomatis.
     */
    public function store(
        Request $request,
        KegiatanSeleksi $kegiatan,
        DokumentasiCompressionService $compressor
    ): RedirectResponse {
        $validated = $request->validate([
            'tahap' => 'required|in:seleksi,pleno',
            'judul' => 'nullable|string|max:255',
            'keterangan' => 'nullable|string|max:1000',
            'files' => 'required|array|min:1|max:20',
            'files.*' => 'required|file|max:51200', // maks 50 MB per file
        ]);

        $uploadedFiles = $request->file('files', []);
        $tahap = $validated['tahap'];
        $customJudul = trim((string) ($validated['judul'] ?? ''));
        $keterangan = $validated['keterangan'] ?? null;

        $count = 0;
        $totalOriginal = 0;
        $totalCompressed = 0;

        foreach ($uploadedFiles as $idx => $file) {
            if (! $file || ! $file->isValid()) {
                continue;
            }

            $result = $compressor->storeAndCompress($file, $kegiatan->id, $tahap);

            $defaultJudul = pathinfo($result['original_name'], PATHINFO_FILENAME) ?: 'Dokumentasi';
            $judul = $customJudul !== ''
                ? (count($uploadedFiles) > 1 ? "{$customJudul} (".($idx + 1).')' : $customJudul)
                : $defaultJudul;

            DokumentasiKegiatan::create([
                'kegiatan_id' => $kegiatan->id,
                'tahap' => $tahap,
                'judul' => $judul,
                'keterangan' => $keterangan,
                'kategori' => $result['kategori'],
                'file_path' => $result['file_path'],
                'original_name' => $result['original_name'],
                'stored_name' => $result['stored_name'],
                'mime_type' => $result['mime_type'],
                'original_size' => $result['original_size'],
                'compressed_size' => $result['compressed_size'],
                'compression_method' => $result['compression_method'],
                'storage_encoding' => $result['storage_encoding'],
                'uploaded_by' => $request->user()?->id,
            ]);

            $count++;
            $totalOriginal += $result['original_size'];
            $totalCompressed += $result['compressed_size'];
        }

        $savedPct = $totalOriginal > 0
            ? max(0, round((1 - ($totalCompressed / $totalOriginal)) * 100))
            : 0;

        $msg = "{$count} file dokumentasi berhasil diupload & tersimpan ringan.";
        if ($savedPct > 0) {
            $msg .= " (Terkompresi hemat ~{$savedPct}%)";
        }

        return back()->with('success', $msg);
    }

    /**
     * Preview inline dokumentasi (foto / PDF / video) di browser.
     */
    public function preview(DokumentasiKegiatan $dokumentasi): BinaryFileResponse|StreamedResponse
    {
        return $this->serveFile($dokumentasi, 'inline');
    }

    /**
     * Download dokumentasi (otomatis dekompresi jika tersimpan sebagai gzip).
     */
    public function download(DokumentasiKegiatan $dokumentasi): BinaryFileResponse|StreamedResponse
    {
        return $this->serveFile($dokumentasi, 'attachment');
    }

    /**
     * Hapus file dokumentasi dari storage dan database.
     */
    public function destroy(DokumentasiKegiatan $dokumentasi): RedirectResponse
    {
        if ($dokumentasi->file_path && Storage::disk('public')->exists($dokumentasi->file_path)) {
            Storage::disk('public')->delete($dokumentasi->file_path);
        }

        $dokumentasi->delete();

        return back()->with('success', 'Dokumentasi kegiatan berhasil dihapus.');
    }

    private function serveFile(DokumentasiKegiatan $dokumentasi, string $disposition): BinaryFileResponse|StreamedResponse
    {
        $disk = Storage::disk('public');
        if (! $dokumentasi->file_path || ! $disk->exists($dokumentasi->file_path)) {
            abort(404, 'File dokumentasi tidak ditemukan.');
        }

        $fullPath = $disk->path($dokumentasi->file_path);
        $filename = str_replace(['"', "\r", "\n"], '', $dokumentasi->stored_name ?: $dokumentasi->original_name);
        $mime = $dokumentasi->mime_type ?: 'application/octet-stream';

        if ($dokumentasi->storage_encoding === 'gzip') {
            return response()->stream(function () use ($fullPath): void {
                $gz = @gzopen($fullPath, 'rb');
                if ($gz === false) {
                    return;
                }
                while (! gzeof($gz)) {
                    echo gzread($gz, 524288);
                }
                gzclose($gz);
            }, 200, [
                'Content-Type' => $mime,
                'Content-Disposition' => "{$disposition}; filename=\"{$filename}\"",
                'Cache-Control' => 'private, max-age=3600',
            ]);
        }

        if ($disposition === 'inline') {
            return response()->file($fullPath, [
                'Content-Type' => $mime,
                'Content-Disposition' => "inline; filename=\"{$filename}\"",
            ]);
        }

        return response()->download($fullPath, $filename, [
            'Content-Type' => $mime,
        ]);
    }
}
