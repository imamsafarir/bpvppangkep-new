<?php

namespace Modules\Pemberdayaan\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Pemberdayaan\Models\KegiatanSeleksi;
use Modules\Pemberdayaan\Models\MejaSeleksi;
use Modules\Pemberdayaan\Models\NilaiSeleksi;
use Modules\Pemberdayaan\Models\PertanyaanSeleksi;
use Modules\Pemberdayaan\Models\PesertaSeleksi;

class TimSeleksiController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();

        // Active desk owned by current officer (if they have entered a kegiatan)
        $activeMeja = MejaSeleksi::query()
            ->with('kegiatan')
            ->where('user_id', $user->id)
            ->where('is_active', true)
            ->orderByDesc('id')
            ->first();

        $activeKegiatan = $activeMeja?->kegiatan;

        // Available Kegiatan Seleksi cards for picker screen
        $kegiatanList = KegiatanSeleksi::query()
            ->where('status', 'aktif')
            ->withCount([
                'peserta as menunggu_count' => fn ($q) => $q->where('status', 'menunggu'),
                'peserta as total_peserta_count',
            ])
            ->orderByDesc('tanggal_seleksi')
            ->orderByDesc('id')
            ->get()
            ->map(function (KegiatanSeleksi $k) {
                $activeDesks = MejaSeleksi::query()
                    ->where('kegiatan_id', $k->id)
                    ->where('is_active', true)
                    ->pluck('nomor_meja')
                    ->filter()
                    ->map(fn ($n) => (int) $n)
                    ->all();

                return [
                    'id' => $k->id,
                    'nama_kegiatan' => $k->nama_kegiatan,
                    'tanggal_seleksi' => $k->tanggal_seleksi?->format('Y-m-d'),
                    'tanggal_selesai' => $k->tanggal_selesai?->format('Y-m-d'),
                    'keterangan' => $k->keterangan,
                    'menunggu_count' => $k->menunggu_count,
                    'total_peserta_count' => $k->total_peserta_count,
                    'meja_aktif_count' => count($activeDesks),
                    'next_meja_number' => $this->findLowestAvailableNumber($activeDesks),
                ];
            });

        $pesertaDiMeja = $activeMeja && $activeKegiatan
            ? PesertaSeleksi::query()
                ->with('nilai')
                ->where('kegiatan_id', $activeKegiatan->id)
                ->where('meja_id', $activeMeja->id)
                ->whereIn('status', ['dipanggil', 'sedang_seleksi'])
                ->orderBy('dipanggil_at')
                ->get()
            : collect();

        $antrianMenunggu = $activeKegiatan
            ? PesertaSeleksi::query()
                ->where('kegiatan_id', $activeKegiatan->id)
                ->where('status', 'menunggu')
                ->orderBy('id')
                ->get()
            : collect();

        $kejuruanOptions = $activeKegiatan
            ? PesertaSeleksi::query()
                ->where('kegiatan_id', $activeKegiatan->id)
                ->where('status', 'menunggu')
                ->whereNotNull('kejuruan')
                ->where('kejuruan', '!=', '')
                ->distinct()
                ->orderBy('kejuruan')
                ->pluck('kejuruan')
                ->values()
            : collect();

        $riwayatSelesai = $activeKegiatan
            ? PesertaSeleksi::query()
                ->where('kegiatan_id', $activeKegiatan->id)
                ->where('penilai_id', $user->id)
                ->where('status', 'selesai')
                ->orderByDesc('selesai_at')
                ->limit(50)
                ->get()
            : collect();

        $pertanyaan = $activeKegiatan
            ? PertanyaanSeleksi::query()
                ->where('kegiatan_id', $activeKegiatan->id)
                ->where('is_active', true)
                ->orderBy('urutan')
                ->orderBy('id')
                ->get()
            : collect();

        $totalMaxScore = (int) $pertanyaan->sum('max_score');

        $lokasiSuggestions = MejaSeleksi::query()
            ->where('is_active', true)
            ->when($activeKegiatan, fn ($q) => $q->where('kegiatan_id', $activeKegiatan->id))
            ->whereNotNull('lokasi')
            ->where('lokasi', '!=', '')
            ->distinct()
            ->orderBy('lokasi')
            ->pluck('lokasi')
            ->values();

        $mejaTerpakai = $activeKegiatan
            ? MejaSeleksi::query()
                ->with('user:id,name')
                ->where('kegiatan_id', $activeKegiatan->id)
                ->where('is_active', true)
                ->orderBy('nomor_meja')
                ->get(['id', 'user_id', 'nomor_meja', 'nama_meja', 'lokasi'])
            : collect();

        return Inertia::render('Pemberdayaan::TimSeleksi/Dashboard', [
            'kegiatanList' => $kegiatanList,
            'activeKegiatan' => $activeKegiatan,
            'activeMeja' => $activeMeja,
            'pesertaDiMeja' => $pesertaDiMeja,
            'antrianMenunggu' => $antrianMenunggu,
            'riwayatSelesai' => $riwayatSelesai,
            'pertanyaan' => $pertanyaan,
            'totalMaxScore' => $totalMaxScore,
            'lokasiSuggestions' => $lokasiSuggestions,
            'mejaTerpakai' => $mejaTerpakai,
            'kejuruanOptions' => $kejuruanOptions,
            'liveTvUrl' => route('pemberdayaan.live-tv', $activeKegiatan ? ['kegiatan_id' => $activeKegiatan->id] : []),
        ]);
    }

    /**
     * Officer selects a Kegiatan Seleksi card -> automatically assigned the lowest available desk number (1, 2, 3...).
     */
    public function masukKegiatan(Request $request, KegiatanSeleksi $kegiatan): RedirectResponse
    {
        $validated = $request->validate([
            'lokasi' => 'required|string|max:255',
        ]);

        $user = $request->user();

        $meja = DB::transaction(function () use ($kegiatan, $user, $validated) {
            // Deactivate any previous active desks of this officer first
            MejaSeleksi::where('user_id', $user->id)
                ->where('is_active', true)
                ->update(['is_active' => false]);

            // Lock active desks in this kegiatan so concurrent logins never collide
            $usedNumbers = MejaSeleksi::query()
                ->where('kegiatan_id', $kegiatan->id)
                ->where('is_active', true)
                ->lockForUpdate()
                ->pluck('nomor_meja')
                ->filter()
                ->map(fn ($n) => (int) $n)
                ->all();

            $lowestNumber = $this->findLowestAvailableNumber($usedNumbers);

            return MejaSeleksi::create([
                'kegiatan_id' => $kegiatan->id,
                'user_id' => $user->id,
                'nomor_meja' => $lowestNumber,
                'nama_meja' => 'Meja '.$lowestNumber,
                'lokasi' => trim($validated['lokasi']),
                'is_active' => true,
            ]);
        });

        return back()->with('success', "Anda masuk ke {$kegiatan->nama_kegiatan} dan otomatis mendapatkan {$meja->nama_meja}.");
    }

    /**
     * Officer leaves their desk -> frees their desk number so the next officer can take the lowest available number.
     */
    public function keluarMeja(Request $request): RedirectResponse
    {
        $user = $request->user();

        $activeMejas = MejaSeleksi::query()
            ->where('user_id', $user->id)
            ->where('is_active', true)
            ->get();

        foreach ($activeMejas as $meja) {
            // Return any still-called (unfinished) participants at this desk back to waiting queue
            PesertaSeleksi::query()
                ->where('meja_id', $meja->id)
                ->whereIn('status', ['dipanggil', 'sedang_seleksi'])
                ->update([
                    'status' => 'menunggu',
                    'meja_id' => null,
                    'penilai_id' => null,
                    'dipanggil_at' => null,
                ]);

            $meja->update(['is_active' => false]);
        }

        return back()->with('success', 'Anda telah keluar dari meja seleksi. Nomor meja kini tersedia kembali untuk tim lain.');
    }

    /**
     * Update desk location without changing the auto-assigned desk number.
     */
    public function updateMeja(Request $request, MejaSeleksi $meja): RedirectResponse
    {
        abort_unless($meja->user_id === $request->user()->id || $request->user()->hasRole(['super_admin', 'admin_pemberdayaan']), 403);

        $validated = $request->validate([
            'lokasi' => 'required|string|max:255',
        ]);

        $meja->update([
            'lokasi' => trim($validated['lokasi']),
        ]);

        return back()->with('success', "Lokasi {$meja->nama_meja} berhasil diperbarui.");
    }

    /**
     * Accept / call 1 or more waiting participants to the interviewer's desk.
     */
    public function callPeserta(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'meja_id' => 'required|exists:pemberdayaan_meja_seleksi,id',
            'peserta_ids' => 'required|array|min:1',
            'peserta_ids.*' => 'integer|exists:pemberdayaan_peserta_seleksi,id',
        ]);

        $meja = MejaSeleksi::findOrFail($validated['meja_id']);
        abort_unless($meja->user_id === $request->user()->id || $request->user()->hasRole(['super_admin', 'admin_pemberdayaan']), 403);

        $updated = PesertaSeleksi::query()
            ->whereIn('id', $validated['peserta_ids'])
            ->where('status', 'menunggu')
            ->update([
                'status' => 'dipanggil',
                'meja_id' => $meja->id,
                'penilai_id' => $request->user()->id,
                'dipanggil_at' => now(),
            ]);

        return back()->with('success', "{$updated} peserta berhasil dipanggil ke {$meja->nama_meja}.");
    }

    /**
     * Save scores per question for a participant and complete their selection.
     */
    public function submitNilai(Request $request, PesertaSeleksi $peserta): RedirectResponse
    {
        $pertanyaanAktif = PertanyaanSeleksi::query()
            ->when($peserta->kegiatan_id, fn ($q) => $q->where('kegiatan_id', $peserta->kegiatan_id))
            ->where('is_active', true)
            ->get()
            ->keyBy('id');

        $totalMaxScore = (int) $pertanyaanAktif->sum('max_score');

        if ($totalMaxScore !== 100) {
            return back()->with('error', "Total bobot skor pertanyaan aktif saat ini {$totalMaxScore}/100. Admin harus menyetel total bobot pertanyaan tepat 100 sebelum penilaian dilakukan.");
        }

        $validated = $request->validate([
            'scores' => 'required|array|min:1',
            'scores.*.pertanyaan_id' => 'required|integer|exists:pemberdayaan_pertanyaan_seleksi,id',
            'scores.*.skor' => 'required|numeric|min:0',
            'scores.*.catatan' => 'nullable|string|max:1000',
            'catatan_seleksi' => 'nullable|string|max:2000',
        ]);

        $totalSkor = 0.0;

        foreach ($validated['scores'] as $item) {
            $q = $pertanyaanAktif->get($item['pertanyaan_id']);
            if (! $q) {
                continue;
            }

            $skor = min((float) $item['skor'], (float) $q->max_score);
            $totalSkor += $skor;

            NilaiSeleksi::updateOrCreate(
                [
                    'peserta_id' => $peserta->id,
                    'pertanyaan_id' => $q->id,
                ],
                [
                    'penilai_id' => $request->user()->id,
                    'skor' => $skor,
                    'catatan' => $item['catatan'] ?? null,
                ]
            );
        }

        $peserta->update([
            'status' => 'selesai',
            'penilai_id' => $request->user()->id,
            'total_skor' => round($totalSkor, 2),
            'catatan_seleksi' => $validated['catatan_seleksi'] ?? null,
            'selesai_at' => now(),
        ]);

        return back()->with('success', "Penilaian untuk {$peserta->nama} berhasil disimpan (Total Skor: ".round($totalSkor, 2).'/100).');
    }

    public function updateStatusPeserta(Request $request, PesertaSeleksi $peserta): RedirectResponse
    {
        $validated = $request->validate([
            'status' => 'required|in:menunggu,sedang_seleksi,tidak_hadir',
        ]);

        $updates = ['status' => $validated['status']];
        if ($validated['status'] === 'menunggu') {
            $updates['meja_id'] = null;
            $updates['penilai_id'] = null;
            $updates['dipanggil_at'] = null;
        }

        $peserta->update($updates);

        return back()->with('success', "Status {$peserta->nama} diperbarui.");
    }

    /**
     * Find the lowest unused positive integer (1, 2, 3...) for desk auto-assignment.
     *
     * @param  array<int, int>  $usedNumbers
     */
    protected function findLowestAvailableNumber(array $usedNumbers): int
    {
        $usedLookup = array_flip($usedNumbers);
        $num = 1;
        while (isset($usedLookup[$num])) {
            $num++;
        }

        return $num;
    }
}
