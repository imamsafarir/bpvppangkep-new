<?php

namespace Modules\Pemberdayaan\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Pemberdayaan\Models\JawabanUjian;
use Modules\Pemberdayaan\Models\KegiatanSeleksi;
use Modules\Pemberdayaan\Models\PesertaSeleksi;
use Modules\Pemberdayaan\Models\SesiUjian;
use Modules\Pemberdayaan\Models\SoalUjian;

class PortalUjianController extends Controller
{
    public function showLogin(): Response
    {
        return Inertia::render('Pemberdayaan::Ujian/Login');
    }

    public function masuk(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'identifier' => 'required|string|max:120',
            'token' => 'required|string|max:20',
        ]);

        $token = strtoupper(trim($validated['token']));
        $identifier = trim($validated['identifier']);

        $kegiatan = KegiatanSeleksi::query()
            ->where('ujian_token', $token)
            ->where('enable_ujian', true)
            ->where('status', 'aktif')
            ->first();

        if (! $kegiatan) {
            return back()->withErrors([
                'token' => 'Kode token tidak valid atau ujian belum diaktifkan oleh panitia.',
            ]);
        }

        $peserta = PesertaSeleksi::query()
            ->where('kegiatan_id', $kegiatan->id)
            ->where(function ($q) use ($identifier) {
                $q->where('nik', $identifier)
                    ->orWhere('nomor_antrian', strtoupper($identifier))
                    ->orWhere('email', strtolower($identifier));
            })
            ->first();

        if (! $peserta) {
            return back()->withErrors([
                'identifier' => 'Data peserta tidak ditemukan pada kegiatan ujian ini. Periksa kembali NIK / No Antrian / Email Anda.',
            ]);
        }

        $sesi = SesiUjian::query()
            ->where('kegiatan_id', $kegiatan->id)
            ->where('peserta_id', $peserta->id)
            ->first();

        if ($sesi && $sesi->status === 'selesai') {
            return back()->withErrors([
                'identifier' => 'Anda sudah menyelesaikan ujian pada kegiatan ini.',
            ]);
        }

        $sessionKey = Str::random(40);

        if (! $sesi) {
            $soalIds = SoalUjian::query()
                ->where('kegiatan_id', $kegiatan->id)
                ->where('is_active', true)
                ->orderBy('urutan')
                ->orderBy('id')
                ->pluck('id')
                ->all();

            if (empty($soalIds)) {
                return back()->withErrors([
                    'token' => 'Soal ujian belum tersedia. Hubungi panitia.',
                ]);
            }

            if ($kegiatan->acak_soal) {
                shuffle($soalIds);
            }

            $sesi = SesiUjian::create([
                'kegiatan_id' => $kegiatan->id,
                'peserta_id' => $peserta->id,
                'status' => 'berlangsung',
                'remaining_seconds' => $kegiatan->durasi_ujian_menit * 60,
                'session_key' => $sessionKey,
                'question_order' => $soalIds,
                'started_at' => now(),
                'last_heartbeat_at' => now(),
            ]);
        } else {
            // Resuming a paused/locked/interrupted session using valid active token
            $sesi->update([
                'status' => 'berlangsung',
                'session_key' => $sessionKey,
                'last_heartbeat_at' => now(),
            ]);
        }

        $request->session()->put('pemberdayaan_sesi_id', $sesi->id);
        $request->session()->put('pemberdayaan_session_key', $sessionKey);

        return redirect()->route('pemberdayaan.ujian.ruang');
    }

    public function ruang(Request $request): Response|RedirectResponse
    {
        $sesi = $this->resolveActiveSession($request);
        if (! $sesi) {
            return redirect()->route('pemberdayaan.ujian.login')
                ->with('error', 'Sesi ujian tidak ditemukan atau dibuka di perangkat lain. Silakan masuk kembali dengan Kode Token.');
        }

        if ($sesi->status === 'selesai') {
            $request->session()->forget(['pemberdayaan_sesi_id', 'pemberdayaan_session_key']);

            return redirect()->route('pemberdayaan.ujian.login')
                ->with('success', 'Ujian Anda telah selesai dan tersimpan.');
        }

        // Power outage / closed browser detection: if last heartbeat was > 25s ago, pause & require token to resume!
        if ($sesi->status === 'berlangsung' && $sesi->last_heartbeat_at && $sesi->last_heartbeat_at->diffInSeconds(now()) > 25) {
            $sesi->update(['status' => 'paused']);
        }

        $kegiatan = $sesi->kegiatan;
        $order = is_array($sesi->question_order) ? $sesi->question_order : [];

        $soalCollection = SoalUjian::query()
            ->where('kegiatan_id', $kegiatan->id)
            ->where('is_active', true)
            ->get()
            ->keyBy('id');

        $orderedSoal = [];
        foreach ($order as $soalId) {
            if ($soalCollection->has($soalId)) {
                $orderedSoal[] = $this->serializeSoalForParticipant($soalCollection->get($soalId));
            }
        }
        // Fallback if any new question was added
        if (empty($orderedSoal)) {
            foreach ($soalCollection as $s) {
                $orderedSoal[] = $this->serializeSoalForParticipant($s);
            }
        }

        $jawabanMap = JawabanUjian::query()
            ->where('sesi_ujian_id', $sesi->id)
            ->get()
            ->keyBy('soal_id')
            ->map(fn (JawabanUjian $j) => [
                'jawaban_pg' => $j->jawaban_pg,
                'jawaban_essay' => $j->jawaban_essay,
            ]);

        return Inertia::render('Pemberdayaan::Ujian/RuangUjian', [
            'kegiatan' => [
                'id' => $kegiatan->id,
                'nama_kegiatan' => $kegiatan->nama_kegiatan,
                'max_pelanggaran' => $kegiatan->max_pelanggaran,
            ],
            'peserta' => [
                'nama' => $sesi->peserta->nama,
                'nomor_antrian' => $sesi->peserta->nomor_antrian,
                'nik' => $sesi->peserta->nik,
            ],
            'sesi' => [
                'id' => $sesi->id,
                'status' => $sesi->status,
                'remaining_seconds' => $sesi->remaining_seconds,
                'violation_count' => $sesi->violation_count,
            ],
            'soalList' => $orderedSoal,
            'jawabanAwal' => $jawabanMap,
        ]);
    }

    public function heartbeat(Request $request): JsonResponse
    {
        $sesi = $this->resolveActiveSession($request);
        if (! $sesi) {
            return response()->json(['status' => 'kicked'], 401);
        }

        if ($sesi->status !== 'berlangsung') {
            return response()->json([
                'status' => $sesi->status,
                'remaining_seconds' => $sesi->remaining_seconds,
                'violation_count' => $sesi->violation_count,
            ]);
        }

        $now = now();
        $elapsed = $sesi->last_heartbeat_at ? (int) $sesi->last_heartbeat_at->diffInSeconds($now) : 0;

        // If connection/power dropped for > 25 seconds, freeze timer and require token resume!
        if ($elapsed > 25) {
            $sesi->update(['status' => 'paused']);

            return response()->json([
                'status' => 'paused',
                'remaining_seconds' => $sesi->remaining_seconds,
                'violation_count' => $sesi->violation_count,
            ]);
        }

        $deduct = min(max($elapsed, 0), 15);
        $remaining = max(0, $sesi->remaining_seconds - $deduct);

        $sesi->update([
            'remaining_seconds' => $remaining,
            'last_heartbeat_at' => $now,
        ]);

        if ($remaining <= 0) {
            $this->finalizeSession($sesi);

            return response()->json([
                'status' => 'selesai',
                'remaining_seconds' => 0,
                'violation_count' => $sesi->violation_count,
            ]);
        }

        return response()->json([
            'status' => 'berlangsung',
            'remaining_seconds' => $remaining,
            'violation_count' => $sesi->violation_count,
        ]);
    }

    public function jawab(Request $request): JsonResponse
    {
        $sesi = $this->resolveActiveSession($request);
        if (! $sesi || $sesi->status !== 'berlangsung') {
            return response()->json(['ok' => false, 'status' => $sesi?->status ?? 'kicked'], 403);
        }

        $validated = $request->validate([
            'soal_id' => 'required|integer|exists:pemberdayaan_soal_ujian,id',
            'jawaban_pg' => 'nullable|in:A,B,C,D',
            'jawaban_essay' => 'nullable|string|max:10000',
        ]);

        $soal = SoalUjian::where('kegiatan_id', $sesi->kegiatan_id)->findOrFail($validated['soal_id']);

        JawabanUjian::updateOrCreate(
            [
                'sesi_ujian_id' => $sesi->id,
                'soal_id' => $soal->id,
            ],
            [
                'jawaban_pg' => $soal->tipe === 'pg' ? ($validated['jawaban_pg'] ?? null) : null,
                'jawaban_essay' => $soal->tipe === 'essay' ? ($validated['jawaban_essay'] ?? null) : null,
            ]
        );

        return response()->json(['ok' => true, 'saved_at' => now()->format('H:i:s')]);
    }

    public function pelanggaran(Request $request): JsonResponse
    {
        $sesi = $this->resolveActiveSession($request);
        if (! $sesi || $sesi->status !== 'berlangsung') {
            return response()->json(['status' => $sesi?->status ?? 'kicked']);
        }

        $validated = $request->validate([
            'type' => 'required|string|max:50',
        ]);

        $log = is_array($sesi->violation_log) ? $sesi->violation_log : [];
        $log[] = [
            'type' => $validated['type'],
            'at' => now()->toDateTimeString(),
        ];

        $newCount = $sesi->violation_count + 1;
        $maxViolations = $sesi->kegiatan->max_pelanggaran ?? 3;
        $newStatus = $newCount >= $maxViolations ? 'locked' : 'berlangsung';

        $sesi->update([
            'violation_count' => $newCount,
            'violation_log' => $log,
            'status' => $newStatus,
        ]);

        return response()->json([
            'status' => $newStatus,
            'violation_count' => $newCount,
            'max_pelanggaran' => $maxViolations,
        ]);
    }

    public function resume(Request $request): JsonResponse
    {
        $sesi = $this->resolveActiveSession($request);
        if (! $sesi) {
            return response()->json(['ok' => false, 'message' => 'Sesi tidak valid.'], 401);
        }

        $validated = $request->validate([
            'token' => 'required|string|max:20',
        ]);

        $inputToken = strtoupper(trim($validated['token']));
        $activeToken = strtoupper(trim((string) $sesi->kegiatan->ujian_token));

        if ($activeToken === '' || $inputToken !== $activeToken) {
            return response()->json([
                'ok' => false,
                'message' => 'Kode token salah. Minta Kode Token terbaru dari pengawas.',
            ], 422);
        }

        $sesi->update([
            'status' => 'berlangsung',
            'last_heartbeat_at' => now(),
        ]);

        return response()->json([
            'ok' => true,
            'status' => 'berlangsung',
            'remaining_seconds' => $sesi->remaining_seconds,
        ]);
    }

    public function selesai(Request $request): RedirectResponse
    {
        $sesi = $this->resolveActiveSession($request);
        if ($sesi && $sesi->status !== 'selesai') {
            $this->finalizeSession($sesi);
        }

        $request->session()->forget(['pemberdayaan_sesi_id', 'pemberdayaan_session_key']);

        return redirect()->route('pemberdayaan.ujian.login')
            ->with('success', 'Terima kasih! Jawaban ujian Anda telah berhasil dikumpulkan.');
    }

    protected function resolveActiveSession(Request $request): ?SesiUjian
    {
        $sesiId = $request->session()->get('pemberdayaan_sesi_id');
        $sessionKey = $request->session()->get('pemberdayaan_session_key');

        if (! $sesiId || ! $sessionKey) {
            return null;
        }

        $sesi = SesiUjian::with(['kegiatan', 'peserta'])->find($sesiId);
        if (! $sesi || $sesi->session_key !== $sessionKey) {
            return null;
        }

        return $sesi;
    }

    protected function finalizeSession(SesiUjian $sesi): void
    {
        $jawabanList = JawabanUjian::with('soal')->where('sesi_ujian_id', $sesi->id)->get();
        $skorPg = 0.0;

        foreach ($jawabanList as $j) {
            if ($j->soal && $j->soal->tipe === 'pg') {
                $benar = $j->jawaban_pg && strtoupper($j->jawaban_pg) === strtoupper((string) $j->soal->kunci_jawaban);
                $nilai = $benar ? (float) $j->soal->bobot : 0.0;
                $j->update(['skor' => $nilai]);
                $skorPg += $nilai;
            }
        }

        $sesi->update([
            'status' => 'selesai',
            'skor_pg' => round($skorPg, 2),
            'total_skor_ujian' => round($skorPg + (float) $sesi->skor_essay, 2),
            'finished_at' => now(),
        ]);
    }

    /**
     * Never leak kunci_jawaban to participant frontend!
     *
     * @return array<string, mixed>
     */
    protected function serializeSoalForParticipant(SoalUjian $soal): array
    {
        $imgUrl = fn (?string $path) => $path ? asset('storage/'.$path) : null;

        return [
            'id' => $soal->id,
            'tipe' => $soal->tipe,
            'pertanyaan' => $soal->pertanyaan,
            'gambar_pertanyaan' => $imgUrl($soal->gambar_pertanyaan),
            'opsi_a' => $soal->opsi_a,
            'gambar_a' => $imgUrl($soal->gambar_a),
            'opsi_b' => $soal->opsi_b,
            'gambar_b' => $imgUrl($soal->gambar_b),
            'opsi_c' => $soal->opsi_c,
            'gambar_c' => $imgUrl($soal->gambar_c),
            'opsi_d' => $soal->opsi_d,
            'gambar_d' => $imgUrl($soal->gambar_d),
            'bobot' => $soal->bobot,
        ];
    }
}
