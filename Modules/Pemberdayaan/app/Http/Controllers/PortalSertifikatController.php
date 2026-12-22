<?php

namespace Modules\Pemberdayaan\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Pemberdayaan\Models\KelasLog;
use Modules\Pemberdayaan\Models\KelasPelatihan;
use Modules\Pemberdayaan\Models\KelasPeserta;
use Modules\Pemberdayaan\Services\DokumentasiCompressionService;

class PortalSertifikatController extends Controller
{
    private const SESSION_KP_KEY = 'pemberdayaan_sertifikat_kp_id';

    private const SESSION_NIK_KEY = 'pemberdayaan_sertifikat_nik';

    public function showLogin(Request $request): Response|RedirectResponse
    {
        if ($request->session()->has(self::SESSION_KP_KEY)) {
            $existing = KelasPeserta::find($request->session()->get(self::SESSION_KP_KEY));
            if ($existing) {
                return redirect()->route('pemberdayaan.sertifikat.konfirmasi');
            }
            $request->session()->forget([self::SESSION_KP_KEY, self::SESSION_NIK_KEY]);
        }

        $kelasInfo = null;
        if ($request->filled('kelas')) {
            $kelas = KelasPelatihan::find((int) $request->query('kelas'));
            if ($kelas) {
                $kelasInfo = [
                    'id' => $kelas->id,
                    'nama_kelas' => $kelas->nama_kelas,
                    'program_pelatihan' => $kelas->program_pelatihan,
                    'batch' => $kelas->batch,
                ];
            }
        }

        return Inertia::render('Pemberdayaan::Sertifikat/Login', [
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
            'nik.required' => 'NIK wajib diisi.',
            'hp_suffix.required' => '3 angka terakhir nomor HP wajib diisi.',
            'hp_suffix.digits' => 'Masukkan tepat 3 angka terakhir nomor HP terdaftar.',
        ]);

        $rawNik = trim($validated['nik']);
        $digitsNik = preg_replace('/\D+/', '', $rawNik) ?: $rawNik;
        $throttleKey = 'sertifikat:'.$request->ip().':'.$digitsNik;

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            return back()->withErrors([
                'hp_suffix' => "Terlalu banyak percobaan gagal. Silakan coba lagi dalam {$seconds} detik.",
            ]);
        }

        $candidates = KelasPeserta::query()
            ->where('status', 'aktif')
            ->when(! empty($validated['kelas_id']), fn ($q) => $q->where('kelas_id', (int) $validated['kelas_id']))
            ->whereHas('peserta', function ($q) use ($rawNik, $digitsNik) {
                $q->where('nik', $rawNik)->orWhere('nik', $digitsNik);
            })
            ->with(['peserta', 'kelas'])
            ->orderByDesc('id')
            ->get();

        if ($candidates->isEmpty()) {
            RateLimiter::hit($throttleKey, 60);

            return back()->withErrors([
                'nik' => 'NIK tidak ditemukan sebagai peserta aktif pada Kelas Pelatihan.',
            ]);
        }

        $matchedKp = null;
        foreach ($candidates as $kp) {
            $hpDigits = preg_replace('/\D+/', '', (string) ($kp->peserta?->no_hp ?? '')) ?: '';
            if (strlen($hpDigits) >= 3 && substr($hpDigits, -3) === $validated['hp_suffix']) {
                $matchedKp = $kp;
                break;
            }
        }

        if (! $matchedKp) {
            RateLimiter::hit($throttleKey, 60);

            return back()->withErrors([
                'hp_suffix' => '3 angka terakhir nomor HP tidak sesuai dengan data peserta.',
            ]);
        }

        RateLimiter::clear($throttleKey);

        $request->session()->put(self::SESSION_KP_KEY, $matchedKp->id);
        $request->session()->put(self::SESSION_NIK_KEY, (string) $matchedKp->peserta?->nik);

        return redirect()->route('pemberdayaan.sertifikat.konfirmasi');
    }

    public function konfirmasi(Request $request): Response|RedirectResponse
    {
        $kpId = $request->session()->get(self::SESSION_KP_KEY);
        if (! $kpId) {
            return redirect()->route('pemberdayaan.sertifikat.login');
        }

        $kp = KelasPeserta::with([
            'peserta',
            'kelas:id,nama_kelas,program_pelatihan,kejuruan,batch,tanggal_mulai,tanggal_selesai',
        ])->find($kpId);

        if (! $kp || ! $kp->peserta || ! $kp->kelas) {
            $request->session()->forget([self::SESSION_KP_KEY, self::SESSION_NIK_KEY]);

            return redirect()->route('pemberdayaan.sertifikat.login');
        }

        $url = fn (?string $p) => $p ? asset('storage/'.$p) : null;

        return Inertia::render('Pemberdayaan::Sertifikat/Konfirmasi', [
            'kelas' => $kp->kelas,
            'peserta' => [
                'nama' => $kp->peserta->nama,
                'nik' => $kp->peserta->nik,
                'no_hp' => $kp->peserta->no_hp,
            ],
            'sertifikat' => [
                'penyelenggara_nomor' => $kp->sertifikat_penyelenggara_nomor,
                'penyelenggara_ready' => (bool) $kp->sertifikat_penyelenggara_ready,
                'penyelenggara_file_url' => $url($kp->sertifikat_penyelenggara_file_path),
                'penyelenggara_diambil_at' => $kp->sertifikat_penyelenggara_diambil_at?->toIso8601String(),
                'penyelenggara_bukti_url' => $url($kp->sertifikat_penyelenggara_bukti_path),
                'penyelenggara_penerima' => $kp->sertifikat_penyelenggara_penerima,

                'lsp_nomor' => $kp->sertifikat_lsp_nomor,
                'lsp_ready' => (bool) $kp->sertifikat_lsp_ready,
                'lsp_file_url' => $url($kp->sertifikat_lsp_file_path),
                'lsp_diambil_at' => $kp->sertifikat_lsp_diambil_at?->toIso8601String(),
                'lsp_bukti_url' => $url($kp->sertifikat_lsp_bukti_path),
                'lsp_penerima' => $kp->sertifikat_lsp_penerima,

                'catatan' => $kp->sertifikat_catatan,
            ],
        ]);
    }

    public function simpan(Request $request, DokumentasiCompressionService $compressor): RedirectResponse
    {
        $kpId = $request->session()->get(self::SESSION_KP_KEY);
        if (! $kpId) {
            return redirect()->route('pemberdayaan.sertifikat.login');
        }

        $kp = KelasPeserta::with(['peserta', 'kelas'])->find($kpId);
        if (! $kp || ! $kp->peserta) {
            return redirect()->route('pemberdayaan.sertifikat.login');
        }

        $validated = $request->validate([
            'ambil_penyelenggara' => 'nullable|boolean',
            'ambil_lsp' => 'nullable|boolean',
            'nama_penerima' => 'required|string|max:180',
            'bukti_foto' => 'required|file|mimes:jpg,jpeg,png,webp,pdf|max:15360',
            'catatan' => 'nullable|string|max:500',
        ], [
            'bukti_foto.required' => 'Foto bukti pengambilan sertifikat wajib diupload.',
        ]);

        $ambilPenyelenggara = (bool) ($validated['ambil_penyelenggara'] ?? false);
        $ambilLsp = (bool) ($validated['ambil_lsp'] ?? false);

        if (! $ambilPenyelenggara && ! $ambilLsp) {
            return back()->withErrors([
                'ambil_penyelenggara' => 'Pilih minimal satu jenis sertifikat yang sedang Anda ambil.',
            ]);
        }

        $disk = Storage::disk('public');
        $compressed = $compressor->storeAndCompress(
            $request->file('bukti_foto'),
            $kp->kelas_id,
            'kelas-bukti-sertifikat'
        );

        if ($compressed['storage_encoding'] === 'gzip') {
            if ($disk->exists($compressed['file_path'])) {
                $disk->delete($compressed['file_path']);
            }
            $savedPath = $request->file('bukti_foto')->store("pemberdayaan/dokumentasi/kelas-bukti-sertifikat/kegiatan-{$kp->kelas_id}", 'public');
        } else {
            $savedPath = $compressed['file_path'];
        }

        $update = [];
        $takenLabels = [];

        if ($ambilPenyelenggara) {
            $update['sertifikat_penyelenggara_ready'] = true;
            $update['sertifikat_penyelenggara_diambil_at'] = now();
            $update['sertifikat_penyelenggara_penerima'] = $validated['nama_penerima'];
            $update['sertifikat_penyelenggara_bukti_path'] = $savedPath;
            $takenLabels[] = 'Sertifikat Penyelenggara';
        }

        if ($ambilLsp) {
            // Jika keduanya diambil bersamaan dalam 1 bukti foto, salin file bukti agar path masing-masing independen saat diganti/dihapus
            $lspPath = $savedPath;
            if ($ambilPenyelenggara && $disk->exists($savedPath)) {
                $ext = pathinfo($savedPath, PATHINFO_EXTENSION) ?: 'webp';
                $copyPath = dirname($savedPath).'/lsp-'.basename($savedPath, '.'.$ext).'.'.$ext;
                $disk->copy($savedPath, $copyPath);
                $lspPath = $copyPath;
            }
            $update['sertifikat_lsp_ready'] = true;
            $update['sertifikat_lsp_diambil_at'] = now();
            $update['sertifikat_lsp_penerima'] = $validated['nama_penerima'];
            $update['sertifikat_lsp_bukti_path'] = $lspPath;
            $takenLabels[] = 'Sertifikat LSP';
        }

        if (! empty($validated['catatan'])) {
            $update['sertifikat_catatan'] = $validated['catatan'];
        }

        $kp->update($update);

        $labelJoined = implode(' & ', $takenLabels);
        KelasLog::create([
            'kelas_id' => $kp->kelas_id,
            'peserta_id' => $kp->peserta_id,
            'aksi' => 'konfirmasi_ambil_sertifikat',
            'deskripsi' => "Peserta '{$kp->peserta->nama}' mengonfirmasi pengambilan {$labelJoined} (Penerima: {$validated['nama_penerima']}) disertai foto bukti pengambilan.",
            'alasan' => $validated['catatan'] ?? null,
        ]);

        return back()->with('success', "Konfirmasi pengambilan {$labelJoined} beserta bukti foto berhasil disimpan!");
    }

    public function keluar(Request $request): RedirectResponse
    {
        $request->session()->forget([self::SESSION_KP_KEY, self::SESSION_NIK_KEY]);

        return redirect()
            ->route('pemberdayaan.sertifikat.login')
            ->with('success', 'Anda telah keluar dari halaman Konfirmasi Sertifikat.');
    }
}
