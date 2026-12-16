<?php

namespace Modules\Pemberdayaan\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Pemberdayaan\Models\MejaSeleksi;
use Modules\Pemberdayaan\Models\NilaiSeleksi;
use Modules\Pemberdayaan\Models\PertanyaanSeleksi;
use Modules\Pemberdayaan\Models\PesertaSeleksi;

class TimSeleksiController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();

        $myMeja = MejaSeleksi::query()
            ->where('user_id', $user->id)
            ->orderByDesc('is_active')
            ->orderBy('id')
            ->get();

        $activeMeja = $myMeja->firstWhere('is_active', true) ?? $myMeja->first();

        $pesertaDiMeja = $activeMeja
            ? PesertaSeleksi::query()
                ->with('nilai')
                ->where('meja_id', $activeMeja->id)
                ->whereIn('status', ['dipanggil', 'sedang_seleksi'])
                ->orderBy('dipanggil_at')
                ->get()
            : collect();

        $antrianMenunggu = PesertaSeleksi::query()
            ->where('status', 'menunggu')
            ->orderBy('id')
            ->limit(50)
            ->get();

        $riwayatSelesai = PesertaSeleksi::query()
            ->where('penilai_id', $user->id)
            ->where('status', 'selesai')
            ->orderByDesc('selesai_at')
            ->limit(20)
            ->get();

        $pertanyaan = PertanyaanSeleksi::query()
            ->where('is_active', true)
            ->orderBy('urutan')
            ->orderBy('id')
            ->get();

        $totalMaxScore = (int) $pertanyaan->sum('max_score');

        return Inertia::render('Pemberdayaan::TimSeleksi/Dashboard', [
            'myMeja' => $myMeja,
            'activeMeja' => $activeMeja,
            'pesertaDiMeja' => $pesertaDiMeja,
            'antrianMenunggu' => $antrianMenunggu,
            'riwayatSelesai' => $riwayatSelesai,
            'pertanyaan' => $pertanyaan,
            'totalMaxScore' => $totalMaxScore,
            'liveTvUrl' => route('pemberdayaan.live-tv'),
        ]);
    }

    public function storeMeja(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'nama_meja' => 'required|string|max:100',
            'lokasi' => 'required|string|max:255',
        ]);

        // Deactivate previous desks of this user so the new one is active
        MejaSeleksi::where('user_id', $request->user()->id)->update(['is_active' => false]);

        MejaSeleksi::create([
            'user_id' => $request->user()->id,
            'nama_meja' => $validated['nama_meja'],
            'lokasi' => $validated['lokasi'],
            'is_active' => true,
        ]);

        return back()->with('success', 'Meja seleksi berhasil dibuat dan diaktifkan.');
    }

    public function updateMeja(Request $request, MejaSeleksi $meja): RedirectResponse
    {
        abort_unless($meja->user_id === $request->user()->id || $request->user()->hasRole(['super_admin', 'admin_pemberdayaan']), 403);

        $validated = $request->validate([
            'nama_meja' => 'required|string|max:100',
            'lokasi' => 'required|string|max:255',
            'is_active' => 'boolean',
        ]);

        if (! empty($validated['is_active'])) {
            MejaSeleksi::where('user_id', $meja->user_id)->where('id', '!=', $meja->id)->update(['is_active' => false]);
        }

        $meja->update($validated);

        return back()->with('success', 'Pengaturan meja seleksi berhasil diperbarui.');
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
        $pertanyaanAktif = PertanyaanSeleksi::where('is_active', true)->get()->keyBy('id');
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
}
