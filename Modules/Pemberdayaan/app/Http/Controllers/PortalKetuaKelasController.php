<?php

namespace Modules\Pemberdayaan\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Pemberdayaan\Models\KelasDokumen;
use Modules\Pemberdayaan\Models\KelasLog;
use Modules\Pemberdayaan\Models\KelasPelatihan;
use Modules\Pemberdayaan\Services\DokumentasiCompressionService;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PortalKetuaKelasController extends Controller
{
    private const SESSION_KELAS_KEY = 'pemberdayaan_ketua_kelas_id';

    private const SESSION_PESERTA_KEY = 'pemberdayaan_ketua_peserta_id';

    public function showLogin(Request $request): Response|RedirectResponse
    {
        if ($request->session()->has(self::SESSION_KELAS_KEY)) {
            $kelas = KelasPelatihan::find($request->session()->get(self::SESSION_KELAS_KEY));
            if ($kelas && $kelas->ketua_kelas_peserta_id === (int) $request->session()->get(self::SESSION_PESERTA_KEY)) {
                return redirect()->route('pemberdayaan.ketua-kelas.panel');
            }
            $request->session()->forget([self::SESSION_KELAS_KEY, self::SESSION_PESERTA_KEY]);
        }

        $kelasInfo = null;
        if ($request->filled('kelas')) {
            $kelas = KelasPelatihan::with('ketuaKelas:id,nama')->find((int) $request->query('kelas'));
            if ($kelas) {
                $kelasInfo = [
                    'id' => $kelas->id,
                    'nama_kelas' => $kelas->nama_kelas,
                    'program_pelatihan' => $kelas->program_pelatihan,
                    'batch' => $kelas->batch,
                    'ketua_nama' => $kelas->ketuaKelas?->nama,
                ];
            }
        }

        return Inertia::render('Pemberdayaan::KetuaKelas/Login', [
            'kelasInfo' => $kelasInfo,
        ]);
    }

    public function masuk(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'nik' => 'required|string|max:32',
            'hp_suffix' => 'required|digits:3',
            'kelas_id' => 'nullable|integer',
        ], [
            'nik.required' => 'NIK Ketua Kelas wajib diisi.',
            'hp_suffix.required' => '3 angka terakhir nomor HP wajib diisi.',
            'hp_suffix.digits' => 'Masukkan tepat 3 angka terakhir nomor HP terdaftar.',
        ]);

        $rawNik = trim($validated['nik']);
        $digitsNik = preg_replace('/\D+/', '', $rawNik) ?: $rawNik;
        $throttleKey = 'ketua-kelas:'.$request->ip().':'.$digitsNik;

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            return back()->withErrors([
                'hp_suffix' => "Terlalu banyak percobaan gagal. Coba lagi dalam {$seconds} detik.",
            ]);
        }

        $kelasCandidates = KelasPelatihan::query()
            ->whereNotNull('ketua_kelas_peserta_id')
            ->when(! empty($validated['kelas_id']), fn ($q) => $q->where('id', (int) $validated['kelas_id']))
            ->whereHas('ketuaKelas', function ($q) use ($rawNik, $digitsNik) {
                $q->where('nik', $rawNik)->orWhere('nik', $digitsNik);
            })
            ->with('ketuaKelas')
            ->orderByDesc('id')
            ->get();

        if ($kelasCandidates->isEmpty()) {
            RateLimiter::hit($throttleKey, 60);

            return back()->withErrors([
                'nik' => 'NIK ini belum terdaftar sebagai Ketua Kelas. Hubungi admin/panitia untuk menunjuk Ketua Kelas.',
            ]);
        }

        $matchedKelas = null;
        foreach ($kelasCandidates as $k) {
            $hpDigits = preg_replace('/\D+/', '', (string) ($k->ketuaKelas?->no_hp ?? '')) ?: '';
            if (strlen($hpDigits) >= 3 && substr($hpDigits, -3) === $validated['hp_suffix']) {
                $matchedKelas = $k;
                break;
            }
        }

        if (! $matchedKelas) {
            RateLimiter::hit($throttleKey, 60);

            return back()->withErrors([
                'hp_suffix' => '3 angka terakhir nomor HP tidak sesuai dengan data Ketua Kelas.',
            ]);
        }

        RateLimiter::clear($throttleKey);

        $request->session()->put(self::SESSION_KELAS_KEY, $matchedKelas->id);
        $request->session()->put(self::SESSION_PESERTA_KEY, $matchedKelas->ketua_kelas_peserta_id);

        return redirect()->route('pemberdayaan.ketua-kelas.panel');
    }

    public function panel(Request $request): Response|RedirectResponse
    {
        $kelas = $this->resolveAuthenticatedKelas($request);
        if (! $kelas) {
            return redirect()->route('pemberdayaan.ketua-kelas.login');
        }

        $ketuaId = (int) $request->session()->get(self::SESSION_PESERTA_KEY);

        $dokumentasiList = $kelas->dokumen()
            ->where('jenis', 'dokumentasi')
            ->with(['uploader:id,name', 'pesertaUploader:id,nama'])
            ->orderByDesc('tanggal_dokumentasi')
            ->orderByDesc('id')
            ->get()
            ->map(fn (KelasDokumen $d) => [
                ...$d->toArray(),
                'tanggal_label' => $d->tanggal_dokumentasi ? $d->tanggal_dokumentasi->format('Y-m-d') : $d->created_at?->format('Y-m-d'),
                'can_delete' => (int) $d->uploaded_by_peserta_id === $ketuaId,
                'preview_url' => route('pemberdayaan.ketua-kelas.preview', $d->id),
            ]);

        return Inertia::render('Pemberdayaan::KetuaKelas/Panel', [
            'kelas' => [
                'id' => $kelas->id,
                'nama_kelas' => $kelas->nama_kelas,
                'program_pelatihan' => $kelas->program_pelatihan,
                'kejuruan' => $kelas->kejuruan,
                'batch' => $kelas->batch,
                'tanggal_mulai' => $kelas->tanggal_mulai?->format('Y-m-d'),
                'tanggal_selesai' => $kelas->tanggal_selesai?->format('Y-m-d'),
                'instruktur' => $kelas->instruktur,
            ],
            'ketua' => [
                'id' => $kelas->ketuaKelas?->id,
                'nama' => $kelas->ketuaKelas?->nama,
                'nik' => $kelas->ketuaKelas?->nik,
            ],
            'dokumentasiList' => $dokumentasiList,
        ]);
    }

    public function upload(Request $request, DokumentasiCompressionService $compressor): RedirectResponse
    {
        $kelas = $this->resolveAuthenticatedKelas($request);
        if (! $kelas) {
            return redirect()->route('pemberdayaan.ketua-kelas.login');
        }

        $validated = $request->validate([
            'tanggal_dokumentasi' => 'required|date',
            'hari_ke' => 'nullable|integer|min:1|max:365',
            'judul' => 'nullable|string|max:255',
            'keterangan' => 'nullable|string|max:1000',
            'files' => 'required|array|min:1|max:20',
            'files.*' => 'required|file|max:51200',
        ]);

        $ketuaId = (int) $request->session()->get(self::SESSION_PESERTA_KEY);
        $ketuaNama = $kelas->ketuaKelas?->nama ?? 'Ketua Kelas';
        $customJudul = trim((string) ($validated['judul'] ?? ''));
        $uploadedFiles = $request->file('files', []);

        $count = 0;
        $totalOrig = 0;
        $totalComp = 0;

        foreach ($uploadedFiles as $idx => $file) {
            if (! $file || ! $file->isValid()) {
                continue;
            }

            $result = $compressor->storeAndCompress($file, $kelas->id, 'kelas-dokumentasi');
            $defaultJudul = 'Dokumentasi '.$validated['tanggal_dokumentasi'];
            $judul = $customJudul !== ''
                ? (count($uploadedFiles) > 1 ? "{$customJudul} (".($idx + 1).')' : $customJudul)
                : $defaultJudul.' ('.($idx + 1).')';

            KelasDokumen::create([
                'kelas_id' => $kelas->id,
                'jenis' => 'dokumentasi',
                'tanggal_dokumentasi' => $validated['tanggal_dokumentasi'],
                'hari_ke' => $validated['hari_ke'] ?? null,
                'judul' => $judul,
                'keterangan' => $validated['keterangan'] ?? null,
                'kategori' => $result['kategori'],
                'file_path' => $result['file_path'],
                'original_name' => $result['original_name'],
                'stored_name' => $result['stored_name'],
                'mime_type' => $result['mime_type'],
                'original_size' => $result['original_size'],
                'compressed_size' => $result['compressed_size'],
                'compression_method' => $result['compression_method'],
                'storage_encoding' => $result['storage_encoding'],
                'uploaded_by_peserta_id' => $ketuaId,
            ]);

            $count++;
            $totalOrig += $result['original_size'];
            $totalComp += $result['compressed_size'];
        }

        $savedPct = $totalOrig > 0 ? max(0, round((1 - ($totalComp / $totalOrig)) * 100)) : 0;

        KelasLog::create([
            'kelas_id' => $kelas->id,
            'peserta_id' => $ketuaId,
            'aksi' => 'dokumentasi_ketua_kelas',
            'deskripsi' => "Ketua Kelas ({$ketuaNama}) mengupload {$count} file dokumentasi pelatihan tanggal {$validated['tanggal_dokumentasi']} (hemat ~{$savedPct}%).",
        ]);

        return back()->with('success', "{$count} file dokumentasi harian berhasil diupload & terkompres ringan (hemat ~{$savedPct}%).");
    }

    public function preview(Request $request, KelasDokumen $dokumen): BinaryFileResponse|StreamedResponse
    {
        $kelas = $this->resolveAuthenticatedKelas($request);
        if (! $kelas || $dokumen->kelas_id !== $kelas->id || $dokumen->jenis !== 'dokumentasi') {
            abort(403);
        }

        $disk = Storage::disk('public');
        if (! $dokumen->file_path || ! $disk->exists($dokumen->file_path)) {
            abort(404);
        }

        $fullPath = $disk->path($dokumen->file_path);
        $mime = $dokumen->mime_type ?: 'application/octet-stream';

        if ($dokumen->storage_encoding === 'gzip') {
            return response()->stream(function () use ($fullPath): void {
                $gz = @gzopen($fullPath, 'rb');
                if ($gz === false) {
                    return;
                }
                while (! gzeof($gz)) {
                    echo gzread($gz, 524288);
                }
                gzclose($gz);
            }, 200, ['Content-Type' => $mime]);
        }

        return response()->file($fullPath, ['Content-Type' => $mime]);
    }

    public function hapus(Request $request, KelasDokumen $dokumen): RedirectResponse
    {
        $kelas = $this->resolveAuthenticatedKelas($request);
        $ketuaId = (int) $request->session()->get(self::SESSION_PESERTA_KEY);

        if (! $kelas || $dokumen->kelas_id !== $kelas->id || (int) $dokumen->uploaded_by_peserta_id !== $ketuaId) {
            abort(403);
        }

        if ($dokumen->file_path && Storage::disk('public')->exists($dokumen->file_path)) {
            Storage::disk('public')->delete($dokumen->file_path);
        }

        $dokumen->delete();

        return back()->with('success', 'File dokumentasi berhasil dihapus.');
    }

    public function keluar(Request $request): RedirectResponse
    {
        $request->session()->forget([self::SESSION_KELAS_KEY, self::SESSION_PESERTA_KEY]);

        return redirect()
            ->route('pemberdayaan.ketua-kelas.login')
            ->with('success', 'Anda telah keluar dari Panel Ketua Kelas.');
    }

    private function resolveAuthenticatedKelas(Request $request): ?KelasPelatihan
    {
        $kelasId = $request->session()->get(self::SESSION_KELAS_KEY);
        $ketuaId = (int) $request->session()->get(self::SESSION_PESERTA_KEY);

        if (! $kelasId || ! $ketuaId) {
            return null;
        }

        $kelas = KelasPelatihan::with('ketuaKelas')->find($kelasId);
        if (! $kelas || (int) $kelas->ketua_kelas_peserta_id !== $ketuaId) {
            $request->session()->forget([self::SESSION_KELAS_KEY, self::SESSION_PESERTA_KEY]);

            return null;
        }

        return $kelas;
    }
}
