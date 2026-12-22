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

class PortalDaftarUlangController extends Controller
{
    private const SESSION_KP_KEY = 'pemberdayaan_daftar_ulang_kp_id';

    private const SESSION_NIK_KEY = 'pemberdayaan_daftar_ulang_nik';

    /**
     * Halaman Login Daftar Ulang Peserta (NIK + 3 Angka Terakhir Nomor HP Terdaftar).
     */
    public function showLogin(Request $request): Response|RedirectResponse
    {
        if ($request->session()->has(self::SESSION_KP_KEY)) {
            $existing = KelasPeserta::find($request->session()->get(self::SESSION_KP_KEY));
            if ($existing) {
                return redirect()->route('pemberdayaan.daftar-ulang.formulir');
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
                    'kejuruan' => $kelas->kejuruan,
                    'batch' => $kelas->batch,
                ];
            }
        }

        return Inertia::render('Pemberdayaan::DaftarUlang/Login', [
            'kelasInfo' => $kelasInfo,
        ]);
    }

    /**
     * Proses Login Daftar Ulang dengan NIK & 3 digit terakhir No HP terdaftar.
     */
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
        $throttleKey = 'daftar-ulang:'.$request->ip().':'.$digitsNik;

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            return back()->withErrors([
                'hp_suffix' => "Terlalu banyak percobaan gagal. Silakan coba lagi dalam {$seconds} detik.",
            ]);
        }

        $candidates = KelasPeserta::query()
            ->whereIn('status', ['aktif', 'cadangan'])
            ->when(! empty($validated['kelas_id']), fn ($q) => $q->where('kelas_id', (int) $validated['kelas_id']))
            ->whereHas('peserta', function ($q) use ($rawNik, $digitsNik) {
                $q->where('nik', $rawNik)
                    ->orWhere('nik', $digitsNik);
            })
            ->with(['peserta', 'kelas'])
            ->orderByRaw("CASE status WHEN 'aktif' THEN 1 ELSE 2 END")
            ->orderByDesc('id')
            ->get();

        if ($candidates->isEmpty()) {
            RateLimiter::hit($throttleKey, 60);

            return back()->withErrors([
                'nik' => 'NIK tidak ditemukan pada daftar peserta Kelas Pelatihan. Pastikan NIK sudah benar dan Anda telah ditetapkan di kelas.',
            ]);
        }

        $hasValidPhoneInDb = false;
        $matchedKp = null;

        foreach ($candidates as $kp) {
            $hpDigits = preg_replace('/\D+/', '', (string) ($kp->peserta?->no_hp ?? '')) ?: '';
            if (strlen($hpDigits) >= 3) {
                $hasValidPhoneInDb = true;
                if (substr($hpDigits, -3) === $validated['hp_suffix']) {
                    $matchedKp = $kp;
                    break;
                }
            }
        }

        if (! $hasValidPhoneInDb) {
            return back()->withErrors([
                'hp_suffix' => 'Nomor HP Anda belum tercatat lengkap di sistem. Silakan hubungi panitia Bidang Pemberdayaan.',
            ]);
        }

        if (! $matchedKp) {
            RateLimiter::hit($throttleKey, 60);

            return back()->withErrors([
                'hp_suffix' => '3 angka terakhir nomor HP tidak sesuai dengan nomor HP yang terdaftar saat seleksi.',
            ]);
        }

        RateLimiter::clear($throttleKey);

        $request->session()->put(self::SESSION_KP_KEY, $matchedKp->id);
        $request->session()->put(self::SESSION_NIK_KEY, (string) $matchedKp->peserta?->nik);

        return redirect()->route('pemberdayaan.daftar-ulang.formulir');
    }

    /**
     * Halaman Formulir Daftar Ulang Peserta (Biodata, Rekening, Upload + Pelurus Foto KTP/KK/Ijazah/Buku Rek).
     */
    public function formulir(Request $request): Response|RedirectResponse
    {
        $kpId = $request->session()->get(self::SESSION_KP_KEY);
        $sessionNik = (string) $request->session()->get(self::SESSION_NIK_KEY, '');

        if (! $kpId) {
            return redirect()->route('pemberdayaan.daftar-ulang.login');
        }

        // Jika peserta terdaftar di lebih dari 1 kelas dan memilih kelas lain milik NIK yang sama
        if ($request->filled('kp_id') && $sessionNik !== '') {
            $switchKp = KelasPeserta::query()
                ->whereIn('status', ['aktif', 'cadangan'])
                ->whereHas('peserta', fn ($q) => $q->where('nik', $sessionNik))
                ->find((int) $request->query('kp_id'));

            if ($switchKp) {
                $kpId = $switchKp->id;
                $request->session()->put(self::SESSION_KP_KEY, $kpId);
            }
        }

        $kp = KelasPeserta::with([
            'peserta',
            'kelas:id,nama_kelas,program_pelatihan,kejuruan,batch,tanggal_mulai,tanggal_selesai,instruktur,status',
        ])->find($kpId);

        if (! $kp || ! $kp->peserta || ! $kp->kelas) {
            $request->session()->forget([self::SESSION_KP_KEY, self::SESSION_NIK_KEY]);

            return redirect()->route('pemberdayaan.daftar-ulang.login');
        }

        $siblingClasses = [];
        if ($sessionNik !== '') {
            $siblingClasses = KelasPeserta::query()
                ->whereIn('status', ['aktif', 'cadangan'])
                ->whereHas('peserta', fn ($q) => $q->where('nik', $sessionNik))
                ->with('kelas:id,nama_kelas,program_pelatihan,batch')
                ->orderByDesc('id')
                ->get()
                ->map(fn (KelasPeserta $item) => [
                    'kp_id' => $item->id,
                    'program_pelatihan' => $item->kelas?->program_pelatihan,
                    'batch' => $item->kelas?->batch,
                    'status_peserta' => $item->status,
                    'status_daftar_ulang' => $item->status_daftar_ulang,
                ]);
        }

        $url = fn (?string $p) => $p ? asset('storage/'.$p) : null;

        return Inertia::render('Pemberdayaan::DaftarUlang/Formulir', [
            'kelas' => $kp->kelas,
            'pesertaData' => [
                'kp_id' => $kp->id,
                'status_peserta' => $kp->status,
                'status_daftar_ulang' => $kp->status_daftar_ulang,
                'catatan_verifikasi' => $kp->catatan_verifikasi,
                'verified_at' => $kp->verified_at?->toIso8601String(),
                'nama' => $kp->peserta->nama,
                'nik' => $kp->peserta->nik,
                'no_hp' => $kp->peserta->no_hp,
                'email' => $kp->peserta->email,
                'gender' => $kp->peserta->gender ?: 'L',
                'alamat' => $kp->peserta->alamat,
                'tempat_lahir' => $kp->tempat_lahir,
                'tanggal_lahir' => $kp->tanggal_lahir?->format('Y-m-d'),
                'pendidikan_terakhir' => $kp->pendidikan_terakhir,
                'ukuran_baju' => $kp->ukuran_baju,
                'nama_bank' => $kp->nama_bank,
                'nomor_rekening' => $kp->nomor_rekening,
                'nama_pemilik_rekening' => $kp->nama_pemilik_rekening ?: $kp->peserta->nama,
                'foto_ktp_url' => $url($kp->foto_ktp_path),
                'foto_kk_url' => $url($kp->foto_kk_path),
                'foto_ijazah_url' => $url($kp->foto_ijazah_path),
                'foto_buku_rekening_url' => $url($kp->foto_buku_rekening_path),
            ],
            'siblingClasses' => $siblingClasses,
        ]);
    }

    /**
     * Simpan data daftar ulang mandiri dari peserta.
     */
    public function simpan(Request $request, DokumentasiCompressionService $compressor): RedirectResponse
    {
        $kpId = $request->session()->get(self::SESSION_KP_KEY);
        if (! $kpId) {
            return redirect()->route('pemberdayaan.daftar-ulang.login');
        }

        $kp = KelasPeserta::with(['peserta', 'kelas'])->find($kpId);
        if (! $kp || ! $kp->peserta || ! $kp->kelas) {
            return redirect()->route('pemberdayaan.daftar-ulang.login');
        }

        if ($kp->status_daftar_ulang === 'terverifikasi') {
            return back()->with('error', 'Data daftar ulang Anda sudah diverifikasi oleh panitia dan terkunci.');
        }

        $validated = $request->validate([
            'nama' => 'required|string|max:255',
            'tempat_lahir' => 'required|string|max:120',
            'tanggal_lahir' => 'required|date',
            'gender' => 'required|in:L,P',
            'pendidikan_terakhir' => 'required|string|max:100',
            'ukuran_baju' => 'nullable|string|max:20',
            'no_hp' => 'required|string|max:40',
            'email' => 'nullable|email|max:180',
            'alamat' => 'required|string|max:1000',
            'nama_bank' => 'required|string|max:100',
            'nomor_rekening' => 'required|string|max:80',
            'nama_pemilik_rekening' => 'required|string|max:180',
            'foto_ktp' => ($kp->foto_ktp_path ? 'nullable' : 'required').'|file|mimes:jpg,jpeg,png,webp,pdf|max:15360',
            'foto_kk' => ($kp->foto_kk_path ? 'nullable' : 'required').'|file|mimes:jpg,jpeg,png,webp,pdf|max:15360',
            'foto_ijazah' => 'nullable|file|mimes:jpg,jpeg,png,webp,pdf|max:15360',
            'foto_buku_rekening' => ($kp->foto_buku_rekening_path ? 'nullable' : 'required').'|file|mimes:jpg,jpeg,png,webp,pdf|max:15360',
        ], [
            'foto_ktp.required' => 'Foto / Scan KTP wajib diupload.',
            'foto_kk.required' => 'Foto / Scan Kartu Keluarga (KK) wajib diupload.',
            'foto_buku_rekening.required' => 'Foto / Scan Buku Rekening wajib diupload (terlihat bank, nama, & nomor rekening).',
        ]);

        // Pastikan nomor HP yang diupdate masih memiliki minimal 3 angka agar tetap valid untuk login berikutnya
        $newHpDigits = preg_replace('/\D+/', '', $validated['no_hp']) ?: '';
        if (strlen($newHpDigits) < 8) {
            return back()->withErrors([
                'no_hp' => 'Masukkan nomor HP aktif yang valid (minimal 8 digit angka).',
            ]);
        }

        $kp->peserta->update([
            'nama' => $validated['nama'],
            'no_hp' => $validated['no_hp'],
            'email' => $validated['email'] ?? $kp->peserta->email,
            'gender' => $validated['gender'],
            'alamat' => $validated['alamat'],
        ]);

        $disk = Storage::disk('public');
        $kpUpdate = [
            'tempat_lahir' => $validated['tempat_lahir'],
            'tanggal_lahir' => $validated['tanggal_lahir'],
            'pendidikan_terakhir' => $validated['pendidikan_terakhir'],
            'ukuran_baju' => $validated['ukuran_baju'] ?? null,
            'nama_bank' => $validated['nama_bank'],
            'nomor_rekening' => $validated['nomor_rekening'],
            'nama_pemilik_rekening' => $validated['nama_pemilik_rekening'],
            'status_daftar_ulang' => 'menunggu_verifikasi',
        ];

        $fileFields = [
            'foto_ktp' => 'foto_ktp_path',
            'foto_kk' => 'foto_kk_path',
            'foto_ijazah' => 'foto_ijazah_path',
            'foto_buku_rekening' => 'foto_buku_rekening_path',
        ];

        foreach ($fileFields as $inputKey => $columnName) {
            if ($request->hasFile($inputKey)) {
                $oldPath = $kp->{$columnName};
                if ($oldPath && $disk->exists($oldPath)) {
                    $disk->delete($oldPath);
                }

                $compressed = $compressor->storeAndCompress(
                    $request->file($inputKey),
                    $kp->kelas_id,
                    'kelas-daftar-ulang'
                );

                if ($compressed['storage_encoding'] === 'gzip') {
                    if ($disk->exists($compressed['file_path'])) {
                        $disk->delete($compressed['file_path']);
                    }
                    $kpUpdate[$columnName] = $request->file($inputKey)->store("pemberdayaan/dokumentasi/kelas-daftar-ulang/kegiatan-{$kp->kelas_id}", 'public');
                } else {
                    $kpUpdate[$columnName] = $compressed['file_path'];
                }
            }
        }

        $kp->update($kpUpdate);

        KelasLog::create([
            'kelas_id' => $kp->kelas_id,
            'peserta_id' => $kp->peserta_id,
            'aksi' => 'daftar_ulang_mandiri',
            'deskripsi' => "Peserta '{$validated['nama']}' melengkapi data & berkas daftar ulang melalui Portal Daftar Ulang (Menunggu Verifikasi).",
            'user_id' => null,
        ]);

        return back()->with('success', 'Data daftar ulang & berkas Anda berhasil disimpan! Panitia akan segera memverifikasi kelengkapan data Anda.');
    }

    /**
     * Keluar dari sesi Portal Daftar Ulang Peserta.
     */
    public function keluar(Request $request): RedirectResponse
    {
        $request->session()->forget([self::SESSION_KP_KEY, self::SESSION_NIK_KEY]);

        return redirect()
            ->route('pemberdayaan.daftar-ulang.login')
            ->with('success', 'Anda telah keluar dari halaman Daftar Ulang.');
    }
}
