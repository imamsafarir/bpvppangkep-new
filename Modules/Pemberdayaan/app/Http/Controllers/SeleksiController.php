<?php

namespace Modules\Pemberdayaan\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Pemberdayaan\Models\DokumentasiKegiatan;
use Modules\Pemberdayaan\Models\KegiatanSeleksi;
use Modules\Pemberdayaan\Models\MasterPertanyaan;
use Modules\Pemberdayaan\Models\MasterSoalUjian;
use Modules\Pemberdayaan\Models\PertanyaanSeleksi;
use Modules\Pemberdayaan\Models\PesertaSeleksi;
use Modules\Pemberdayaan\Models\SesiUjian;
use Modules\Pemberdayaan\Models\SoalUjian;
use Modules\Pemberdayaan\Models\TimSeleksi;
use Modules\Pemberdayaan\Services\DocxTemplateService;
use Modules\Pemberdayaan\Services\SiapKerjaExportService;
use Modules\Pemberdayaan\Services\SiapKerjaImportService;
use RuntimeException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SeleksiController extends Controller
{
    /**
     * Level 1: Daftar Kegiatan Seleksi, Master Pertanyaan, & Tim Seleksi.
     */
    public function index(Request $request): Response
    {
        $user = $request->user();
        $canManage = $user ? $user->hasRole(['super_admin', 'admin_pemberdayaan']) : false;

        $kegiatanList = KegiatanSeleksi::query()
            ->withCount(['peserta', 'pertanyaan'])
            ->withSum(['pertanyaan as total_bobot' => fn ($q) => $q->where('is_active', true)], 'max_score')
            ->orderByDesc('tanggal_seleksi')
            ->orderByDesc('id')
            ->get();

        $masterPertanyaan = MasterPertanyaan::query()
            ->orderBy('urutan')
            ->orderBy('id')
            ->get();

        $masterTotalMaxScore = (int) $masterPertanyaan->where('is_active', true)->sum('max_score');

        $masterSoalUjian = MasterSoalUjian::query()
            ->orderBy('urutan')
            ->orderBy('id')
            ->get()
            ->map(function (MasterSoalUjian $s) {
                $img = fn (?string $p) => $p ? asset('storage/'.$p) : null;

                return [
                    ...$s->toArray(),
                    'gambar_pertanyaan_url' => $img($s->gambar_pertanyaan),
                    'gambar_a_url' => $img($s->gambar_a),
                    'gambar_b_url' => $img($s->gambar_b),
                    'gambar_c_url' => $img($s->gambar_c),
                    'gambar_d_url' => $img($s->gambar_d),
                ];
            });

        $masterSoalTotalBobot = (int) $masterSoalUjian->where('is_active', true)->sum('bobot');

        $timSeleksi = TimSeleksi::query()
            ->with('user:id,name,email,username,role')
            ->orderBy('id')
            ->get();

        $assignedUserIds = $timSeleksi->pluck('user_id')->all();

        $pegawaiOptions = User::query()
            ->where('is_active', true)
            ->whereNotIn('id', $assignedUserIds)
            ->orderBy('name')
            ->get(['id', 'name', 'email', 'role']);

        return Inertia::render('Pemberdayaan::Seleksi/Index', [
            'canManage' => $canManage,
            'kegiatanList' => $kegiatanList,
            'masterPertanyaan' => $masterPertanyaan,
            'masterTotalMaxScore' => $masterTotalMaxScore,
            'masterSoalUjian' => $masterSoalUjian,
            'masterSoalTotalBobot' => $masterSoalTotalBobot,
            'timSeleksi' => $timSeleksi,
            'pegawaiOptions' => $pegawaiOptions,
            'liveTvUrl' => route('pemberdayaan.live-tv'),
            'timSeleksiDashboardUrl' => route('admin.pemberdayaan.tim-seleksi.index'),
            'skPlaceholders' => DocxTemplateService::availablePlaceholders(),
        ]);
    }

    /**
     * Buat Kegiatan Seleksi baru, salin Master Pertanyaan/Soal, & generate Draft SK jika template .docx diupload.
     */
    public function storeKegiatan(Request $request, DocxTemplateService $docxService): RedirectResponse
    {
        $validated = $request->validate([
            'nama_kegiatan' => 'required|string|max:255',
            'tanggal_seleksi' => 'required|date',
            'tanggal_selesai' => 'nullable|date|after_or_equal:tanggal_seleksi',
            'status' => 'nullable|in:aktif,draft,selesai',
            'keterangan' => 'nullable|string|max:1000',
            'nomor_sk' => 'nullable|string|max:150',
            'sk_template' => 'nullable|file|mimes:docx|max:10240',
        ]);

        $templatePath = null;
        if ($request->hasFile('sk_template')) {
            $templatePath = $request->file('sk_template')->store('pemberdayaan/sk/templates', 'public');
        }

        $kegiatan = KegiatanSeleksi::create([
            'nama_kegiatan' => $validated['nama_kegiatan'],
            'tanggal_seleksi' => $validated['tanggal_seleksi'],
            'tanggal_selesai' => $validated['tanggal_selesai'] ?? $validated['tanggal_seleksi'],
            'status' => $validated['status'] ?? 'aktif',
            'keterangan' => $validated['keterangan'] ?? null,
            'nomor_sk' => $validated['nomor_sk'] ?? null,
            'sk_template_path' => $templatePath,
        ]);

        // Otomatis salin semua Master Pertanyaan aktif ke kegiatan baru ini
        $masters = MasterPertanyaan::query()
            ->where('is_active', true)
            ->orderBy('urutan')
            ->orderBy('id')
            ->get();

        foreach ($masters as $m) {
            PertanyaanSeleksi::create([
                'kegiatan_id' => $kegiatan->id,
                'pertanyaan' => $m->pertanyaan,
                'max_score' => $m->max_score,
                'urutan' => $m->urutan,
                'is_active' => true,
            ]);
        }

        $copiedCount = $masters->count();

        // Otomatis salin semua Master Soal Ujian CBT (PG/Essay) aktif ke kegiatan baru ini
        $masterSoals = MasterSoalUjian::query()
            ->where('is_active', true)
            ->orderBy('urutan')
            ->orderBy('id')
            ->get();

        foreach ($masterSoals as $ms) {
            $cloneImg = function (?string $path): ?string {
                if (! $path || ! Storage::disk('public')->exists($path)) {
                    return null;
                }
                $ext = pathinfo($path, PATHINFO_EXTENSION) ?: 'png';
                $newPath = 'pemberdayaan/soal/'.Str::uuid().'.'.$ext;
                Storage::disk('public')->copy($path, $newPath);

                return $newPath;
            };

            SoalUjian::create([
                'kegiatan_id' => $kegiatan->id,
                'tipe' => $ms->tipe,
                'pertanyaan' => $ms->pertanyaan,
                'gambar_pertanyaan' => $cloneImg($ms->gambar_pertanyaan),
                'opsi_a' => $ms->opsi_a,
                'gambar_a' => $cloneImg($ms->gambar_a),
                'opsi_b' => $ms->opsi_b,
                'gambar_b' => $cloneImg($ms->gambar_b),
                'opsi_c' => $ms->opsi_c,
                'gambar_c' => $cloneImg($ms->gambar_c),
                'opsi_d' => $ms->opsi_d,
                'gambar_d' => $cloneImg($ms->gambar_d),
                'kunci_jawaban' => $ms->kunci_jawaban,
                'bobot' => $ms->bobot,
                'urutan' => $ms->urutan,
                'is_active' => true,
            ]);
        }

        $copiedSoalCount = $masterSoals->count();

        $skNote = '';
        if ($kegiatan->sk_template_path) {
            try {
                $docxService->generateDraft($kegiatan);
                $skNote = ' Draft SK SRIKANDI (.docx) otomatis dibuat.';
            } catch (RuntimeException $e) {
                $skNote = ' (Gagal generate Draft SK: '.$e->getMessage().')';
            }
        }

        return redirect()
            ->route('admin.pemberdayaan.seleksi.kegiatan.show', $kegiatan->id)
            ->with('success', "Kegiatan '{$kegiatan->nama_kegiatan}' berhasil dibuat ({$copiedCount} pertanyaan wawancara & {$copiedSoalCount} soal CBT disalin otomatis dari Master).{$skNote}");
    }

    public function updateKegiatan(Request $request, KegiatanSeleksi $kegiatan, DocxTemplateService $docxService): RedirectResponse
    {
        $validated = $request->validate([
            'nama_kegiatan' => 'required|string|max:255',
            'tanggal_seleksi' => 'required|date',
            'tanggal_selesai' => 'nullable|date|after_or_equal:tanggal_seleksi',
            'status' => 'required|in:aktif,draft,selesai',
            'keterangan' => 'nullable|string|max:1000',
            'nomor_sk' => 'nullable|string|max:150',
            'sk_template' => 'nullable|file|mimes:docx|max:10240',
        ]);

        $updateData = [
            'nama_kegiatan' => $validated['nama_kegiatan'],
            'tanggal_seleksi' => $validated['tanggal_seleksi'],
            'tanggal_selesai' => $validated['tanggal_selesai'] ?? $validated['tanggal_seleksi'],
            'status' => $validated['status'],
            'keterangan' => $validated['keterangan'] ?? null,
            'nomor_sk' => $validated['nomor_sk'] ?? null,
        ];

        $uploadedNewTemplate = false;
        if ($request->hasFile('sk_template')) {
            if ($kegiatan->sk_template_path && Storage::disk('public')->exists($kegiatan->sk_template_path)) {
                Storage::disk('public')->delete($kegiatan->sk_template_path);
            }
            $updateData['sk_template_path'] = $request->file('sk_template')->store('pemberdayaan/sk/templates', 'public');
            $uploadedNewTemplate = true;
        }

        $kegiatan->update($updateData);

        $skNote = '';
        if ($kegiatan->sk_template_path && ($uploadedNewTemplate || $kegiatan->wasChanged(['nama_kegiatan', 'nomor_sk', 'tanggal_seleksi', 'tanggal_selesai']))) {
            try {
                $docxService->generateDraft($kegiatan);
                $skNote = ' Draft SK SRIKANDI diperbarui otomatis.';
            } catch (RuntimeException $e) {
                $skNote = ' (Gagal memperbarui Draft SK: '.$e->getMessage().')';
            }
        }

        return back()->with('success', 'Kegiatan seleksi berhasil diperbarui.'.$skNote);
    }

    public function destroyKegiatan(KegiatanSeleksi $kegiatan): RedirectResponse
    {
        foreach ([
            $kegiatan->sk_template_path,
            $kegiatan->sk_draft_path,
            $kegiatan->sk_final_path,
            $kegiatan->pleno_template_path,
            $kegiatan->pleno_draft_path,
            $kegiatan->pleno_final_path,
        ] as $filePath) {
            if ($filePath && Storage::disk('public')->exists($filePath)) {
                Storage::disk('public')->delete($filePath);
            }
        }

        foreach ($kegiatan->dokumentasi()->get(['file_path']) as $dok) {
            if ($dok->file_path && Storage::disk('public')->exists($dok->file_path)) {
                Storage::disk('public')->delete($dok->file_path);
            }
        }

        $kegiatan->delete();

        return redirect()
            ->route('admin.pemberdayaan.seleksi.index')
            ->with('success', 'Kegiatan seleksi berhasil dihapus.');
    }

    /**
     * Download Draft SK (.docx) hasil generate otomatis untuk diupload ke SRIKANDI.
     */
    public function downloadSkDraft(KegiatanSeleksi $kegiatan): BinaryFileResponse
    {
        if (! $kegiatan->sk_draft_path || ! Storage::disk('public')->exists($kegiatan->sk_draft_path)) {
            abort(404, 'Draft SK belum tersedia untuk kegiatan ini.');
        }

        $slug = Str::slug($kegiatan->nama_kegiatan) ?: 'kegiatan-'.$kegiatan->id;
        $filename = 'Draft-SK-SRIKANDI-'.$slug.'.docx';

        return response()->download(Storage::disk('public')->path($kegiatan->sk_draft_path), $filename);
    }

    /**
     * Generate ulang Draft SK (.docx) dari template menggunakan data kegiatan/peserta/tim terbaru.
     */
    public function regenerateSkDraft(KegiatanSeleksi $kegiatan, DocxTemplateService $docxService): RedirectResponse
    {
        if (! $kegiatan->sk_template_path || ! Storage::disk('public')->exists($kegiatan->sk_template_path)) {
            return back()->with('error', 'Template SK (.docx) belum diupload untuk kegiatan ini. Silakan edit kegiatan dan upload template terlebih dahulu.');
        }

        try {
            $docxService->generateDraft($kegiatan);
        } catch (RuntimeException $e) {
            return back()->with('error', 'Gagal generate ulang Draft SK: '.$e->getMessage());
        }

        return back()->with('success', 'Draft SK SRIKANDI (.docx) berhasil digenerate ulang dengan data terbaru.');
    }

    /**
     * Upload file SK Final (Fix) yang sudah disahkan / ditandatangani di SRIKANDI (.pdf atau .docx).
     */
    public function uploadSkFinal(Request $request, KegiatanSeleksi $kegiatan): RedirectResponse
    {
        $validated = $request->validate([
            'sk_final' => 'required|file|mimes:pdf,docx|max:15360',
            'nomor_sk' => 'nullable|string|max:150',
        ]);

        if ($kegiatan->sk_final_path && Storage::disk('public')->exists($kegiatan->sk_final_path)) {
            Storage::disk('public')->delete($kegiatan->sk_final_path);
        }

        $finalPath = $request->file('sk_final')->store('pemberdayaan/sk/final', 'public');

        $updateData = [
            'sk_final_path' => $finalPath,
            'sk_final_uploaded_at' => now(),
        ];

        if (! empty($validated['nomor_sk'])) {
            $updateData['nomor_sk'] = $validated['nomor_sk'];
        }

        $kegiatan->update($updateData);

        return back()->with('success', 'File SK Final (Fix) berhasil diupload dan tersimpan.');
    }

    /**
     * Download file SK Final (Fix).
     */
    public function downloadSkFinal(KegiatanSeleksi $kegiatan): BinaryFileResponse
    {
        if (! $kegiatan->sk_final_path || ! Storage::disk('public')->exists($kegiatan->sk_final_path)) {
            abort(404, 'File SK Final belum tersedia untuk kegiatan ini.');
        }

        $ext = pathinfo($kegiatan->sk_final_path, PATHINFO_EXTENSION) ?: 'pdf';
        $slug = Str::slug($kegiatan->nama_kegiatan) ?: 'kegiatan-'.$kegiatan->id;
        $filename = 'SK-Final-'.$slug.'.'.$ext;

        return response()->download(Storage::disk('public')->path($kegiatan->sk_final_path), $filename);
    }

    /**
     * Level 2: Workspace Kegiatan Seleksi (Peserta & Bank Pertanyaan khusus kegiatan ini).
     */
    public function showKegiatan(Request $request, KegiatanSeleksi $kegiatan): Response
    {
        $user = $request->user();
        $canManage = $user ? $user->hasRole(['super_admin', 'admin_pemberdayaan']) : false;

        $search = trim((string) $request->query('search', ''));
        $status = (string) $request->query('status', '');

        $peserta = PesertaSeleksi::query()
            ->where('kegiatan_id', $kegiatan->id)
            ->with(['meja', 'penilai:id,name', 'sesiUjian:id,peserta_id,status,skor_pg,skor_essay,total_skor_ujian,violation_count'])
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('nama', 'like', "%{$search}%")
                        ->orWhere('nik', 'like', "%{$search}%")
                        ->orWhere('nomor_antrian', 'like', "%{$search}%")
                        ->orWhere('kode_transaksi', 'like', "%{$search}%")
                        ->orWhere('program_pelatihan', 'like', "%{$search}%")
                        ->orWhereHas('penilai', fn ($p) => $p->where('name', 'like', "%{$search}%"));
                });
            })
            ->when($status !== '', fn ($q) => $q->where('status', $status))
            ->orderBy('id')
            ->paginate(20)
            ->withQueryString();

        $baseQuery = PesertaSeleksi::where('kegiatan_id', $kegiatan->id);
        $stats = [
            'total' => (clone $baseQuery)->count(),
            'menunggu' => (clone $baseQuery)->where('status', 'menunggu')->count(),
            'sedang_seleksi' => (clone $baseQuery)->whereIn('status', ['dipanggil', 'sedang_seleksi'])->count(),
            'selesai' => (clone $baseQuery)->where('status', 'selesai')->count(),
            'tidak_hadir' => (clone $baseQuery)->where('status', 'tidak_hadir')->count(),
        ];

        $pertanyaan = PertanyaanSeleksi::query()
            ->where('kegiatan_id', $kegiatan->id)
            ->orderBy('urutan')
            ->orderBy('id')
            ->get();

        $totalMaxScore = (int) $pertanyaan->where('is_active', true)->sum('max_score');

        $soalUjian = SoalUjian::query()
            ->where('kegiatan_id', $kegiatan->id)
            ->orderBy('urutan')
            ->orderBy('id')
            ->get()
            ->map(function (SoalUjian $s) {
                $img = fn (?string $p) => $p ? asset('storage/'.$p) : null;

                return [
                    ...$s->toArray(),
                    'gambar_pertanyaan_url' => $img($s->gambar_pertanyaan),
                    'gambar_a_url' => $img($s->gambar_a),
                    'gambar_b_url' => $img($s->gambar_b),
                    'gambar_c_url' => $img($s->gambar_c),
                    'gambar_d_url' => $img($s->gambar_d),
                ];
            });

        $totalBobotUjian = (int) $soalUjian->where('is_active', true)->sum('bobot');

        $sesiUjianList = SesiUjian::query()
            ->where('kegiatan_id', $kegiatan->id)
            ->with([
                'peserta:id,nomor_antrian,nama,nik,kejuruan',
                'jawaban' => fn ($q) => $q->with('soal:id,tipe,pertanyaan,bobot'),
            ])
            ->orderByDesc('updated_at')
            ->get();

        $dokumentasiList = DokumentasiKegiatan::query()
            ->where('kegiatan_id', $kegiatan->id)
            ->where('tahap', 'seleksi')
            ->with('uploader:id,name')
            ->orderByDesc('id')
            ->get()
            ->map(fn (DokumentasiKegiatan $d) => [
                ...$d->toArray(),
                'preview_url' => route('admin.pemberdayaan.dokumentasi.preview', $d->id),
                'download_url' => route('admin.pemberdayaan.dokumentasi.download', $d->id),
            ]);

        return Inertia::render('Pemberdayaan::Seleksi/Show', [
            'canManage' => $canManage,
            'kegiatan' => $kegiatan,
            'peserta' => $peserta,
            'stats' => $stats,
            'filters' => [
                'search' => $search,
                'status' => $status,
            ],
            'pertanyaan' => $pertanyaan,
            'totalMaxScore' => $totalMaxScore,
            'soalUjian' => $soalUjian,
            'totalBobotUjian' => $totalBobotUjian,
            'sesiUjianList' => $sesiUjianList,
            'dokumentasiList' => $dokumentasiList,
            'portalUjianUrl' => route('pemberdayaan.ujian.login'),
            'liveTvUrl' => route('pemberdayaan.live-tv', ['kegiatan_id' => $kegiatan->id]),
            'timSeleksiDashboardUrl' => route('admin.pemberdayaan.tim-seleksi.index', ['kegiatan_id' => $kegiatan->id]),
            'skPlaceholders' => DocxTemplateService::availablePlaceholders(),
        ]);
    }

    // --- MASTER PERTANYAAN ---

    public function storeMasterPertanyaan(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'pertanyaan' => 'required|string|max:1000',
            'max_score' => 'required|integer|min:1|max:100',
            'urutan' => 'nullable|integer|min:1',
            'is_active' => 'boolean',
        ]);

        $isActive = $validated['is_active'] ?? true;
        $currentTotal = (int) MasterPertanyaan::where('is_active', true)->sum('max_score');

        if ($isActive && ($currentTotal + (int) $validated['max_score']) > 100) {
            $sisa = max(0, 100 - $currentTotal);

            return back()->with('error', "Total bobot Master Pertanyaan aktif tidak boleh melebihi 100. Sisa bobot: {$sisa}.");
        }

        $nextUrutan = $validated['urutan'] ?? ((int) MasterPertanyaan::max('urutan') + 1);

        MasterPertanyaan::create([
            'pertanyaan' => $validated['pertanyaan'],
            'max_score' => (int) $validated['max_score'],
            'urutan' => $nextUrutan,
            'is_active' => $isActive,
        ]);

        return back()->with('success', 'Master pertanyaan berhasil ditambahkan.');
    }

    public function updateMasterPertanyaan(Request $request, MasterPertanyaan $masterPertanyaan): RedirectResponse
    {
        $validated = $request->validate([
            'pertanyaan' => 'required|string|max:1000',
            'max_score' => 'required|integer|min:1|max:100',
            'urutan' => 'nullable|integer|min:1',
            'is_active' => 'boolean',
        ]);

        $isActive = $validated['is_active'] ?? $masterPertanyaan->is_active;
        $otherTotal = (int) MasterPertanyaan::where('is_active', true)
            ->where('id', '!=', $masterPertanyaan->id)
            ->sum('max_score');

        if ($isActive && ($otherTotal + (int) $validated['max_score']) > 100) {
            $sisa = max(0, 100 - $otherTotal);

            return back()->with('error', "Total bobot Master Pertanyaan aktif tidak boleh melebihi 100. Maksimal: {$sisa}.");
        }

        $masterPertanyaan->update([
            'pertanyaan' => $validated['pertanyaan'],
            'max_score' => (int) $validated['max_score'],
            'urutan' => $validated['urutan'] ?? $masterPertanyaan->urutan,
            'is_active' => $isActive,
        ]);

        return back()->with('success', 'Master pertanyaan berhasil diperbarui.');
    }

    public function destroyMasterPertanyaan(MasterPertanyaan $masterPertanyaan): RedirectResponse
    {
        $masterPertanyaan->delete();

        return back()->with('success', 'Master pertanyaan berhasil dihapus.');
    }

    // --- MASTER SOAL UJIAN CBT (PG & ESSAY) ---

    public function storeMasterSoal(Request $request): RedirectResponse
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

        $currentTotal = (int) MasterSoalUjian::where('is_active', true)->sum('bobot');
        if (($currentTotal + (int) $validated['bobot']) > 100) {
            $sisa = max(0, 100 - $currentTotal);

            return back()->with('error', "Total bobot Master Soal CBT tidak boleh melebihi 100. Sisa bobot: {$sisa}.");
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
            'urutan' => ((int) MasterSoalUjian::max('urutan')) + 1,
            'is_active' => true,
        ];

        foreach (['gambar_pertanyaan', 'gambar_a', 'gambar_b', 'gambar_c', 'gambar_d'] as $imgField) {
            if ($request->hasFile($imgField)) {
                $data[$imgField] = $request->file($imgField)->store('pemberdayaan/master-soal', 'public');
            }
        }

        MasterSoalUjian::create($data);

        return back()->with('success', 'Master soal CBT berhasil ditambahkan.');
    }

    public function updateMasterSoal(Request $request, MasterSoalUjian $masterSoal): RedirectResponse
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

        $otherTotal = (int) MasterSoalUjian::where('is_active', true)
            ->where('id', '!=', $masterSoal->id)
            ->sum('bobot');

        if (($otherTotal + (int) $validated['bobot']) > 100) {
            $sisa = max(0, 100 - $otherTotal);

            return back()->with('error', "Total bobot Master Soal CBT tidak boleh melebihi 100. Maksimal: {$sisa}.");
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
                if ($masterSoal->{$imgField}) {
                    Storage::disk('public')->delete($masterSoal->{$imgField});
                }
                $data[$imgField] = $request->file($imgField)->store('pemberdayaan/master-soal', 'public');
            }
        }

        $masterSoal->update($data);

        return back()->with('success', 'Master soal CBT berhasil diperbarui.');
    }

    public function destroyMasterSoal(MasterSoalUjian $masterSoal): RedirectResponse
    {
        foreach (['gambar_pertanyaan', 'gambar_a', 'gambar_b', 'gambar_c', 'gambar_d'] as $imgField) {
            if ($masterSoal->{$imgField}) {
                Storage::disk('public')->delete($masterSoal->{$imgField});
            }
        }

        $masterSoal->delete();

        return back()->with('success', 'Master soal CBT berhasil dihapus.');
    }

    // --- PESERTA PER KEGIATAN ---

    public function storePeserta(Request $request, KegiatanSeleksi $kegiatan): RedirectResponse
    {
        $validated = $request->validate([
            'kode_transaksi' => 'nullable|string|max:100',
            'nik' => 'nullable|string|max:32',
            'nama' => 'required|string|max:255',
            'no_hp' => 'nullable|string|max:32',
            'email' => 'nullable|email|max:255',
            'gender' => 'nullable|in:L,P',
            'alamat' => 'nullable|string|max:1000',
            'program_pelatihan' => 'nullable|string|max:255',
            'kejuruan' => 'nullable|string|max:255',
            'metode_pelatihan' => 'nullable|string|max:50',
        ]);

        $pilihan = [];
        if (! empty($validated['program_pelatihan'])) {
            $pilihan[] = [
                'program_pelatihan' => $validated['program_pelatihan'],
                'kejuruan' => $validated['kejuruan'] ?? null,
                'kode_transaksi' => $validated['kode_transaksi'] ?? null,
            ];
        }

        PesertaSeleksi::create([
            ...$validated,
            'kegiatan_id' => $kegiatan->id,
            'pilihan_pelatihan' => $pilihan,
            'nomor_antrian' => PesertaSeleksi::generateNextQueueNumber($kegiatan->id),
            'status' => 'menunggu',
        ]);

        return back()->with('success', 'Peserta seleksi berhasil ditambahkan.');
    }

    public function updatePeserta(Request $request, PesertaSeleksi $peserta): RedirectResponse
    {
        $validated = $request->validate([
            'kode_transaksi' => 'nullable|string|max:100',
            'nik' => 'nullable|string|max:32',
            'nama' => 'required|string|max:255',
            'no_hp' => 'nullable|string|max:32',
            'email' => 'nullable|email|max:255',
            'gender' => 'nullable|in:L,P',
            'alamat' => 'nullable|string|max:1000',
            'program_pelatihan' => 'nullable|string|max:255',
            'kejuruan' => 'nullable|string|max:255',
            'metode_pelatihan' => 'nullable|string|max:50',
        ]);

        $peserta->update($validated);

        return back()->with('success', 'Data peserta seleksi berhasil diperbarui.');
    }

    public function destroyPeserta(PesertaSeleksi $peserta): RedirectResponse
    {
        $peserta->delete();

        return back()->with('success', 'Peserta seleksi berhasil dihapus.');
    }

    public function importSiapKerja(Request $request, KegiatanSeleksi $kegiatan, SiapKerjaImportService $importer): RedirectResponse
    {
        $request->validate([
            'file' => 'required|file|max:20480',
        ]);

        $file = $request->file('file');
        $ext = strtolower($file->getClientOriginalExtension());

        if (! in_array($ext, ['xlsx', 'csv', 'txt'], true)) {
            return back()->with('error', 'Format file tidak didukung. Gunakan file .xlsx atau .csv hasil export SIAPKerja.');
        }

        $rows = $importer->parse($file->getRealPath(), $ext);

        if (empty($rows)) {
            return back()->with('error', 'Tidak ada data peserta yang terbaca dari file. Pastikan header sesuai format SIAPKerja.');
        }

        $created = 0;
        $updated = 0;

        foreach ($rows as $row) {
            $existing = null;
            if (! empty($row['nik'])) {
                $existing = PesertaSeleksi::where('kegiatan_id', $kegiatan->id)
                    ->where('nik', $row['nik'])
                    ->first();
            }
            if (! $existing && ! empty($row['kode_transaksi'])) {
                $existing = PesertaSeleksi::where('kegiatan_id', $kegiatan->id)
                    ->where('kode_transaksi', $row['kode_transaksi'])
                    ->first();
            }

            $newChoice = ! empty($row['program_pelatihan']) ? [
                'program_pelatihan' => $row['program_pelatihan'],
                'kejuruan' => $row['kejuruan'] ?? null,
                'kode_transaksi' => $row['kode_transaksi'] ?? null,
            ] : null;

            if ($existing) {
                $choices = is_array($existing->pilihan_pelatihan) ? $existing->pilihan_pelatihan : [];
                if (empty($choices) && ! empty($existing->program_pelatihan)) {
                    $choices[] = [
                        'program_pelatihan' => $existing->program_pelatihan,
                        'kejuruan' => $existing->kejuruan,
                        'kode_transaksi' => $existing->kode_transaksi,
                    ];
                }
                if ($newChoice) {
                    $alreadyExists = collect($choices)->contains(
                        fn ($c) => strtolower(trim((string) ($c['program_pelatihan'] ?? ''))) === strtolower(trim((string) $newChoice['program_pelatihan']))
                    );
                    if (! $alreadyExists) {
                        $choices[] = $newChoice;
                    }
                }

                $existing->update([
                    ...$row,
                    'pilihan_pelatihan' => $choices,
                ]);
                $updated++;
            } else {
                PesertaSeleksi::create([
                    ...$row,
                    'kegiatan_id' => $kegiatan->id,
                    'pilihan_pelatihan' => $newChoice ? [$newChoice] : [],
                    'nomor_antrian' => PesertaSeleksi::generateNextQueueNumber($kegiatan->id),
                    'status' => 'menunggu',
                ]);
                $created++;
            }
        }

        return back()->with('success', "Import SIAPKerja selesai: {$created} peserta baru ditambahkan, {$updated} peserta diperbarui.");
    }

    public function exportSiapKerja(
        Request $request,
        KegiatanSeleksi $kegiatan,
        SiapKerjaExportService $exporter
    ): BinaryFileResponse|StreamedResponse {
        $status = (string) $request->query('status', '');
        $format = (string) $request->query('format', 'xlsx');

        $pesertaList = PesertaSeleksi::query()
            ->where('kegiatan_id', $kegiatan->id)
            ->when($status !== '', fn ($q) => $q->where('status', $status))
            ->orderBy('id')
            ->get();

        $slug = Str::slug($kegiatan->nama_kegiatan) ?: 'kegiatan-'.$kegiatan->id;
        $filenameBase = 'Transaksi-SIAPKerja-'.$slug.'-'.now()->format('Ymd-His');

        return $exporter->exportSeleksiSiapKerja($pesertaList, $format, $filenameBase);
    }

    // --- TIM SELEKSI ---

    public function storeTimSeleksi(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'user_id' => 'required|exists:users,id',
        ]);

        $user = User::findOrFail($validated['user_id']);

        TimSeleksi::updateOrCreate(
            ['user_id' => $user->id],
            ['is_active' => true]
        );

        $roles = $user->roles;
        if (! in_array('tim_seleksi_pemberdayaan', $roles, true) && ! in_array('super_admin', $roles, true)) {
            $roles[] = 'tim_seleksi_pemberdayaan';
            $user->roles = $roles;
            $user->save();
        }

        return back()->with('success', "{$user->name} berhasil ditambahkan ke Tim Seleksi.");
    }

    public function destroyTimSeleksi(TimSeleksi $timSeleksi): RedirectResponse
    {
        $user = $timSeleksi->user;
        $timSeleksi->delete();

        if ($user) {
            $roles = array_values(array_filter(
                $user->roles,
                fn (string $r) => $r !== 'tim_seleksi_pemberdayaan'
            ));
            $user->roles = $roles;
            $user->save();
        }

        return back()->with('success', 'Pegawai berhasil dihapus dari Tim Seleksi.');
    }

    // --- PERTANYAAN PER KEGIATAN ---

    public function storePertanyaan(Request $request, KegiatanSeleksi $kegiatan): RedirectResponse
    {
        $validated = $request->validate([
            'pertanyaan' => 'required|string|max:1000',
            'max_score' => 'required|integer|min:1|max:100',
            'urutan' => 'nullable|integer|min:1',
            'is_active' => 'boolean',
        ]);

        $isActive = $validated['is_active'] ?? true;
        $currentTotal = (int) PertanyaanSeleksi::where('kegiatan_id', $kegiatan->id)
            ->where('is_active', true)
            ->sum('max_score');

        if ($isActive && ($currentTotal + (int) $validated['max_score']) > 100) {
            $sisa = max(0, 100 - $currentTotal);

            return back()->with('error', "Total bobot skor pertanyaan aktif kegiatan ini tidak boleh melebihi 100. Sisa bobot: {$sisa}.");
        }

        $nextUrutan = $validated['urutan'] ?? ((int) PertanyaanSeleksi::where('kegiatan_id', $kegiatan->id)->max('urutan') + 1);

        PertanyaanSeleksi::create([
            'kegiatan_id' => $kegiatan->id,
            'pertanyaan' => $validated['pertanyaan'],
            'max_score' => (int) $validated['max_score'],
            'urutan' => $nextUrutan,
            'is_active' => $isActive,
        ]);

        return back()->with('success', 'Pertanyaan kegiatan berhasil ditambahkan.');
    }

    public function updatePertanyaan(Request $request, PertanyaanSeleksi $pertanyaan): RedirectResponse
    {
        $validated = $request->validate([
            'pertanyaan' => 'required|string|max:1000',
            'max_score' => 'required|integer|min:1|max:100',
            'urutan' => 'nullable|integer|min:1',
            'is_active' => 'boolean',
        ]);

        $isActive = $validated['is_active'] ?? $pertanyaan->is_active;
        $otherTotal = (int) PertanyaanSeleksi::where('kegiatan_id', $pertanyaan->kegiatan_id)
            ->where('is_active', true)
            ->where('id', '!=', $pertanyaan->id)
            ->sum('max_score');

        if ($isActive && ($otherTotal + (int) $validated['max_score']) > 100) {
            $sisa = max(0, 100 - $otherTotal);

            return back()->with('error', "Total bobot skor pertanyaan aktif kegiatan ini tidak boleh melebihi 100. Maksimal: {$sisa}.");
        }

        $pertanyaan->update([
            'pertanyaan' => $validated['pertanyaan'],
            'max_score' => (int) $validated['max_score'],
            'urutan' => $validated['urutan'] ?? $pertanyaan->urutan,
            'is_active' => $isActive,
        ]);

        return back()->with('success', 'Pertanyaan kegiatan berhasil diperbarui.');
    }

    public function destroyPertanyaan(PertanyaanSeleksi $pertanyaan): RedirectResponse
    {
        $pertanyaan->delete();

        return back()->with('success', 'Pertanyaan kegiatan berhasil dihapus.');
    }
}
