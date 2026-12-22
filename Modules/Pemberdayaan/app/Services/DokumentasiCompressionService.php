<?php

namespace Modules\Pemberdayaan\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use ZipArchive;

class DokumentasiCompressionService
{
    private const MAX_IMAGE_DIMENSION = 1600;

    private const IMAGE_QUALITY = 75;

    private const OFFICE_MEDIA_MAX_DIM = 1400;

    /**
     * Simpan & kompres file dokumentasi kegiatan ke disk public secara otomatis sesuai jenis file.
     *
     * @return array{
     *     kategori: string,
     *     file_path: string,
     *     original_name: string,
     *     stored_name: string,
     *     mime_type: string,
     *     original_size: int,
     *     compressed_size: int,
     *     compression_method: string,
     *     storage_encoding: string
     * }
     */
    public function storeAndCompress(UploadedFile $file, int $kegiatanId, string $tahap): array
    {
        $disk = Storage::disk('public');
        $baseDir = "pemberdayaan/dokumentasi/{$tahap}/kegiatan-{$kegiatanId}";
        $disk->makeDirectory($baseDir);

        $originalName = $file->getClientOriginalName() ?: 'dokumentasi';
        $originalExt = strtolower($file->getClientOriginalExtension() ?: pathinfo($originalName, PATHINFO_EXTENSION));
        $mimeType = $file->getMimeType() ?: ($file->getClientMimeType() ?: 'application/octet-stream');
        $originalSize = (int) ($file->getSize() ?: 0);
        $sourcePath = $file->getRealPath();
        $kategori = $this->detectCategory($mimeType, $originalExt);
        $uuid = (string) Str::uuid();
        $baseName = Str::slug(pathinfo($originalName, PATHINFO_FILENAME)) ?: 'file';
        $baseName = Str::limit($baseName, 60, '');

        // 1. Foto / Gambar -> Resize + konversi ke WebP (atau JPEG fallback)
        if ($kategori === 'foto' && extension_loaded('gd') && $sourcePath && $originalExt !== 'svg') {
            $compressedImage = $this->compressImage($sourcePath, $disk->path($baseDir), $uuid, $originalSize);
            if ($compressedImage !== null) {
                $relPath = $baseDir.'/'.$compressedImage['filename'];
                $downloadName = $baseName.'.'.$compressedImage['ext'];

                return [
                    'kategori' => 'foto',
                    'file_path' => $relPath,
                    'original_name' => $originalName,
                    'stored_name' => $downloadName,
                    'mime_type' => $compressedImage['mime'],
                    'original_size' => $originalSize,
                    'compressed_size' => $compressedImage['size'],
                    'compression_method' => $compressedImage['method'],
                    'storage_encoding' => 'raw',
                ];
            }
        }

        // 2. Dokumen Office OpenXML (.docx, .xlsx, .pptx) -> Re-kompres gambar internal & deflate level 9
        if (in_array($originalExt, ['docx', 'xlsx', 'pptx'], true) && class_exists(ZipArchive::class) && $sourcePath) {
            $officeFilename = $uuid.'.'.$originalExt;
            $officeFullPath = $disk->path($baseDir.'/'.$officeFilename);
            $recompressedSize = $this->compressOfficeFile($sourcePath, $officeFullPath, $originalSize);

            if ($recompressedSize !== null) {
                return [
                    'kategori' => 'dokumen',
                    'file_path' => $baseDir.'/'.$officeFilename,
                    'original_name' => $originalName,
                    'stored_name' => $originalName,
                    'mime_type' => $mimeType,
                    'original_size' => $originalSize,
                    'compressed_size' => $recompressedSize,
                    'compression_method' => 'office_recompress',
                    'storage_encoding' => 'raw',
                ];
            }
        }

        // 3. Semua jenis file non-gambar/non-arsip (PDF, CSV, TXT, Dokumen, dll.) -> Streaming Gzip Level 9 jika hemat >= 3%
        if ($kategori !== 'foto' && extension_loaded('zlib') && $sourcePath && ! in_array($originalExt, ['zip', 'rar', '7z', 'gz'], true)) {
            $gzFilename = $uuid.'.'.($originalExt ?: 'bin').'.gz';
            $gzFullPath = $disk->path($baseDir.'/'.$gzFilename);
            $gzSize = $this->compressWithGzipStream($sourcePath, $gzFullPath);

            if ($gzSize !== null && $originalSize > 0 && $gzSize < (int) ($originalSize * 0.97)) {
                return [
                    'kategori' => $kategori,
                    'file_path' => $baseDir.'/'.$gzFilename,
                    'original_name' => $originalName,
                    'stored_name' => $originalName,
                    'mime_type' => $mimeType,
                    'original_size' => $originalSize,
                    'compressed_size' => $gzSize,
                    'compression_method' => 'gzip',
                    'storage_encoding' => 'gzip',
                ];
            }

            if (file_exists($gzFullPath)) {
                @unlink($gzFullPath);
            }
        }

        // 4. Fallback: simpan asli jika file sudah sangat terkompresi (mis. MP4/ZIP)
        $rawFilename = $uuid.($originalExt !== '' ? '.'.$originalExt : '');
        $storedPath = $file->storeAs($baseDir, $rawFilename, 'public');
        $finalSize = $storedPath && $disk->exists($storedPath) ? (int) $disk->size($storedPath) : $originalSize;

        return [
            'kategori' => $kategori,
            'file_path' => $storedPath ?: ($baseDir.'/'.$rawFilename),
            'original_name' => $originalName,
            'stored_name' => $originalName,
            'mime_type' => $mimeType,
            'original_size' => $originalSize,
            'compressed_size' => $finalSize,
            'compression_method' => 'none',
            'storage_encoding' => 'raw',
        ];
    }

    private function detectCategory(string $mimeType, string $ext): string
    {
        if (str_starts_with($mimeType, 'image/') || in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif', 'bmp', 'svg'], true)) {
            return 'foto';
        }

        if (str_starts_with($mimeType, 'video/') || in_array($ext, ['mp4', 'mov', 'avi', 'mkv', 'webm', 'm4v', '3gp'], true)) {
            return 'video';
        }

        if (in_array($ext, ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'csv', 'txt', 'odt', 'ods', 'rtf'], true)) {
            return 'dokumen';
        }

        return 'lainnya';
    }

    /**
     * Kompres gambar ke WebP (atau JPEG fallback) dengan batas dimensi maks 1600px.
     *
     * @return array{filename: string, ext: string, mime: string, size: int, method: string}|null
     */
    private function compressImage(string $sourcePath, string $targetDir, string $uuid, int $originalSize): ?array
    {
        $rawBytes = @file_get_contents($sourcePath);
        if ($rawBytes === false) {
            return null;
        }

        $image = @imagecreatefromstring($rawBytes);
        if ($image === false) {
            return null;
        }

        try {
            // Koreksi orientasi EXIF untuk foto kamera HP (JPEG)
            $image = $this->fixExifOrientation($image, $sourcePath);

            $width = imagesx($image);
            $height = imagesy($image);

            if ($width <= 0 || $height <= 0) {
                return null;
            }

            $targetWidth = $width;
            $targetHeight = $height;

            if ($width > self::MAX_IMAGE_DIMENSION || $height > self::MAX_IMAGE_DIMENSION) {
                $ratio = min(self::MAX_IMAGE_DIMENSION / $width, self::MAX_IMAGE_DIMENSION / $height);
                $targetWidth = max(1, (int) round($width * $ratio));
                $targetHeight = max(1, (int) round($height * $ratio));
            }

            $canvas = imagecreatetruecolor($targetWidth, $targetHeight);
            if ($canvas === false) {
                return null;
            }

            imagealphablending($canvas, false);
            imagesavealpha($canvas, true);
            $transparent = imagecolorallocatealpha($canvas, 255, 255, 255, 127);
            imagefilledrectangle($canvas, 0, 0, $targetWidth, $targetHeight, $transparent);
            imagecopyresampled($canvas, $image, 0, 0, 0, 0, $targetWidth, $targetHeight, $width, $height);

            // Prioritas 1: WebP (sangat ringan + dukung transparansi)
            if (function_exists('imagewebp')) {
                $webpName = $uuid.'.webp';
                $webpPath = $targetDir.DIRECTORY_SEPARATOR.$webpName;
                if (@imagewebp($canvas, $webpPath, self::IMAGE_QUALITY) && file_exists($webpPath)) {
                    $newSize = (int) filesize($webpPath);
                    imagedestroy($canvas);

                    if ($newSize > 0 && ($originalSize === 0 || $newSize < $originalSize)) {
                        return [
                            'filename' => $webpName,
                            'ext' => 'webp',
                            'mime' => 'image/webp',
                            'size' => $newSize,
                            'method' => 'webp',
                        ];
                    }

                    @unlink($webpPath);

                    return null;
                }
            }

            // Prioritas 2: JPEG fallback
            if (function_exists('imagejpeg')) {
                $jpgName = $uuid.'.jpg';
                $jpgPath = $targetDir.DIRECTORY_SEPARATOR.$jpgName;
                if (@imagejpeg($canvas, $jpgPath, self::IMAGE_QUALITY) && file_exists($jpgPath)) {
                    $newSize = (int) filesize($jpgPath);
                    imagedestroy($canvas);

                    if ($newSize > 0 && ($originalSize === 0 || $newSize < $originalSize)) {
                        return [
                            'filename' => $jpgName,
                            'ext' => 'jpg',
                            'mime' => 'image/jpeg',
                            'size' => $newSize,
                            'method' => 'jpeg',
                        ];
                    }

                    @unlink($jpgPath);

                    return null;
                }
            }

            imagedestroy($canvas);

            return null;
        } finally {
            imagedestroy($image);
        }
    }

    /**
     * @param  \GdImage  $image
     * @return \GdImage
     */
    private function fixExifOrientation(\GdImage $image, string $sourcePath): \GdImage
    {
        if (! function_exists('exif_read_data')) {
            return $image;
        }

        $exif = @exif_read_data($sourcePath);
        if (! is_array($exif) || empty($exif['Orientation'])) {
            return $image;
        }

        $rotated = match ((int) $exif['Orientation']) {
            3 => @imagerotate($image, 180, 0),
            6 => @imagerotate($image, -90, 0),
            8 => @imagerotate($image, 90, 0),
            default => false,
        };

        if ($rotated !== false) {
            imagedestroy($image);

            return $rotated;
        }

        return $image;
    }

    /**
     * Kompres gambar di dalam dokumen Office (.docx, .xlsx, .pptx) dan re-deflate level 9.
     */
    private function compressOfficeFile(string $sourcePath, string $targetPath, int $originalSize): ?int
    {
        if (! @copy($sourcePath, $targetPath)) {
            return null;
        }

        $zip = new ZipArchive;
        if ($zip->open($targetPath) !== true) {
            @unlink($targetPath);

            return null;
        }

        try {
            $gdAvailable = extension_loaded('gd');

            for ($i = 0; $i < $zip->numFiles; $i++) {
                $name = $zip->getNameIndex($i);
                if (! is_string($name)) {
                    continue;
                }

                if ($gdAvailable && preg_match('#^(word|xl|ppt)/media/.+\.(jpe?g|png)$#i', $name, $m) === 1) {
                    $mediaBytes = $zip->getFromIndex($i);
                    if (is_string($mediaBytes) && strlen($mediaBytes) > 40000) {
                        $ext = strtolower($m[2]);
                        $recompressed = $this->recompressEmbeddedMedia($mediaBytes, $ext);
                        if ($recompressed !== null && strlen($recompressed) < strlen($mediaBytes)) {
                            $zip->addFromString($name, $recompressed);
                        }
                    }
                }

                $zip->setCompressionIndex($i, ZipArchive::CM_DEFLATE, 9);
            }
        } finally {
            $zip->close();
        }

        clearstatcache(true, $targetPath);
        $newSize = file_exists($targetPath) ? (int) filesize($targetPath) : 0;

        if ($newSize > 0 && ($originalSize === 0 || $newSize < (int) ($originalSize * 0.98))) {
            return $newSize;
        }

        @unlink($targetPath);

        return null;
    }

    private function recompressEmbeddedMedia(string $bytes, string $ext): ?string
    {
        $img = @imagecreatefromstring($bytes);
        if ($img === false) {
            return null;
        }

        try {
            $w = imagesx($img);
            $h = imagesy($img);
            if ($w <= 0 || $h <= 0) {
                return null;
            }

            $tw = $w;
            $th = $h;
            if ($w > self::OFFICE_MEDIA_MAX_DIM || $h > self::OFFICE_MEDIA_MAX_DIM) {
                $ratio = min(self::OFFICE_MEDIA_MAX_DIM / $w, self::OFFICE_MEDIA_MAX_DIM / $h);
                $tw = max(1, (int) round($w * $ratio));
                $th = max(1, (int) round($h * $ratio));
            }

            $canvas = imagecreatetruecolor($tw, $th);
            if ($canvas === false) {
                return null;
            }

            if ($ext === 'png') {
                imagealphablending($canvas, false);
                imagesavealpha($canvas, true);
                $transparent = imagecolorallocatealpha($canvas, 255, 255, 255, 127);
                imagefilledrectangle($canvas, 0, 0, $tw, $th, $transparent);
            }

            imagecopyresampled($canvas, $img, 0, 0, 0, 0, $tw, $th, $w, $h);

            ob_start();
            if ($ext === 'png') {
                imagepng($canvas, null, 9);
            } else {
                imagejpeg($canvas, null, 72);
            }
            $result = ob_get_clean();
            imagedestroy($canvas);

            return is_string($result) && $result !== '' ? $result : null;
        } finally {
            imagedestroy($img);
        }
    }

    /**
     * Kompres file secara streaming menggunakan Gzip level 9 agar hemat memori.
     */
    private function compressWithGzipStream(string $sourcePath, string $targetGzPath): ?int
    {
        $in = @fopen($sourcePath, 'rb');
        if ($in === false) {
            return null;
        }

        $out = @gzopen($targetGzPath, 'wb9');
        if ($out === false) {
            fclose($in);

            return null;
        }

        try {
            while (! feof($in)) {
                $chunk = fread($in, 524288); // 512 KB chunks
                if ($chunk === false) {
                    return null;
                }
                if ($chunk !== '') {
                    gzwrite($out, $chunk);
                }
            }
        } finally {
            fclose($in);
            gzclose($out);
        }

        clearstatcache(true, $targetGzPath);

        return file_exists($targetGzPath) ? (int) filesize($targetGzPath) : null;
    }
}
