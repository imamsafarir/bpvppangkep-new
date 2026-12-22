<?php

namespace Modules\Pemberdayaan\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Pemberdayaan\Models\DokumentasiKegiatan;
use Modules\Pemberdayaan\Models\KegiatanSeleksi;
use Modules\Pemberdayaan\Models\PesertaSeleksi;
use Modules\Pemberdayaan\Models\PlenoKelas;
use Modules\Pemberdayaan\Models\PlenoLog;
use Modules\Pemberdayaan\Models\PlenoPenempatan;
use Modules\Pemberdayaan\Services\DocxTemplateService;
use RuntimeException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class PlenoController extends Controller
{
    /**
     * Level 1: Daftar Kegiatan Rapat Pleno (mode Grid & Tabel).
     */
    public function index(Request $request): Response|RedirectResponse
    {
        if ($request->filled('kegiatan_id')) {
            return redirect()->route('admin.pemberdayaan.pleno.show', (int) $request->query('kegiatan_id'));
        }

        $user = $request->user();
        $canManage = $user ? $user->hasRole(['super_admin', 'admin_pemberdayaan']) : false;

        $kegiatanList = KegiatanSeleksi::query()
            ->withCount([
                'peserta as peserta_selesai_count' => fn ($q) => $q->where(function ($sub) {
                    $sub->where('status', 'selesai')
                        ->orWhereHas('sesiUjian', fn ($s) => $s->where('status', 'selesai'));
                }),
                'plenoKelas as kelas_count',
                'plenoPenempatan as utama_count' => fn ($q) => $q->where('kategori', 'utama'),
                'plenoPenempatan as cadangan_count' => fn ($q) => $q->where('kategori', 'cadangan'),
                'dokumentasi as dokumentasi_pleno_count' => fn ($q) => $q->where('tahap', 'pleno'),
            ])
            ->orderByDesc('tanggal_seleksi')
            ->orderByDesc('id')
            ->get();

        return Inertia::render('Pemberdayaan::Pleno/Index', [
            'canManage' => $canManage,
            'kegiatanList' => $kegiatanList,
        ]);
    }

    /**
     * Level 2: Workspace Rapat Pleno (Split-pane Kelas Rencana & Peserta Pleno).
     */
    public function show(Request $request, KegiatanSeleksi $kegiatan): Response
    {
        $user = $request->user();
        $canManage = $user ? $user->hasRole(['super_admin', 'admin_pemberdayaan']) : false;

        $kegiatanList = KegiatanSeleksi::query()
            ->orderByDesc('tanggal_seleksi')
            ->orderByDesc('id')
            ->get([
                'id',
                'nama_kegiatan',
                'tanggal_seleksi',
                'tanggal_selesai',
                'status',
                'enable_wawancara',
                'enable_ujian',
                'nomor_sk',
                'pleno_nomor_surat',
                'pleno_template_path',
                'pleno_draft_path',
                'pleno_final_path',
                'pleno_final_uploaded_at',
            ]);

        $activeKegiatan = $kegiatanList->firstWhere('id', $kegiatan->id) ?? $kegiatan;

        $kelasList = PlenoKelas::query()
            ->where('kegiatan_id', $activeKegiatan->id)
            ->with([
                'kelasPelatihan:id,pleno_kelas_id,program_pelatihan,batch,status',
                'penempatan' => fn ($q) => $q
                    ->with([
                        'peserta:id,nomor_antrian,nama,nik,program_pelatihan,kejuruan,pilihan_pelatihan,total_skor',
                        'peserta.sesiUjian:id,peserta_id,status,skor_pg,skor_essay,total_skor_ujian',
                        'mover:id,name',
                    ])
                    ->orderByRaw("CASE kategori WHEN 'utama' THEN 1 WHEN 'cadangan' THEN 2 ELSE 3 END")
                    ->orderBy('id'),
            ])
            ->orderBy('id')
            ->get()
            ->map(function (PlenoKelas $k) {
                $utama = $k->penempatan->where('kategori', 'utama')->values();
                $cadangan = $k->penempatan->where('kategori', 'cadangan')->values();

                return [
                    'id' => $k->id,
                    'kegiatan_id' => $k->kegiatan_id,
                    'nama_kelas' => $k->nama_kelas,
                    'kejuruan' => $k->kejuruan,
                    'kuota_utama' => $k->kuota_utama,
                    'status' => $k->status,
                    'keterangan' => $k->keterangan,
                    'kelas_pelatihan' => $k->kelasPelatihan,
                    'utama_count' => $utama->count(),
                    'cadangan_count' => $cadangan->count(),
                    'utama_list' => $utama,
                    'cadangan_list' => $cadangan,
                ];
            });

        // Only participants who completed at least 1 selection stage (Wawancara selesai OR CBT selesai)
        $pesertaList = PesertaSeleksi::query()
            ->where('kegiatan_id', $activeKegiatan->id)
            ->where(function ($q) {
                $q->where('status', 'selesai')
                    ->orWhereHas('sesiUjian', fn ($s) => $s->where('status', 'selesai'));
            })
            ->with([
                'meja:id,nama_meja,lokasi',
                'penilai:id,name',
                'nilai' => fn ($q) => $q->with('pertanyaan:id,pertanyaan,max_score,urutan')->orderBy('id'),
                'sesiUjian' => fn ($q) => $q->with([
                    'jawaban' => fn ($j) => $j->with('soal:id,tipe,pertanyaan,bobot,kunci_jawaban')->orderBy('id'),
                ]),
                'penempatan.kelas:id,nama_kelas,kejuruan',
                'penempatan.mover:id,name',
                'plenoLogs' => fn ($q) => $q->with('user:id,name')->limit(15),
            ])
            ->get()
            ->map(function (PesertaSeleksi $p) use ($activeKegiatan) {
                $scores = [];
                if ($activeKegiatan->enable_wawancara && $p->total_skor !== null) {
                    $scores[] = (float) $p->total_skor;
                }
                if ($activeKegiatan->enable_ujian && $p->sesiUjian && $p->sesiUjian->status === 'selesai') {
                    $scores[] = (float) $p->sesiUjian->total_skor_ujian;
                }
                $nilaiAkhir = count($scores) > 0 ? round(array_sum($scores) / count($scores), 2) : null;

                $pilihan = is_array($p->pilihan_pelatihan) && count($p->pilihan_pelatihan) > 0
                    ? $p->pilihan_pelatihan
                    : ($p->program_pelatihan ? [[
                        'program_pelatihan' => $p->program_pelatihan,
                        'kejuruan' => $p->kejuruan,
                        'kode_transaksi' => $p->kode_transaksi,
                    ]] : []);

                return [
                    'id' => $p->id,
                    'nomor_antrian' => $p->nomor_antrian,
                    'kode_transaksi' => $p->kode_transaksi,
                    'nama' => $p->nama,
                    'nik' => $p->nik,
                    'no_hp' => $p->no_hp,
                    'email' => $p->email,
                    'gender' => $p->gender,
                    'alamat' => $p->alamat,
                    'vin_code' => $p->vin_code,
                    'course_code' => $p->course_code,
                    'metode_pelatihan' => $p->metode_pelatihan,
                    'program_pelatihan' => $p->program_pelatihan,
                    'kejuruan' => $p->kejuruan,
                    'pilihan_pelatihan' => $pilihan,
                    'status_wawancara' => $p->status,
                    'skor_wawancara' => $p->total_skor,
                    'catatan_seleksi' => $p->catatan_seleksi,
                    'pewawancara' => $p->penilai?->name,
                    'meja' => $p->meja,
                    'selesai_at' => $p->selesai_at?->format('Y-m-d H:i'),
                    'nilai_wawancara_detail' => $p->nilai,
                    'sesi_ujian' => $p->sesiUjian,
                    'nilai_akhir' => $nilaiAkhir,
                    'penempatan' => $p->penempatan,
                    'pleno_logs' => $p->plenoLogs,
                ];
            })
            ->sortByDesc('nilai_akhir')
            ->values();

        $recentLogs = PlenoLog::query()
            ->where('kegiatan_id', $activeKegiatan->id)
            ->with(['peserta:id,nomor_antrian,nama', 'user:id,name'])
            ->orderByDesc('id')
            ->limit(30)
            ->get();

        $dokumentasiList = DokumentasiKegiatan::query()
            ->where('kegiatan_id', $activeKegiatan->id)
            ->where('tahap', 'pleno')
            ->with('uploader:id,name')
            ->orderByDesc('id')
            ->get()
            ->map(fn (DokumentasiKegiatan $d) => [
                ...$d->toArray(),
                'preview_url' => route('admin.pemberdayaan.dokumentasi.preview', $d->id),
                'download_url' => route('admin.pemberdayaan.dokumentasi.download', $d->id),
            ]);

        return Inertia::render('Pemberdayaan::Pleno/Show', [
            'canManage' => $canManage,
            'kegiatanList' => $kegiatanList,
            'activeKegiatan' => $activeKegiatan,
            'kelasList' => $kelasList,
            'pesertaList' => $pesertaList,
            'recentLogs' => $recentLogs,
            'dokumentasiList' => $dokumentasiList,
            'plenoPlaceholders' => DocxTemplateService::availablePlenoPlaceholders(),
        ]);
    }

    public function storeKelas(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'kegiatan_id' => 'required|exists:pemberdayaan_kegiatan_seleksi,id',
            'nama_kelas' => 'required|string|max:255',
            'kejuruan' => 'nullable|string|max:255',
            'kuota_utama' => 'required|integer|min:1|max:100',
            'keterangan' => 'nullable|string|max:1000',
        ]);

        PlenoKelas::create([
            ...$validated,
            'status' => 'rencana',
        ]);

        return back()->with('success', "Kelas rencana '{$validated['nama_kelas']}' (Kuota Utama: {$validated['kuota_utama']}) berhasil dibuat.");
    }

    public function updateKelas(Request $request, PlenoKelas $kelas): RedirectResponse
    {
        $validated = $request->validate([
            'nama_kelas' => 'required|string|max:255',
            'kejuruan' => 'nullable|string|max:255',
            'kuota_utama' => 'required|integer|min:1|max:100',
            'keterangan' => 'nullable|string|max:1000',
        ]);

        $kelas->update($validated);

        return back()->with('success', 'Kelas rencana berhasil diperbarui.');
    }

    public function destroyKelas(PlenoKelas $kelas): RedirectResponse
    {
        $kelas->delete();

        return back()->with('success', 'Kelas rencana berhasil dihapus.');
    }

    /**
     * Place or move a participant into a planned class (Utama max 16 / Cadangan unlimited / Tidak Lulus / Belum).
     * Automatically records "Pindah dari [Asal] -> [Tujuan]" status & log.
     */
    public function assignPeserta(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'kegiatan_id' => 'required|exists:pemberdayaan_kegiatan_seleksi,id',
            'peserta_id' => 'required|exists:pemberdayaan_peserta_seleksi,id',
            'kelas_id' => 'nullable|exists:pemberdayaan_pleno_kelas,id',
            'kategori' => 'required|in:utama,cadangan,tidak_lulus,belum',
            'catatan' => 'nullable|string|max:1000',
        ]);

        $peserta = PesertaSeleksi::where('kegiatan_id', $validated['kegiatan_id'])->findOrFail($validated['peserta_id']);
        $kategori = $validated['kategori'];
        $targetKelas = null;

        if (in_array($kategori, ['utama', 'cadangan'], true)) {
            if (empty($validated['kelas_id'])) {
                return back()->with('error', 'Silakan pilih Kelas Rencana tujuan terlebih dahulu.');
            }
            $targetKelas = PlenoKelas::where('kegiatan_id', $validated['kegiatan_id'])->findOrFail($validated['kelas_id']);

            // Enforce Utama quota (default 16), Cadangan is unlimited!
            if ($kategori === 'utama') {
                $currentUtamaCount = PlenoPenempatan::query()
                    ->where('kelas_id', $targetKelas->id)
                    ->where('kategori', 'utama')
                    ->where('peserta_id', '!=', $peserta->id)
                    ->count();

                if ($currentUtamaCount >= $targetKelas->kuota_utama) {
                    return back()->with(
                        'error',
                        "Kuota Utama {$targetKelas->nama_kelas} sudah penuh ({$targetKelas->kuota_utama}/{$targetKelas->kuota_utama}). Masukkan ke Cadangan atau pindahkan peserta lain terlebih dahulu."
                    );
                }
            }
        }

        $existing = PlenoPenempatan::with('kelas')
            ->where('kegiatan_id', $validated['kegiatan_id'])
            ->where('peserta_id', $peserta->id)
            ->first();

        $fromLabel = $this->formatPlacementLabel($existing?->kelas?->nama_kelas, $existing?->kategori);
        $toLabel = $this->formatPlacementLabel($targetKelas?->nama_kelas, $kategori === 'belum' ? null : $kategori);

        $moveNote = $fromLabel !== $toLabel ? "Pindah dari {$fromLabel} → {$toLabel}" : ($existing?->last_move_note);

        if ($kategori === 'belum') {
            if ($existing) {
                $existing->delete();
            }
        } else {
            PlenoPenempatan::updateOrCreate(
                [
                    'kegiatan_id' => $validated['kegiatan_id'],
                    'peserta_id' => $peserta->id,
                ],
                [
                    'kelas_id' => $targetKelas?->id,
                    'kategori' => $kategori,
                    'catatan' => $validated['catatan'] ?? null,
                    'last_move_note' => $moveNote,
                    'moved_by' => $request->user()->id,
                    'moved_at' => now(),
                ]
            );
        }

        if ($fromLabel !== $toLabel) {
            PlenoLog::create([
                'kegiatan_id' => $validated['kegiatan_id'],
                'peserta_id' => $peserta->id,
                'from_label' => $fromLabel,
                'to_label' => $toLabel,
                'user_id' => $request->user()->id,
                'catatan' => $validated['catatan'] ?? null,
            ]);
        }

        return back()->with('success', "{$peserta->nama}: {$moveNote}");
    }

    /**
     * Upload template Laporan Hasil Pleno (.docx) lalu otomatis generate Draft siap SRIKANDI.
     */
    public function uploadLaporanTemplate(Request $request, KegiatanSeleksi $kegiatan, DocxTemplateService $docxService): RedirectResponse
    {
        $validated = $request->validate([
            'pleno_template' => 'required|file|mimes:docx|max:10240',
            'pleno_nomor_surat' => 'nullable|string|max:150',
        ]);

        if ($kegiatan->pleno_template_path && Storage::disk('public')->exists($kegiatan->pleno_template_path)) {
            Storage::disk('public')->delete($kegiatan->pleno_template_path);
        }

        $templatePath = $request->file('pleno_template')->store('pemberdayaan/pleno/templates', 'public');

        $kegiatan->update([
            'pleno_template_path' => $templatePath,
            'pleno_nomor_surat' => $validated['pleno_nomor_surat'] ?? $kegiatan->pleno_nomor_surat,
        ]);

        try {
            $docxService->generatePlenoDraft($kegiatan);
        } catch (RuntimeException $e) {
            return back()->with('error', 'Template tersimpan, namun gagal generate Draft Laporan Pleno: '.$e->getMessage());
        }

        return back()->with('success', 'Template Laporan Hasil Pleno berhasil diupload & Draft siap SRIKANDI (.docx) otomatis dibuat.');
    }

    /**
     * Generate ulang Draft Laporan Hasil Pleno (.docx) menggunakan data kelas & peserta pleno terbaru.
     */
    public function regenerateLaporanDraft(Request $request, KegiatanSeleksi $kegiatan, DocxTemplateService $docxService): RedirectResponse
    {
        if (! $kegiatan->pleno_template_path || ! Storage::disk('public')->exists($kegiatan->pleno_template_path)) {
            return back()->with('error', 'Template Laporan Hasil Pleno (.docx) belum diupload untuk kegiatan ini.');
        }

        $validated = $request->validate([
            'pleno_nomor_surat' => 'nullable|string|max:150',
        ]);

        if (array_key_exists('pleno_nomor_surat', $validated) && $validated['pleno_nomor_surat'] !== null) {
            $kegiatan->update(['pleno_nomor_surat' => $validated['pleno_nomor_surat']]);
        }

        try {
            $docxService->generatePlenoDraft($kegiatan);
        } catch (RuntimeException $e) {
            return back()->with('error', 'Gagal generate ulang Draft Laporan Pleno: '.$e->getMessage());
        }

        return back()->with('success', 'Draft Laporan Hasil Pleno (.docx) berhasil digenerate ulang dengan data terbaru.');
    }

    /**
     * Download Draft Laporan Hasil Pleno (.docx) siap upload ke SRIKANDI.
     */
    public function downloadLaporanDraft(KegiatanSeleksi $kegiatan): BinaryFileResponse
    {
        if (! $kegiatan->pleno_draft_path || ! Storage::disk('public')->exists($kegiatan->pleno_draft_path)) {
            abort(404, 'Draft Laporan Hasil Pleno belum tersedia untuk kegiatan ini.');
        }

        $slug = Str::slug($kegiatan->nama_kegiatan) ?: 'kegiatan-'.$kegiatan->id;
        $filename = 'Draft-Laporan-Pleno-SRIKANDI-'.$slug.'.docx';

        return response()->download(Storage::disk('public')->path($kegiatan->pleno_draft_path), $filename);
    }

    /**
     * Upload & simpan file Laporan Hasil Pleno Final dari SRIKANDI (.pdf / .docx).
     */
    public function uploadLaporanFinal(Request $request, KegiatanSeleksi $kegiatan): RedirectResponse
    {
        $validated = $request->validate([
            'pleno_final' => 'required|file|mimes:pdf,docx|max:15360',
            'pleno_nomor_surat' => 'nullable|string|max:150',
        ]);

        if ($kegiatan->pleno_final_path && Storage::disk('public')->exists($kegiatan->pleno_final_path)) {
            Storage::disk('public')->delete($kegiatan->pleno_final_path);
        }

        $finalPath = $request->file('pleno_final')->store('pemberdayaan/pleno/final', 'public');

        $updateData = [
            'pleno_final_path' => $finalPath,
            'pleno_final_uploaded_at' => now(),
        ];

        if (! empty($validated['pleno_nomor_surat'])) {
            $updateData['pleno_nomor_surat'] = $validated['pleno_nomor_surat'];
        }

        $kegiatan->update($updateData);

        return back()->with('success', 'File Laporan Hasil Pleno Final (hasil SRIKANDI) berhasil disimpan.');
    }

    /**
     * Download file Laporan Hasil Pleno Final (hasil SRIKANDI).
     */
    public function downloadLaporanFinal(KegiatanSeleksi $kegiatan): BinaryFileResponse
    {
        if (! $kegiatan->pleno_final_path || ! Storage::disk('public')->exists($kegiatan->pleno_final_path)) {
            abort(404, 'File Laporan Hasil Pleno Final belum tersedia untuk kegiatan ini.');
        }

        $ext = pathinfo($kegiatan->pleno_final_path, PATHINFO_EXTENSION) ?: 'pdf';
        $slug = Str::slug($kegiatan->nama_kegiatan) ?: 'kegiatan-'.$kegiatan->id;
        $filename = 'Laporan-Hasil-Pleno-Final-'.$slug.'.'.$ext;

        return response()->download(Storage::disk('public')->path($kegiatan->pleno_final_path), $filename);
    }

    protected function formatPlacementLabel(?string $kelasName, ?string $kategori): string
    {
        if (! $kategori || $kategori === 'belum') {
            return 'Belum Ditempatkan';
        }
        if ($kategori === 'tidak_lulus') {
            return 'Tidak Lulus';
        }

        $katLabel = $kategori === 'utama' ? 'Utama' : 'Cadangan';

        return ($kelasName ?: 'Kelas')." ({$katLabel})";
    }
}
