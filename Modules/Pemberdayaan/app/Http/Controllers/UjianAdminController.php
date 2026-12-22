<?php

namespace Modules\Pemberdayaan\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Modules\Pemberdayaan\Models\JawabanUjian;
use Modules\Pemberdayaan\Models\KegiatanSeleksi;
use Modules\Pemberdayaan\Models\SesiUjian;
use Modules\Pemberdayaan\Models\SoalUjian;

class UjianAdminController extends Controller
{
    public function updateSettings(Request $request, KegiatanSeleksi $kegiatan): RedirectResponse
    {
        $validated = $request->validate([
            'enable_wawancara' => 'boolean',
            'enable_ujian' => 'boolean',
            'durasi_ujian_menit' => 'required|integer|min:5|max:300',
            'acak_soal' => 'boolean',
            'max_pelanggaran' => 'required|integer|min:1|max:20',
        ]);

        $updates = [
            'enable_wawancara' => (bool) ($validated['enable_wawancara'] ?? true),
            'enable_ujian' => (bool) ($validated['enable_ujian'] ?? false),
            'durasi_ujian_menit' => (int) $validated['durasi_ujian_menit'],
            'acak_soal' => (bool) ($validated['acak_soal'] ?? false),
            'max_pelanggaran' => (int) $validated['max_pelanggaran'],
        ];

        // Auto-generate initial token when enabling CBT if none exists yet
        if ($updates['enable_ujian'] && empty($kegiatan->ujian_token)) {
            $updates['ujian_token'] = $this->makeToken();
            $updates['ujian_token_generated_at'] = now();
        }

        $kegiatan->update($updates);

        return back()->with('success', 'Pengaturan Ujian CBT berhasil diperbarui.');
    }

    public function generateToken(KegiatanSeleksi $kegiatan): RedirectResponse
    {
        $token = $this->makeToken();
        $kegiatan->update([
            'ujian_token' => $token,
            'ujian_token_generated_at' => now(),
        ]);

        return back()->with('success', "Token ujian baru berhasil digenerate: {$token}");
    }

    public function storeSoal(Request $request, KegiatanSeleksi $kegiatan): RedirectResponse
    {
        $validated = $request->validate([
            'tipe' => 'required|in:pg,essay',
            'pertanyaan' => 'required|string|max:5000',
            'gambar_pertanyaan' => 'nullable|image|max:4096',
            'opsi_a' => 'nullable|string|max:2000',
            'gambar_a' => 'nullable|image|max:4096',
            'opsi_b' => 'nullable|string|max:2000',
            'gambar_b' => 'nullable|image|max:4096',
            'opsi_c' => 'nullable|string|max:2000',
            'gambar_c' => 'nullable|image|max:4096',
            'opsi_d' => 'nullable|string|max:2000',
            'gambar_d' => 'nullable|image|max:4096',
            'kunci_jawaban' => 'nullable|in:A,B,C,D',
            'bobot' => 'required|integer|min:1|max:100',
        ]);

        if ($validated['tipe'] === 'pg' && empty($validated['kunci_jawaban'])) {
            return back()->with('error', 'Kunci jawaban (A/B/C/D) wajib dipilih untuk soal Pilihan Ganda.');
        }

        $currentTotal = (int) SoalUjian::where('kegiatan_id', $kegiatan->id)
            ->where('is_active', true)
            ->sum('bobot');

        if (($currentTotal + (int) $validated['bobot']) > 100) {
            $sisa = max(0, 100 - $currentTotal);

            return back()->with('error', "Total bobot soal ujian aktif tidak boleh melebihi 100. Sisa bobot: {$sisa}.");
        }

        $data = [
            'kegiatan_id' => $kegiatan->id,
            'tipe' => $validated['tipe'],
            'pertanyaan' => $validated['pertanyaan'],
            'opsi_a' => $validated['tipe'] === 'pg' ? ($validated['opsi_a'] ?? null) : null,
            'opsi_b' => $validated['tipe'] === 'pg' ? ($validated['opsi_b'] ?? null) : null,
            'opsi_c' => $validated['tipe'] === 'pg' ? ($validated['opsi_c'] ?? null) : null,
            'opsi_d' => $validated['tipe'] === 'pg' ? ($validated['opsi_d'] ?? null) : null,
            'kunci_jawaban' => $validated['tipe'] === 'pg' ? ($validated['kunci_jawaban'] ?? null) : null,
            'bobot' => (int) $validated['bobot'],
            'urutan' => ((int) SoalUjian::where('kegiatan_id', $kegiatan->id)->max('urutan')) + 1,
            'is_active' => true,
        ];

        foreach (['gambar_pertanyaan', 'gambar_a', 'gambar_b', 'gambar_c', 'gambar_d'] as $imgField) {
            if ($request->hasFile($imgField)) {
                $data[$imgField] = $request->file($imgField)->store('pemberdayaan/soal', 'public');
            }
        }

        SoalUjian::create($data);

        return back()->with('success', 'Soal ujian berhasil ditambahkan.');
    }

    public function updateSoal(Request $request, SoalUjian $soal): RedirectResponse
    {
        $validated = $request->validate([
            'tipe' => 'required|in:pg,essay',
            'pertanyaan' => 'required|string|max:5000',
            'gambar_pertanyaan' => 'nullable|image|max:4096',
            'opsi_a' => 'nullable|string|max:2000',
            'gambar_a' => 'nullable|image|max:4096',
            'opsi_b' => 'nullable|string|max:2000',
            'gambar_b' => 'nullable|image|max:4096',
            'opsi_c' => 'nullable|string|max:2000',
            'gambar_c' => 'nullable|image|max:4096',
            'opsi_d' => 'nullable|string|max:2000',
            'gambar_d' => 'nullable|image|max:4096',
            'kunci_jawaban' => 'nullable|in:A,B,C,D',
            'bobot' => 'required|integer|min:1|max:100',
        ]);

        if ($validated['tipe'] === 'pg' && empty($validated['kunci_jawaban'])) {
            return back()->with('error', 'Kunci jawaban (A/B/C/D) wajib dipilih untuk soal Pilihan Ganda.');
        }

        $otherTotal = (int) SoalUjian::where('kegiatan_id', $soal->kegiatan_id)
            ->where('is_active', true)
            ->where('id', '!=', $soal->id)
            ->sum('bobot');

        if (($otherTotal + (int) $validated['bobot']) > 100) {
            $sisa = max(0, 100 - $otherTotal);

            return back()->with('error', "Total bobot soal ujian aktif tidak boleh melebihi 100. Maksimal: {$sisa}.");
        }

        $data = [
            'tipe' => $validated['tipe'],
            'pertanyaan' => $validated['pertanyaan'],
            'opsi_a' => $validated['tipe'] === 'pg' ? ($validated['opsi_a'] ?? null) : null,
            'opsi_b' => $validated['tipe'] === 'pg' ? ($validated['opsi_b'] ?? null) : null,
            'opsi_c' => $validated['tipe'] === 'pg' ? ($validated['opsi_c'] ?? null) : null,
            'opsi_d' => $validated['tipe'] === 'pg' ? ($validated['opsi_d'] ?? null) : null,
            'kunci_jawaban' => $validated['tipe'] === 'pg' ? ($validated['kunci_jawaban'] ?? null) : null,
            'bobot' => (int) $validated['bobot'],
        ];

        foreach (['gambar_pertanyaan', 'gambar_a', 'gambar_b', 'gambar_c', 'gambar_d'] as $imgField) {
            if ($request->hasFile($imgField)) {
                if ($soal->{$imgField}) {
                    Storage::disk('public')->delete($soal->{$imgField});
                }
                $data[$imgField] = $request->file($imgField)->store('pemberdayaan/soal', 'public');
            }
        }

        $soal->update($data);

        return back()->with('success', 'Soal ujian berhasil diperbarui.');
    }

    public function destroySoal(SoalUjian $soal): RedirectResponse
    {
        foreach (['gambar_pertanyaan', 'gambar_a', 'gambar_b', 'gambar_c', 'gambar_d'] as $imgField) {
            if ($soal->{$imgField}) {
                Storage::disk('public')->delete($soal->{$imgField});
            }
        }

        $soal->delete();

        return back()->with('success', 'Soal ujian berhasil dihapus.');
    }

    public function gradeEssay(Request $request, SesiUjian $sesi): RedirectResponse
    {
        $validated = $request->validate([
            'grades' => 'required|array|min:1',
            'grades.*.jawaban_id' => 'required|integer|exists:pemberdayaan_jawaban_ujian,id',
            'grades.*.skor' => 'required|numeric|min:0',
            'grades.*.catatan_penilai' => 'nullable|string|max:1000',
        ]);

        foreach ($validated['grades'] as $g) {
            $jawaban = JawabanUjian::with('soal')->where('sesi_ujian_id', $sesi->id)->find($g['jawaban_id']);
            if (! $jawaban || ! $jawaban->soal || $jawaban->soal->tipe !== 'essay') {
                continue;
            }
            $capped = min((float) $g['skor'], (float) $jawaban->soal->bobot);
            $jawaban->update([
                'skor' => round($capped, 2),
                'catatan_penilai' => $g['catatan_penilai'] ?? null,
            ]);
        }

        $skorEssay = (float) JawabanUjian::query()
            ->where('sesi_ujian_id', $sesi->id)
            ->whereHas('soal', fn ($q) => $q->where('tipe', 'essay'))
            ->sum('skor');

        $sesi->update([
            'skor_essay' => round($skorEssay, 2),
            'total_skor_ujian' => round(((float) $sesi->skor_pg) + $skorEssay, 2),
        ]);

        return back()->with('success', 'Nilai essay berhasil disimpan.');
    }

    public function unlockSesi(SesiUjian $sesi): RedirectResponse
    {
        if ($sesi->status === 'selesai') {
            return back()->with('error', 'Sesi ujian yang sudah selesai tidak dapat dibuka kembali.');
        }

        $sesi->update([
            'status' => 'paused',
            'violation_count' => 0,
        ]);

        return back()->with('success', 'Kunci sesi peserta berhasil dibuka. Peserta dapat melanjutkan ujian menggunakan Kode Token.');
    }

    protected function makeToken(): string
    {
        $chars = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        $token = '';
        for ($i = 0; $i < 6; $i++) {
            $token .= $chars[random_int(0, strlen($chars) - 1)];
        }

        return $token;
    }
}
