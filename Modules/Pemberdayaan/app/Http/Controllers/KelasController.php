<?php

namespace Modules\Pemberdayaan\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Pemberdayaan\Models\KelasDokumen;
use Modules\Pemberdayaan\Models\KelasLog;
use Modules\Pemberdayaan\Models\KelasPelatihan;
use Modules\Pemberdayaan\Models\KelasPeserta;
use Modules\Pemberdayaan\Models\PesertaSeleksi;
use Modules\Pemberdayaan\Models\PlenoKelas;
use Modules\Pemberdayaan\Models\PlenoLog;
use Modules\Pemberdayaan\Models\PlenoPenempatan;
use Modules\Pemberdayaan\Services\DocxTemplateService;
use Modules\Pemberdayaan\Services\DokumentasiCompressionService;
use Modules\Pemberdayaan\Services\KelasDriveGeneratorService;
use Modules\Pemberdayaan\Services\SiapKerjaExportService;
use RuntimeException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class KelasController extends Controller
{
    /**
     * Level 1: Daftar Kelas Pelatihan (Mode Grid & Tabel).
     */
    public function index(Request $request): Response
    {
        $user = $request->user();
        $canManage = $user ? $user->hasRole(['super_admin', 'admin_pemberdayaan']) : false;

        $kelasList = KelasPelatihan::query()
            ->with([
                'kegiatan:id,nama_kegiatan,tanggal_seleksi,tanggal_selesai',
                'dokumen:id,kelas_id,jenis,slot_kode',
            ])
            ->withCount([
                'pesertaKelas as aktif_count' => fn ($q) => $q->where('status', 'aktif'),
                'pesertaKelas as cadangan_count' => fn ($q) => $q->where('status', 'cadangan'),
                'pesertaKelas as diganti_count' => fn ($q) => $q->whereIn('status', ['diganti', 'mengundurkan_diri']),
                'dokumen as dokumen_instruktur_count' => fn ($q) => $q->whereIn('jenis', ['instruktur', 'drive_kelas']),
                'dokumen as laporan_pelatihan_count' => fn ($q) => $q->where('jenis', 'laporan_pelatihan'),
                'logs as logs_count',
            ])
            ->orderByDesc('id')
            ->get()
            ->map(function (KelasPelatihan $k) {
                $filledSlots = $k->dokumen
                    ->whereNotNull('slot_kode')
                    ->pluck('slot_kode')
                    ->unique()
                    ->values()
                    ->all();

                if ($k->sk_final_path && ! in_array('sk_penyelenggara', $filledSlots, true)) {
                    $filledSlots[] = 'sk_penyelenggara';
                }
                if ($k->daftar_hadir_final_path && ! in_array('daftar_hadir_peserta', $filledSlots, true)) {
                    $filledSlots[] = 'daftar_hadir_peserta';
                }

                $arr = $k->toArray();
                unset($arr['dokumen']);
                $arr['drive_selesai_count'] = count($filledSlots);
                $arr['drive_total_wajib'] = count(KelasDriveGeneratorService::requiredDocuments());
                $arr['has_sk_selesai'] = in_array('sk_penyelenggara', $filledSlots, true);
                $arr['has_dh_selesai'] = in_array('daftar_hadir_peserta', $filledSlots, true);

                return $arr;
            });

        $plenoKelasAvailable = PlenoKelas::query()
            ->whereDoesntHave('kelasPelatihan')
            ->with('kegiatan:id,nama_kegiatan,tanggal_seleksi')
            ->withCount([
                'penempatan as utama_count' => fn ($q) => $q->where('kategori', 'utama'),
                'penempatan as cadangan_count' => fn ($q) => $q->where('kategori', 'cadangan'),
            ])
            ->orderByDesc('id')
            ->get();

        $pegawaiOptions = User::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'email']);

        return Inertia::render('Pemberdayaan::Kelas/Index', [
            'canManage' => $canManage,
            'kelasList' => $kelasList,
            'plenoKelasAvailable' => $plenoKelasAvailable,
            'pegawaiOptions' => $pegawaiOptions,
        ]);
    }

    /**
     * Buat / Finalisasi Kelas Pelatihan dari Kelas Rencana hasil Rapat Pleno.
     */
    public function storeFromPleno(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'pleno_kelas_id' => 'required|exists:pemberdayaan_pleno_kelas,id',
            'nama_kelas' => 'required|string|max:255',
            'program_pelatihan' => 'required|string|max:255',
            'kejuruan' => 'nullable|string|max:255',
            'batch' => 'nullable|string|max:50',
            'tanggal_mulai' => 'nullable|date',
            'tanggal_selesai' => 'nullable|date|after_or_equal:tanggal_mulai',
            'instruktur' => 'nullable|string|max:500',
            'status' => 'nullable|in:persiapan,berjalan,selesai',
            'kuota_utama' => 'nullable|integer|min:1|max:200',
            'keterangan' => 'nullable|string|max:1000',
        ]);

        $plenoKelas = PlenoKelas::with(['penempatan.peserta'])->findOrFail($validated['pleno_kelas_id']);

        if ($plenoKelas->kelasPelatihan()->exists()) {
            $existing = $plenoKelas->kelasPelatihan()->first();

            return redirect()
                ->route('admin.pemberdayaan.kelas.show', $existing->id)
                ->with('success', 'Kelas rencana ini sudah pernah difinalisasi. Membuka detail kelas.');
        }

        $kelas = DB::transaction(function () use ($validated, $plenoKelas, $request): KelasPelatihan {
            $kelas = KelasPelatihan::create([
                'kegiatan_id' => $plenoKelas->kegiatan_id,
                'pleno_kelas_id' => $plenoKelas->id,
                'nama_kelas' => $validated['nama_kelas'],
                'program_pelatihan' => $validated['program_pelatihan'],
                'kejuruan' => $validated['kejuruan'] ?? $plenoKelas->kejuruan,
                'batch' => $validated['batch'] ?? null,
                'tanggal_mulai' => $validated['tanggal_mulai'] ?? null,
                'tanggal_selesai' => $validated['tanggal_selesai'] ?? ($validated['tanggal_mulai'] ?? null),
                'instruktur' => $validated['instruktur'] ?? null,
                'status' => $validated['status'] ?? 'persiapan',
                'kuota_utama' => $validated['kuota_utama'] ?? ($plenoKelas->kuota_utama ?: 16),
                'keterangan' => $validated['keterangan'] ?? $plenoKelas->keterangan,
                'created_by' => $request->user()?->id,
            ]);

            $utamaCount = 0;
            $cadanganCount = 0;

            foreach ($plenoKelas->penempatan as $pen) {
                if (! in_array($pen->kategori, ['utama', 'cadangan'], true)) {
                    continue;
                }

                $status = $pen->kategori === 'utama' ? 'aktif' : 'cadangan';
                $sumber = $pen->kategori === 'utama' ? 'pleno_utama' : 'pleno_cadangan';

                KelasPeserta::create([
                    'kelas_id' => $kelas->id,
                    'peserta_id' => $pen->peserta_id,
                    'status' => $status,
                    'sumber' => $sumber,
                    'updated_by' => $request->user()?->id,
                ]);

                if ($status === 'aktif') {
                    $utamaCount++;
                } else {
                    $cadanganCount++;
                }
            }

            $plenoKelas->update(['status' => 'final']);

            KelasLog::create([
                'kelas_id' => $kelas->id,
                'aksi' => 'buat_kelas',
                'deskripsi' => "Kelas '{$kelas->program_pelatihan}' (".($kelas->batch ?: 'Tanpa Batch').") dibuat dari Pleno '{$plenoKelas->nama_kelas}' dengan {$utamaCount} peserta aktif dan {$cadanganCount} cadangan.",
                'user_id' => $request->user()?->id,
            ]);

            return $kelas;
        });

        return redirect()
            ->route('admin.pemberdayaan.kelas.show', $kelas->id)
            ->with('success', "Kelas '{$kelas->program_pelatihan}' berhasil dibuat dari Rapat Pleno.");
    }

    /**
     * Level 2: Centre Detail Kelas (Peserta, Pergantian + Log, SK Penyelenggara, Daftar Hadir, Dokumen Instruktur).
     */
    public function show(Request $request, KelasPelatihan $kelas): Response
    {
        $user = $request->user();
        $canManage = $user ? $user->hasRole(['super_admin', 'admin_pemberdayaan']) : false;

        $kelas->load([
            'kegiatan:id,nama_kegiatan,tanggal_seleksi,tanggal_selesai',
            'plenoKelas:id,nama_kelas,kejuruan,status',
            'ketuaKelas:id,nama,nik,no_hp',
        ]);

        $pesertaKelas = $kelas->pesertaKelas()
            ->with([
                'peserta:id,nomor_antrian,kode_transaksi,nama,nik,no_hp,email,gender,alamat,vin_code,course_code,metode_pelatihan,program_pelatihan,kejuruan,pilihan_pelatihan,siapkerja_raw,total_skor,catatan_seleksi',
                'replacedBy:id,nama,nik,nomor_antrian',
                'replaces:id,nama,nik,nomor_antrian',
                'updater:id,name',
                'verifier:id,name',
                'kebekerjaanUpdater:id,name',
            ])
            ->orderByRaw("CASE status WHEN 'aktif' THEN 1 WHEN 'cadangan' THEN 2 WHEN 'mengundurkan_diri' THEN 3 ELSE 4 END")
            ->orderBy('id')
            ->get()
            ->map(function (KelasPeserta $kp) {
                $url = fn (?string $p) => $p ? asset('storage/'.$p) : null;

                return [
                    ...$kp->toArray(),
                    'foto_ktp_url' => $url($kp->foto_ktp_path),
                    'foto_kk_url' => $url($kp->foto_kk_path),
                    'foto_ijazah_url' => $url($kp->foto_ijazah_path),
                    'foto_buku_rekening_url' => $url($kp->foto_buku_rekening_path),
                    'sertifikat_penyelenggara_file_url' => $url($kp->sertifikat_penyelenggara_file_path),
                    'sertifikat_penyelenggara_bukti_url' => $url($kp->sertifikat_penyelenggara_bukti_path),
                    'sertifikat_lsp_file_url' => $url($kp->sertifikat_lsp_file_path),
                    'sertifikat_lsp_bukti_url' => $url($kp->sertifikat_lsp_bukti_path),
                ];
            });

        $aktifPesertaIds = $pesertaKelas->where('status', 'aktif')->pluck('peserta_id')->all();
        $cadanganKelasIniIds = $pesertaKelas->where('status', 'cadangan')->pluck('peserta_id')->all();

        // Daftar peserta yang sudah aktif di KELAS LAIN pada kegiatan yang sama
        $aktifDiKelasLainMap = KelasPeserta::query()
            ->whereHas('kelas', fn ($q) => $q->where('kegiatan_id', $kelas->kegiatan_id)->where('id', '!=', $kelas->id))
            ->where('status', 'aktif')
            ->with('kelas:id,nama_kelas,program_pelatihan')
            ->get()
            ->keyBy('peserta_id');

        // Bangun Pool Kandidat Pengganti / Tambahan dari kegiatan yang sama
        // (1. Cadangan Kelas Ini, 2. Cadangan Kelas Lain, 3. Peserta Seleksi / Pleno lainnya yang lupa dijadikan cadangan)
        $candidatePool = PesertaSeleksi::query()
            ->where('kegiatan_id', $kelas->kegiatan_id)
            ->whereNotIn('id', $aktifPesertaIds)
            ->with(['penempatan.kelas:id,nama_kelas'])
            ->orderByDesc('total_skor')
            ->orderBy('nama')
            ->get(['id', 'nomor_antrian', 'nama', 'nik', 'no_hp', 'program_pelatihan', 'kejuruan', 'status', 'total_skor'])
            ->map(function (PesertaSeleksi $p) use ($cadanganKelasIniIds, $aktifDiKelasLainMap) {
                $aktifLain = $aktifDiKelasLainMap->get($p->id);
                if ($aktifLain) {
                    return null;
                }

                if (in_array($p->id, $cadanganKelasIniIds, true)) {
                    $sumberKode = 'pleno_cadangan';
                    $sumberLabel = 'Cadangan Kelas Ini';
                    $prioritas = 1;
                } elseif ($p->penempatan && $p->penempatan->kategori === 'cadangan') {
                    $sumberKode = 'cadangan_kelas_lain';
                    $sumberLabel = 'Cadangan Kelas Lain ('.($p->penempatan->kelas?->nama_kelas ?? '-').')';
                    $prioritas = 2;
                } else {
                    $sumberKode = 'pool_seleksi';
                    $kat = $p->penempatan?->kategori;
                    $katText = $kat === 'tidak_lulus' ? 'Tidak Lulus Pleno' : 'Pool Seleksi / Belum Ditempatkan';
                    $sumberLabel = $katText;
                    $prioritas = 3;
                }

                return [
                    'id' => $p->id,
                    'nomor_antrian' => $p->nomor_antrian,
                    'nama' => $p->nama,
                    'nik' => $p->nik,
                    'no_hp' => $p->no_hp,
                    'program_pelatihan' => $p->program_pelatihan,
                    'kejuruan' => $p->kejuruan,
                    'total_skor' => $p->total_skor,
                    'sumber_kode' => $sumberKode,
                    'sumber_label' => $sumberLabel,
                    'prioritas' => $prioritas,
                ];
            })
            ->filter()
            ->sortBy([['prioritas', 'asc'], ['total_skor', 'desc']])
            ->values();

        $driveFiles = $kelas->dokumen()
            ->whereIn('jenis', ['drive_kelas', 'instruktur'])
            ->with('uploader:id,name')
            ->orderByDesc('id')
            ->get()
            ->map(fn (KelasDokumen $d) => [
                ...$d->toArray(),
                'preview_url' => route('admin.pemberdayaan.kelas.dokumen.preview', $d->id),
                'download_url' => route('admin.pemberdayaan.kelas.dokumen.download', $d->id),
            ])
            ->values()
            ->all();

        // Kompatibilitas mundur jika sebelum penyatuan Drive sudah ada file SK Fix / Daftar Hadir Fix tersimpan di kolom kelas
        $hasSkSlot = collect($driveFiles)->contains(fn (array $f) => ($f['slot_kode'] ?? null) === 'sk_penyelenggara');
        if (! $hasSkSlot && $kelas->sk_final_path && Storage::disk('public')->exists($kelas->sk_final_path)) {
            $skExt = strtolower(pathinfo($kelas->sk_final_path, PATHINFO_EXTENSION) ?: 'pdf');
            $driveFiles[] = [
                'id' => 'legacy-sk-'.$kelas->id,
                'is_legacy' => true,
                'jenis' => 'drive_kelas',
                'slot_kode' => 'sk_penyelenggara',
                'judul' => 'SK Penyelenggara'.($kelas->sk_nomor ? ' ('.$kelas->sk_nomor.')' : ''),
                'original_name' => 'SK Penyelenggara.'.$skExt,
                'kategori' => 'dokumen',
                'mime_type' => $skExt === 'pdf' ? 'application/pdf' : 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                'original_size' => Storage::disk('public')->size($kelas->sk_final_path),
                'compressed_size' => Storage::disk('public')->size($kelas->sk_final_path),
                'created_at' => $kelas->sk_final_uploaded_at?->toISOString(),
                'uploader' => null,
                'preview_url' => $skExt === 'pdf' ? asset('storage/'.$kelas->sk_final_path) : null,
                'download_url' => route('admin.pemberdayaan.kelas.sk.final', $kelas->id),
            ];
        }

        $hasDhSlot = collect($driveFiles)->contains(fn (array $f) => ($f['slot_kode'] ?? null) === 'daftar_hadir_peserta');
        if (! $hasDhSlot && $kelas->daftar_hadir_final_path && Storage::disk('public')->exists($kelas->daftar_hadir_final_path)) {
            $dhExt = strtolower(pathinfo($kelas->daftar_hadir_final_path, PATHINFO_EXTENSION) ?: 'pdf');
            $isImage = in_array($dhExt, ['jpg', 'jpeg', 'png', 'webp'], true);
            $driveFiles[] = [
                'id' => 'legacy-dh-'.$kelas->id,
                'is_legacy' => true,
                'jenis' => 'drive_kelas',
                'slot_kode' => 'daftar_hadir_peserta',
                'judul' => 'Daftar Hadir Peserta (Final)',
                'original_name' => 'Daftar Hadir Peserta.'.$dhExt,
                'kategori' => $isImage ? 'foto' : 'dokumen',
                'mime_type' => $dhExt === 'pdf' ? 'application/pdf' : ($isImage ? 'image/'.$dhExt : 'application/octet-stream'),
                'original_size' => Storage::disk('public')->size($kelas->daftar_hadir_final_path),
                'compressed_size' => Storage::disk('public')->size($kelas->daftar_hadir_final_path),
                'created_at' => $kelas->daftar_hadir_final_uploaded_at?->toISOString(),
                'uploader' => null,
                'preview_url' => ($dhExt === 'pdf' || $isImage) ? asset('storage/'.$kelas->daftar_hadir_final_path) : null,
                'download_url' => route('admin.pemberdayaan.kelas.daftar-hadir.final', $kelas->id),
            ];
        }

        $dokumenInstruktur = collect($driveFiles)
            ->filter(fn (array $f) => empty($f['slot_kode']))
            ->values();

        $dokumentasiPelatihan = $kelas->dokumen()
            ->where('jenis', 'dokumentasi')
            ->with(['uploader:id,name', 'pesertaUploader:id,nama'])
            ->orderByDesc('tanggal_dokumentasi')
            ->orderByDesc('id')
            ->get()
            ->map(fn (KelasDokumen $d) => [
                ...$d->toArray(),
                'tanggal_label' => $d->tanggal_dokumentasi ? $d->tanggal_dokumentasi->format('Y-m-d') : $d->created_at?->format('Y-m-d'),
                'preview_url' => route('admin.pemberdayaan.kelas.dokumen.preview', $d->id),
                'download_url' => route('admin.pemberdayaan.kelas.dokumen.download', $d->id),
            ]);

        $laporanPelatihan = $kelas->dokumen()
            ->where('jenis', 'laporan_pelatihan')
            ->with('uploader:id,name')
            ->orderByDesc('id')
            ->get()
            ->map(fn (KelasDokumen $d) => [
                ...$d->toArray(),
                'preview_url' => route('admin.pemberdayaan.kelas.dokumen.preview', $d->id),
                'download_url' => route('admin.pemberdayaan.kelas.dokumen.download', $d->id),
            ]);

        $logs = $kelas->logs()
            ->with(['user:id,name', 'peserta:id,nama,nomor_antrian'])
            ->limit(100)
            ->get();

        $pegawaiOptions = User::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'email']);

        return Inertia::render('Pemberdayaan::Kelas/Show', [
            'canManage' => $canManage,
            'kelas' => $kelas,
            'pesertaKelas' => $pesertaKelas,
            'candidatePool' => $candidatePool,
            'driveRequiredDocs' => KelasDriveGeneratorService::requiredDocuments(),
            'driveTemplateStates' => KelasDriveGeneratorService::customTemplateStates($kelas),
            'driveFiles' => $driveFiles,
            'dokumenInstruktur' => $dokumenInstruktur,
            'dokumentasiPelatihan' => $dokumentasiPelatihan,
            'laporanPelatihan' => $laporanPelatihan,
            'logs' => $logs,
            'pegawaiOptions' => $pegawaiOptions,
            'kelasPlaceholders' => DocxTemplateService::availableKelasPlaceholders(),
            'skPlaceholders' => DocxTemplateService::availableKelasSkPlaceholders(),
            'daftarHadirPlaceholders' => DocxTemplateService::availableKelasDaftarHadirPlaceholders(),
            'portalDaftarUlangUrl' => route('pemberdayaan.daftar-ulang.login', ['kelas' => $kelas->id]),
            'portalKetuaKelasUrl' => route('pemberdayaan.ketua-kelas.login', ['kelas' => $kelas->id]),
            'portalSertifikatUrl' => route('pemberdayaan.sertifikat.login', ['kelas' => $kelas->id]),
        ]);
    }

    /**
     * Perbarui info kelas (Program Pelatihan, Kejuruan, Batch, Tanggal, Instruktur, Status).
     */
    public function update(Request $request, KelasPelatihan $kelas): RedirectResponse
    {
        $validated = $request->validate([
            'nama_kelas' => 'required|string|max:255',
            'program_pelatihan' => 'required|string|max:255',
            'kejuruan' => 'nullable|string|max:255',
            'batch' => 'nullable|string|max:50',
            'tanggal_mulai' => 'nullable|date',
            'tanggal_selesai' => 'nullable|date|after_or_equal:tanggal_mulai',
            'instruktur' => 'nullable|string|max:500',
            'status' => 'required|in:persiapan,berjalan,selesai',
            'kuota_utama' => 'required|integer|min:1|max:200',
            'keterangan' => 'nullable|string|max:1000',
        ]);

        $before = $kelas->only(['program_pelatihan', 'kejuruan', 'batch', 'tanggal_mulai', 'tanggal_selesai', 'instruktur', 'status']);

        $kelas->update($validated);

        $changes = [];
        foreach (['program_pelatihan', 'kejuruan', 'batch', 'instruktur', 'status'] as $field) {
            if (($before[$field] ?? null) !== ($kelas->{$field} ?? null)) {
                $changes[] = "{$field}: '".($before[$field] ?: '-')."' → '".($kelas->{$field} ?: '-')."'";
            }
        }

        KelasLog::create([
            'kelas_id' => $kelas->id,
            'aksi' => 'update_kelas',
            'deskripsi' => 'Detail kelas diperbarui'.($changes !== [] ? ' ('.implode('; ', $changes).')' : '.'),
            'user_id' => $request->user()?->id,
        ]);

        return back()->with('success', 'Detail kelas berhasil diperbarui.');
    }

    /**
     * Hapus kelas beserta file dokumen terkait.
     */
    public function destroy(KelasPelatihan $kelas): RedirectResponse
    {
        $disk = Storage::disk('public');

        foreach ([
            $kelas->sk_template_path,
            $kelas->sk_draft_path,
            $kelas->sk_final_path,
            $kelas->daftar_hadir_template_path,
            $kelas->daftar_hadir_generated_path,
            $kelas->daftar_hadir_final_path,
        ] as $path) {
            if ($path && $disk->exists($path)) {
                $disk->delete($path);
            }
        }

        foreach ($kelas->pesertaKelas()->get([
            'foto_ktp_path',
            'foto_kk_path',
            'foto_ijazah_path',
            'foto_buku_rekening_path',
            'sertifikat_penyelenggara_file_path',
            'sertifikat_penyelenggara_bukti_path',
            'sertifikat_lsp_file_path',
            'sertifikat_lsp_bukti_path',
        ]) as $kp) {
            foreach ([
                $kp->foto_ktp_path,
                $kp->foto_kk_path,
                $kp->foto_ijazah_path,
                $kp->foto_buku_rekening_path,
                $kp->sertifikat_penyelenggara_file_path,
                $kp->sertifikat_penyelenggara_bukti_path,
                $kp->sertifikat_lsp_file_path,
                $kp->sertifikat_lsp_bukti_path,
            ] as $fPath) {
                if ($fPath && $disk->exists($fPath)) {
                    $disk->delete($fPath);
                }
            }
        }

        foreach ($kelas->dokumen()->get(['file_path']) as $dok) {
            if ($dok->file_path && $disk->exists($dok->file_path)) {
                $disk->delete($dok->file_path);
            }
        }

        $kelas->delete();

        return redirect()
            ->route('admin.pemberdayaan.kelas.index')
            ->with('success', 'Kelas pelatihan berhasil dihapus.');
    }

    /**
     * Ganti peserta aktif dengan pengganti dari Cadangan Kelas Ini, Cadangan Kelas Lain,
     * atau Pool Peserta Seleksi/Pleno (jika petugas lupa menjadikan cadangan).
     */
    public function replacePeserta(Request $request, KelasPelatihan $kelas): RedirectResponse
    {
        $validated = $request->validate([
            'old_kelas_peserta_id' => 'required|exists:pemberdayaan_kelas_peserta,id',
            'new_peserta_id' => 'required|exists:pemberdayaan_peserta_seleksi,id',
            'old_status' => 'required|in:diganti,mengundurkan_diri',
            'sumber' => 'nullable|in:pleno_cadangan,cadangan_kelas_lain,pool_seleksi',
            'alasan' => 'required|string|max:500',
        ]);

        $oldKp = KelasPeserta::with('peserta')->where('kelas_id', $kelas->id)->findOrFail($validated['old_kelas_peserta_id']);
        $newPeserta = PesertaSeleksi::where('kegiatan_id', $kelas->kegiatan_id)->findOrFail($validated['new_peserta_id']);

        if ($oldKp->peserta_id === $newPeserta->id) {
            return back()->with('error', 'Peserta pengganti tidak boleh sama dengan peserta yang diganti.');
        }

        $sumber = $validated['sumber'] ?? 'pool_seleksi';
        $sumberLabels = [
            'pleno_cadangan' => 'Cadangan Kelas Ini',
            'cadangan_kelas_lain' => 'Cadangan Kelas Lain',
            'pool_seleksi' => 'Pool Peserta Seleksi/Pleno',
        ];
        $sumberText = $sumberLabels[$sumber] ?? $sumber;

        DB::transaction(function () use ($kelas, $oldKp, $newPeserta, $validated, $sumber, $sumberText, $request): void {
            $oldKp->update([
                'status' => $validated['old_status'],
                'replaced_by_peserta_id' => $newPeserta->id,
                'alasan_perubahan' => $validated['alasan'],
                'updated_by' => $request->user()?->id,
            ]);

            KelasPeserta::updateOrCreate(
                [
                    'kelas_id' => $kelas->id,
                    'peserta_id' => $newPeserta->id,
                ],
                [
                    'status' => 'aktif',
                    'sumber' => $sumber,
                    'replaces_peserta_id' => $oldKp->peserta_id,
                    'alasan_perubahan' => $validated['alasan'],
                    'updated_by' => $request->user()?->id,
                ]
            );

            // Sinkronkan penempatan Pleno jika kelas berasal dari Pleno
            if ($kelas->pleno_kelas_id) {
                $plenoNama = $kelas->plenoKelas?->nama_kelas ?: $kelas->nama_kelas;

                PlenoPenempatan::updateOrCreate(
                    [
                        'kegiatan_id' => $kelas->kegiatan_id,
                        'peserta_id' => $newPeserta->id,
                    ],
                    [
                        'kelas_id' => $kelas->pleno_kelas_id,
                        'kategori' => 'utama',
                        'catatan' => 'Pengganti di Kelas: '.$validated['alasan'],
                        'last_move_note' => "Pengganti {$oldKp->peserta?->nama} ({$sumberText}) → {$plenoNama} (Utama)",
                        'moved_by' => $request->user()?->id,
                        'moved_at' => now(),
                    ]
                );

                PlenoLog::create([
                    'kegiatan_id' => $kelas->kegiatan_id,
                    'peserta_id' => $newPeserta->id,
                    'from_label' => $sumberText,
                    'to_label' => "{$plenoNama} (Utama - Pengganti di Kelas)",
                    'user_id' => $request->user()?->id,
                    'catatan' => "Menggantikan {$oldKp->peserta?->nama}: {$validated['alasan']}",
                ]);
            }

            KelasLog::create([
                'kelas_id' => $kelas->id,
                'peserta_id' => $newPeserta->id,
                'aksi' => 'ganti_peserta',
                'deskripsi' => "Peserta '{$oldKp->peserta?->nama}' (".($validated['old_status'] === 'mengundurkan_diri' ? 'Mengundurkan Diri' : 'Diganti').") digantikan oleh '{$newPeserta->nama}' dari {$sumberText}.",
                'alasan' => $validated['alasan'],
                'user_id' => $request->user()?->id,
            ]);
        });

        return back()->with('success', "{$oldKp->peserta?->nama} berhasil digantikan oleh {$newPeserta->nama} dan tercatat di log.");
    }

    /**
     * Tambah peserta ke kelas (sebagai Aktif atau Cadangan) dari Pool Seleksi/Pleno.
     */
    public function addPeserta(Request $request, KelasPelatihan $kelas): RedirectResponse
    {
        $validated = $request->validate([
            'peserta_id' => 'required|exists:pemberdayaan_peserta_seleksi,id',
            'status' => 'required|in:aktif,cadangan',
            'sumber' => 'nullable|in:pleno_cadangan,cadangan_kelas_lain,pool_seleksi',
            'alasan' => 'nullable|string|max:500',
        ]);

        $peserta = PesertaSeleksi::where('kegiatan_id', $kelas->kegiatan_id)->findOrFail($validated['peserta_id']);
        $sumber = $validated['sumber'] ?? 'pool_seleksi';

        KelasPeserta::updateOrCreate(
            [
                'kelas_id' => $kelas->id,
                'peserta_id' => $peserta->id,
            ],
            [
                'status' => $validated['status'],
                'sumber' => $sumber,
                'alasan_perubahan' => $validated['alasan'] ?? null,
                'updated_by' => $request->user()?->id,
            ]
        );

        $statusLabel = $validated['status'] === 'aktif' ? 'Peserta Aktif' : 'Cadangan';

        KelasLog::create([
            'kelas_id' => $kelas->id,
            'peserta_id' => $peserta->id,
            'aksi' => 'tambah_peserta',
            'deskripsi' => "Peserta '{$peserta->nama}' ditambahkan ke kelas sebagai {$statusLabel}.",
            'alasan' => $validated['alasan'] ?? null,
            'user_id' => $request->user()?->id,
        ]);

        return back()->with('success', "{$peserta->nama} berhasil ditambahkan sebagai {$statusLabel}.");
    }

    /**
     * Ubah status peserta di dalam kelas (mis. Cadangan -> Aktif, atau Aktif -> Mengundurkan Diri).
     */
    public function updatePesertaStatus(Request $request, KelasPelatihan $kelas, KelasPeserta $kelasPeserta): RedirectResponse
    {
        abort_unless($kelasPeserta->kelas_id === $kelas->id, 404);

        $validated = $request->validate([
            'status' => 'required|in:aktif,cadangan,mengundurkan_diri,diganti',
            'alasan' => 'nullable|string|max:500',
        ]);

        $oldStatus = $kelasPeserta->status;
        $kelasPeserta->update([
            'status' => $validated['status'],
            'alasan_perubahan' => $validated['alasan'] ?? $kelasPeserta->alasan_perubahan,
            'updated_by' => $request->user()?->id,
        ]);

        $pesertaNama = $kelasPeserta->peserta?->nama ?? 'Peserta';

        KelasLog::create([
            'kelas_id' => $kelas->id,
            'peserta_id' => $kelasPeserta->peserta_id,
            'aksi' => 'ubah_status_peserta',
            'deskripsi' => "Status '{$pesertaNama}' diubah dari '{$oldStatus}' menjadi '{$validated['status']}'.",
            'alasan' => $validated['alasan'] ?? null,
            'user_id' => $request->user()?->id,
        ]);

        return back()->with('success', "Status {$pesertaNama} berhasil diperbarui.");
    }

    /**
     * Simpan & verifikasi data Daftar Ulang peserta (Biodata lengkap, Rekening Bank, Foto KTP/KK/Ijazah/Buku Rekening).
     */
    public function updateDaftarUlang(
        Request $request,
        KelasPelatihan $kelas,
        KelasPeserta $kelasPeserta,
        DokumentasiCompressionService $compressor
    ): RedirectResponse {
        abort_unless($kelasPeserta->kelas_id === $kelas->id, 404);

        $validated = $request->validate([
            // Core biodata (PesertaSeleksi)
            'nama' => 'required|string|max:255',
            'nik' => 'nullable|string|max:32',
            'no_hp' => 'nullable|string|max:40',
            'email' => 'nullable|email|max:180',
            'gender' => 'nullable|in:L,P',
            'alamat' => 'nullable|string|max:1000',

            // Daftar ulang & rekening
            'tempat_lahir' => 'nullable|string|max:120',
            'tanggal_lahir' => 'nullable|date',
            'pendidikan_terakhir' => 'nullable|string|max:100',
            'ukuran_baju' => 'nullable|string|max:20',
            'nama_bank' => 'nullable|string|max:100',
            'nomor_rekening' => 'nullable|string|max:80',
            'nama_pemilik_rekening' => 'nullable|string|max:180',
            'status_daftar_ulang' => 'required|in:belum,menunggu_verifikasi,terverifikasi,perlu_perbaikan',
            'catatan_verifikasi' => 'nullable|string|max:1000',

            // Foto / Scan berkas (sudah diluruskan di frontend atau upload langsung)
            'foto_ktp' => 'nullable|file|mimes:jpg,jpeg,png,webp,pdf|max:15360',
            'foto_kk' => 'nullable|file|mimes:jpg,jpeg,png,webp,pdf|max:15360',
            'foto_ijazah' => 'nullable|file|mimes:jpg,jpeg,png,webp,pdf|max:15360',
            'foto_buku_rekening' => 'nullable|file|mimes:jpg,jpeg,png,webp,pdf|max:15360',
        ]);

        $peserta = $kelasPeserta->peserta;
        if ($peserta) {
            $peserta->update([
                'nama' => $validated['nama'],
                'nik' => $validated['nik'] ?? $peserta->nik,
                'no_hp' => $validated['no_hp'] ?? $peserta->no_hp,
                'email' => $validated['email'] ?? $peserta->email,
                'gender' => $validated['gender'] ?? $peserta->gender,
                'alamat' => $validated['alamat'] ?? $peserta->alamat,
            ]);
        }

        $disk = Storage::disk('public');
        $kpUpdate = [
            'tempat_lahir' => $validated['tempat_lahir'] ?? null,
            'tanggal_lahir' => $validated['tanggal_lahir'] ?? null,
            'pendidikan_terakhir' => $validated['pendidikan_terakhir'] ?? null,
            'ukuran_baju' => $validated['ukuran_baju'] ?? null,
            'nama_bank' => $validated['nama_bank'] ?? null,
            'nomor_rekening' => $validated['nomor_rekening'] ?? null,
            'nama_pemilik_rekening' => $validated['nama_pemilik_rekening'] ?? null,
            'status_daftar_ulang' => $validated['status_daftar_ulang'],
            'catatan_verifikasi' => $validated['catatan_verifikasi'] ?? null,
            'updated_by' => $request->user()?->id,
        ];

        if ($validated['status_daftar_ulang'] === 'terverifikasi') {
            $kpUpdate['verified_by'] = $request->user()?->id;
            $kpUpdate['verified_at'] = now();
        }

        $fileFields = [
            'foto_ktp' => 'foto_ktp_path',
            'foto_kk' => 'foto_kk_path',
            'foto_ijazah' => 'foto_ijazah_path',
            'foto_buku_rekening' => 'foto_buku_rekening_path',
        ];

        foreach ($fileFields as $inputKey => $columnName) {
            if ($request->hasFile($inputKey)) {
                $oldPath = $kelasPeserta->{$columnName};
                if ($oldPath && $disk->exists($oldPath)) {
                    $disk->delete($oldPath);
                }

                $compressed = $compressor->storeAndCompress(
                    $request->file($inputKey),
                    $kelas->id,
                    'kelas-daftar-ulang'
                );

                // Jika berupa PDF yang ter-gzip oleh compressor, simpan raw agar bisa dibuka langsung via URL storage
                if ($compressed['storage_encoding'] === 'gzip') {
                    if ($disk->exists($compressed['file_path'])) {
                        $disk->delete($compressed['file_path']);
                    }
                    $kpUpdate[$columnName] = $request->file($inputKey)->store("pemberdayaan/dokumentasi/kelas-daftar-ulang/kegiatan-{$kelas->id}", 'public');
                } else {
                    $kpUpdate[$columnName] = $compressed['file_path'];
                }
            }
        }

        $kelasPeserta->update($kpUpdate);

        $statusLabels = [
            'belum' => 'Belum Daftar Ulang',
            'menunggu_verifikasi' => 'Menunggu Verifikasi',
            'terverifikasi' => 'Terverifikasi',
            'perlu_perbaikan' => 'Perlu Perbaikan',
        ];
        $stLabel = $statusLabels[$validated['status_daftar_ulang']] ?? $validated['status_daftar_ulang'];

        KelasLog::create([
            'kelas_id' => $kelas->id,
            'peserta_id' => $kelasPeserta->peserta_id,
            'aksi' => 'daftar_ulang',
            'deskripsi' => "Data daftar ulang & berkas '{$validated['nama']}' diperbarui (Status: {$stLabel}).",
            'alasan' => $validated['catatan_verifikasi'] ?? null,
            'user_id' => $request->user()?->id,
        ]);

        return back()->with('success', "Data daftar ulang & verifikasi '{$validated['nama']}' berhasil disimpan.");
    }

    /**
     * Update data Kebekerjaan peserta (status kerja, tempat bekerja, jabatan, bidang, tanggal mulai, pendapatan).
     */
    public function updateKebekerjaan(
        Request $request,
        KelasPelatihan $kelas,
        KelasPeserta $kelasPeserta
    ): RedirectResponse {
        abort_unless($kelasPeserta->kelas_id === $kelas->id, 404);

        $validated = $request->validate([
            'status_kebekerjaan' => 'required|in:belum_bekerja,bekerja,wirausaha,magang,lanjut_studi',
            'tempat_bekerja' => 'nullable|string|max:255',
            'jabatan_kerja' => 'nullable|string|max:180',
            'bidang_usaha' => 'nullable|string|max:180',
            'tanggal_mulai_kerja' => 'nullable|date',
            'pendapatan_bulanan' => 'nullable|string|max:100',
            'catatan_kebekerjaan' => 'nullable|string|max:1000',
        ]);

        $kelasPeserta->update([
            ...$validated,
            'kebekerjaan_updated_at' => now(),
            'kebekerjaan_updated_by' => $request->user()?->id,
        ]);

        $pesertaNama = $kelasPeserta->peserta?->nama ?? 'Peserta';
        $infoKerja = $validated['tempat_bekerja']
            ? " ({$validated['status_kebekerjaan']} di {$validated['tempat_bekerja']}".($validated['jabatan_kerja'] ? " — {$validated['jabatan_kerja']}" : '').')'
            : " ({$validated['status_kebekerjaan']})";

        KelasLog::create([
            'kelas_id' => $kelas->id,
            'peserta_id' => $kelasPeserta->peserta_id,
            'aksi' => 'update_kebekerjaan',
            'deskripsi' => "Data kebekerjaan '{$pesertaNama}' diperbarui{$infoKerja}.",
            'alasan' => $validated['catatan_kebekerjaan'] ?? null,
            'user_id' => $request->user()?->id,
        ]);

        return back()->with('success', "Data kebekerjaan '{$pesertaNama}' berhasil diperbarui.");
    }

    /**
     * Tarik peserta tambahan jika ada perubahan baru di Rapat Pleno.
     */
    public function syncFromPleno(Request $request, KelasPelatihan $kelas): RedirectResponse
    {
        if (! $kelas->pleno_kelas_id) {
            return back()->with('error', 'Kelas ini tidak terhubung ke Kelas Rencana Pleno.');
        }

        $penempatan = PlenoPenempatan::where('kelas_id', $kelas->pleno_kelas_id)
            ->whereIn('kategori', ['utama', 'cadangan'])
            ->get();

        $added = 0;
        foreach ($penempatan as $pen) {
            $exists = KelasPeserta::where('kelas_id', $kelas->id)
                ->where('peserta_id', $pen->peserta_id)
                ->exists();

            if (! $exists) {
                KelasPeserta::create([
                    'kelas_id' => $kelas->id,
                    'peserta_id' => $pen->peserta_id,
                    'status' => $pen->kategori === 'utama' ? 'aktif' : 'cadangan',
                    'sumber' => 'sinkron_pleno',
                    'updated_by' => $request->user()?->id,
                ]);
                $added++;
            }
        }

        if ($added > 0) {
            KelasLog::create([
                'kelas_id' => $kelas->id,
                'aksi' => 'sinkron_pleno',
                'deskripsi' => "Sinkronisasi ulang dari Rapat Pleno menambahkan {$added} peserta baru ke kelas.",
                'user_id' => $request->user()?->id,
            ]);
        }

        return back()->with('success', $added > 0
            ? "Berhasil menyinkronkan {$added} peserta baru dari Rapat Pleno."
            : 'Semua peserta dari Rapat Pleno sudah tersinkron di kelas ini.');
    }

    /**
     * Download Full Nominatif Peserta Kelas mengikuti 40 kolom asli transaksi SIAPKerja
     * lengkap dengan proteksi tanda petik (') agar NIK, No HP, Nomor Rekening, & Kode tidak rusak di Excel.
     */
    public function exportNominatif(
        Request $request,
        KelasPelatihan $kelas,
        SiapKerjaExportService $exporter
    ): BinaryFileResponse|StreamedResponse {
        $scope = (string) $request->query('scope', 'aktif'); // aktif | semua
        $format = (string) $request->query('format', 'xlsx'); // xlsx | csv

        $list = $kelas->pesertaKelas()
            ->when($scope === 'aktif', fn ($q) => $q->where('status', 'aktif'))
            ->when($scope === 'aktif_cadangan', fn ($q) => $q->whereIn('status', ['aktif', 'cadangan']))
            ->with('peserta')
            ->orderByRaw("CASE status WHEN 'aktif' THEN 1 WHEN 'cadangan' THEN 2 ELSE 3 END")
            ->orderBy('id')
            ->get();

        $slug = Str::slug($kelas->program_pelatihan ?: $kelas->nama_kelas) ?: 'kelas-'.$kelas->id;
        $batchSlug = $kelas->batch ? '-'.Str::slug($kelas->batch) : '';
        $filenameBase = 'Nominatif-SIAPKerja-'.$slug.$batchSlug.'-'.now()->format('Ymd-His');

        return $exporter->exportKelasNominatif($kelas, $list, $format, $filenameBase);
    }

    /**
     * Tunjuk atau ganti Ketua Kelas untuk akses halaman upload dokumentasi harian.
     */
    public function setKetuaKelas(Request $request, KelasPelatihan $kelas): RedirectResponse
    {
        $validated = $request->validate([
            'ketua_kelas_peserta_id' => 'nullable|exists:pemberdayaan_peserta_seleksi,id',
        ]);

        $pesertaId = $validated['ketua_kelas_peserta_id'] ?? null;
        $pesertaNama = '-';

        if ($pesertaId) {
            $existsInKelas = $kelas->pesertaKelas()
                ->where('peserta_id', $pesertaId)
                ->where('status', 'aktif')
                ->with('peserta')
                ->first();

            if (! $existsInKelas) {
                return back()->with('error', 'Ketua Kelas harus berasal dari peserta aktif pada kelas ini.');
            }
            $pesertaNama = $existsInKelas->peserta?->nama ?? '-';
        }

        $kelas->update(['ketua_kelas_peserta_id' => $pesertaId]);

        KelasLog::create([
            'kelas_id' => $kelas->id,
            'peserta_id' => $pesertaId,
            'aksi' => 'set_ketua_kelas',
            'deskripsi' => $pesertaId
                ? "Peserta '{$pesertaNama}' ditunjuk sebagai Ketua Kelas untuk upload dokumentasi harian."
                : 'Penunjukan Ketua Kelas dikosongkan.',
            'user_id' => $request->user()?->id,
        ]);

        return back()->with('success', $pesertaId
            ? "{$pesertaNama} berhasil ditunjuk sebagai Ketua Kelas."
            : 'Ketua Kelas berhasil dilepas.');
    }

    /**
     * Kelola Sertifikat Penyelenggara & Sertifikat LSP peserta (nomor, softfile, status siap, pengambilan, bukti foto).
     */
    public function updateSertifikat(
        Request $request,
        KelasPelatihan $kelas,
        KelasPeserta $kelasPeserta,
        DokumentasiCompressionService $compressor
    ): RedirectResponse {
        abort_unless($kelasPeserta->kelas_id === $kelas->id, 404);

        $validated = $request->validate([
            'sertifikat_penyelenggara_nomor' => 'nullable|string|max:150',
            'sertifikat_penyelenggara_ready' => 'nullable|boolean',
            'sertifikat_penyelenggara_diambil' => 'nullable|boolean',
            'sertifikat_penyelenggara_penerima' => 'nullable|string|max:180',
            'sertifikat_penyelenggara_file' => 'nullable|file|mimes:pdf,jpg,jpeg,png,webp|max:15360',
            'sertifikat_penyelenggara_bukti' => 'nullable|file|mimes:jpg,jpeg,png,webp,pdf|max:15360',

            'sertifikat_lsp_nomor' => 'nullable|string|max:150',
            'sertifikat_lsp_ready' => 'nullable|boolean',
            'sertifikat_lsp_diambil' => 'nullable|boolean',
            'sertifikat_lsp_penerima' => 'nullable|string|max:180',
            'sertifikat_lsp_file' => 'nullable|file|mimes:pdf,jpg,jpeg,png,webp|max:15360',
            'sertifikat_lsp_bukti' => 'nullable|file|mimes:jpg,jpeg,png,webp,pdf|max:15360',

            'sertifikat_catatan' => 'nullable|string|max:1000',
        ]);

        $disk = Storage::disk('public');
        $pesertaNama = $kelasPeserta->peserta?->nama ?? 'Peserta';

        $penyelenggaraDiambil = (bool) ($validated['sertifikat_penyelenggara_diambil'] ?? false);
        $lspDiambil = (bool) ($validated['sertifikat_lsp_diambil'] ?? false);

        $update = [
            'sertifikat_penyelenggara_nomor' => $validated['sertifikat_penyelenggara_nomor'] ?? null,
            'sertifikat_penyelenggara_ready' => (bool) ($validated['sertifikat_penyelenggara_ready'] ?? false) || $penyelenggaraDiambil,
            'sertifikat_penyelenggara_penerima' => $penyelenggaraDiambil
                ? ($validated['sertifikat_penyelenggara_penerima'] ?: $pesertaNama)
                : null,
            'sertifikat_penyelenggara_diambil_at' => $penyelenggaraDiambil
                ? ($kelasPeserta->sertifikat_penyelenggara_diambil_at ?? now())
                : null,

            'sertifikat_lsp_nomor' => $validated['sertifikat_lsp_nomor'] ?? null,
            'sertifikat_lsp_ready' => (bool) ($validated['sertifikat_lsp_ready'] ?? false) || $lspDiambil,
            'sertifikat_lsp_penerima' => $lspDiambil
                ? ($validated['sertifikat_lsp_penerima'] ?: $pesertaNama)
                : null,
            'sertifikat_lsp_diambil_at' => $lspDiambil
                ? ($kelasPeserta->sertifikat_lsp_diambil_at ?? now())
                : null,

            'sertifikat_catatan' => $validated['sertifikat_catatan'] ?? null,
            'updated_by' => $request->user()?->id,
        ];

        $fileMappings = [
            'sertifikat_penyelenggara_file' => 'sertifikat_penyelenggara_file_path',
            'sertifikat_penyelenggara_bukti' => 'sertifikat_penyelenggara_bukti_path',
            'sertifikat_lsp_file' => 'sertifikat_lsp_file_path',
            'sertifikat_lsp_bukti' => 'sertifikat_lsp_bukti_path',
        ];

        foreach ($fileMappings as $inputKey => $colName) {
            if ($request->hasFile($inputKey)) {
                $oldPath = $kelasPeserta->{$colName};
                if ($oldPath && $disk->exists($oldPath)) {
                    $disk->delete($oldPath);
                }

                $compressed = $compressor->storeAndCompress(
                    $request->file($inputKey),
                    $kelas->id,
                    'kelas-sertifikat'
                );

                if ($compressed['storage_encoding'] === 'gzip') {
                    if ($disk->exists($compressed['file_path'])) {
                        $disk->delete($compressed['file_path']);
                    }
                    $update[$colName] = $request->file($inputKey)->store("pemberdayaan/dokumentasi/kelas-sertifikat/kegiatan-{$kelas->id}", 'public');
                } else {
                    $update[$colName] = $compressed['file_path'];
                }
            }
        }

        $kelasPeserta->update($update);

        KelasLog::create([
            'kelas_id' => $kelas->id,
            'peserta_id' => $kelasPeserta->peserta_id,
            'aksi' => 'update_sertifikat',
            'deskripsi' => "Data Sertifikat Penyelenggara & LSP '{$pesertaNama}' diperbarui oleh admin.",
            'alasan' => $validated['sertifikat_catatan'] ?? null,
            'user_id' => $request->user()?->id,
        ]);

        return back()->with('success', "Data sertifikat '{$pesertaNama}' berhasil disimpan.");
    }

    /**
     * Tandai massal Sertifikat Penyelenggara / Sertifikat LSP sudah siap diambil untuk seluruh peserta aktif.
     */
    public function bulkSetSertifikatReady(Request $request, KelasPelatihan $kelas): RedirectResponse
    {
        $validated = $request->validate([
            'jenis' => 'required|in:penyelenggara,lsp',
            'ready' => 'required|boolean',
        ]);

        $col = $validated['jenis'] === 'lsp' ? 'sertifikat_lsp_ready' : 'sertifikat_penyelenggara_ready';
        $label = $validated['jenis'] === 'lsp' ? 'Sertifikat LSP' : 'Sertifikat Penyelenggara';

        $kelas->pesertaKelas()
            ->where('status', 'aktif')
            ->update([$col => $validated['ready']]);

        $stateText = $validated['ready'] ? 'Siap Diambil' : 'Belum Siap';
        KelasLog::create([
            'kelas_id' => $kelas->id,
            'aksi' => 'bulk_sertifikat_ready',
            'deskripsi' => "{$label} seluruh peserta aktif ditandai '{$stateText}'.",
            'user_id' => $request->user()?->id,
        ]);

        return back()->with('success', "{$label} seluruh peserta aktif ditandai {$stateText}.");
    }

    // =========================================================================
    // SK PENYELENGGARA (TEMPLATE .DOCX -> DRAFT SRIKANDI -> UPLOAD SK FIX)
    // =========================================================================

    public function uploadSkTemplate(Request $request, KelasPelatihan $kelas, DocxTemplateService $docxService): RedirectResponse
    {
        $validated = $request->validate([
            'sk_template' => 'required|file|mimes:docx|max:10240',
            'sk_nomor' => 'nullable|string|max:150',
        ]);

        if ($kelas->sk_template_path && Storage::disk('public')->exists($kelas->sk_template_path)) {
            Storage::disk('public')->delete($kelas->sk_template_path);
        }

        $templatePath = $request->file('sk_template')->store('pemberdayaan/kelas/sk-templates', 'public');

        $kelas->update([
            'sk_template_path' => $templatePath,
            'sk_nomor' => $validated['sk_nomor'] ?? $kelas->sk_nomor,
        ]);

        try {
            $docxService->generateKelasSkDraft($kelas);
        } catch (RuntimeException $e) {
            return back()->with('error', 'Template tersimpan, namun gagal generate Draft SK Penyelenggara: '.$e->getMessage());
        }

        KelasLog::create([
            'kelas_id' => $kelas->id,
            'aksi' => 'upload_sk_template',
            'deskripsi' => 'Template SK Penyelenggara (.docx) diupload & Draft siap SRIKANDI otomatis digenerate.',
            'user_id' => $request->user()?->id,
        ]);

        return back()->with('success', 'Template SK Penyelenggara berhasil diupload & Draft siap SRIKANDI otomatis dibuat.');
    }

    public function regenerateSkDraft(Request $request, KelasPelatihan $kelas, DocxTemplateService $docxService): RedirectResponse
    {
        if (! $kelas->sk_template_path || ! Storage::disk('public')->exists($kelas->sk_template_path)) {
            return back()->with('error', 'Template SK Penyelenggara (.docx) belum diupload.');
        }

        $validated = $request->validate([
            'sk_nomor' => 'nullable|string|max:150',
        ]);

        if (array_key_exists('sk_nomor', $validated) && $validated['sk_nomor'] !== null) {
            $kelas->update(['sk_nomor' => $validated['sk_nomor']]);
        }

        try {
            $docxService->generateKelasSkDraft($kelas);
        } catch (RuntimeException $e) {
            return back()->with('error', 'Gagal generate ulang Draft SK Penyelenggara: '.$e->getMessage());
        }

        KelasLog::create([
            'kelas_id' => $kelas->id,
            'aksi' => 'regenerate_sk',
            'deskripsi' => 'Draft SK Penyelenggara (.docx) digenerate ulang dengan data peserta/kelas terbaru.',
            'user_id' => $request->user()?->id,
        ]);

        return back()->with('success', 'Draft SK Penyelenggara berhasil digenerate ulang.');
    }

    public function downloadSkDraft(KelasPelatihan $kelas): BinaryFileResponse
    {
        if (! $kelas->sk_draft_path || ! Storage::disk('public')->exists($kelas->sk_draft_path)) {
            abort(404, 'Draft SK Penyelenggara belum tersedia.');
        }

        $slug = Str::slug($kelas->program_pelatihan ?: $kelas->nama_kelas) ?: 'kelas-'.$kelas->id;

        return response()->download(
            Storage::disk('public')->path($kelas->sk_draft_path),
            'Draft-SK-Penyelenggara-SRIKANDI-'.$slug.'.docx'
        );
    }

    public function uploadSkFinal(Request $request, KelasPelatihan $kelas): RedirectResponse
    {
        $validated = $request->validate([
            'sk_final' => 'required|file|mimes:pdf,docx|max:15360',
            'sk_nomor' => 'nullable|string|max:150',
        ]);

        if ($kelas->sk_final_path && Storage::disk('public')->exists($kelas->sk_final_path)) {
            Storage::disk('public')->delete($kelas->sk_final_path);
        }

        $finalPath = $request->file('sk_final')->store('pemberdayaan/kelas/sk-final', 'public');

        $updateData = [
            'sk_final_path' => $finalPath,
            'sk_final_uploaded_at' => now(),
        ];

        if (! empty($validated['sk_nomor'])) {
            $updateData['sk_nomor'] = $validated['sk_nomor'];
        }

        $kelas->update($updateData);

        KelasLog::create([
            'kelas_id' => $kelas->id,
            'aksi' => 'upload_sk_final',
            'deskripsi' => 'File SK Penyelenggara Final (Fix) diupload dan tersimpan.',
            'user_id' => $request->user()?->id,
        ]);

        return back()->with('success', 'File SK Penyelenggara Final (Fix) berhasil disimpan.');
    }

    public function downloadSkFinal(KelasPelatihan $kelas): BinaryFileResponse
    {
        if (! $kelas->sk_final_path || ! Storage::disk('public')->exists($kelas->sk_final_path)) {
            abort(404, 'File SK Penyelenggara Final belum tersedia.');
        }

        $ext = pathinfo($kelas->sk_final_path, PATHINFO_EXTENSION) ?: 'pdf';
        $slug = Str::slug($kelas->program_pelatihan ?: $kelas->nama_kelas) ?: 'kelas-'.$kelas->id;

        return response()->download(
            Storage::disk('public')->path($kelas->sk_final_path),
            'SK-Penyelenggara-Final-'.$slug.'.'.$ext
        );
    }

    // =========================================================================
    // TEMPLATE & GENERATE DAFTAR HADIR (.DOCX)
    // =========================================================================

    public function uploadDaftarHadirTemplate(Request $request, KelasPelatihan $kelas, DocxTemplateService $docxService): RedirectResponse
    {
        $request->validate([
            'daftar_hadir_template' => 'required|file|mimes:docx|max:10240',
        ]);

        if ($kelas->daftar_hadir_template_path && Storage::disk('public')->exists($kelas->daftar_hadir_template_path)) {
            Storage::disk('public')->delete($kelas->daftar_hadir_template_path);
        }

        $templatePath = $request->file('daftar_hadir_template')->store('pemberdayaan/kelas/daftar-hadir-templates', 'public');

        $kelas->update([
            'daftar_hadir_template_path' => $templatePath,
        ]);

        try {
            $docxService->generateKelasDaftarHadir($kelas);
        } catch (RuntimeException $e) {
            return back()->with('error', 'Template Daftar Hadir tersimpan, namun gagal generate: '.$e->getMessage());
        }

        KelasLog::create([
            'kelas_id' => $kelas->id,
            'aksi' => 'generate_daftar_hadir',
            'deskripsi' => 'Template Daftar Hadir (.docx) diupload & Daftar Hadir peserta otomatis digenerate.',
            'user_id' => $request->user()?->id,
        ]);

        return back()->with('success', 'Template Daftar Hadir berhasil diupload & Daftar Hadir peserta otomatis digenerate.');
    }

    public function regenerateDaftarHadir(Request $request, KelasPelatihan $kelas, DocxTemplateService $docxService): RedirectResponse
    {
        if (! $kelas->daftar_hadir_template_path || ! Storage::disk('public')->exists($kelas->daftar_hadir_template_path)) {
            return back()->with('error', 'Template Daftar Hadir (.docx) belum diupload.');
        }

        try {
            $docxService->generateKelasDaftarHadir($kelas);
        } catch (RuntimeException $e) {
            return back()->with('error', 'Gagal generate ulang Daftar Hadir: '.$e->getMessage());
        }

        KelasLog::create([
            'kelas_id' => $kelas->id,
            'aksi' => 'generate_daftar_hadir',
            'deskripsi' => 'Daftar Hadir (.docx) digenerate ulang dengan daftar peserta aktif terbaru.',
            'user_id' => $request->user()?->id,
        ]);

        return back()->with('success', 'Daftar Hadir berhasil digenerate ulang dengan data peserta terbaru.');
    }

    public function downloadDaftarHadir(KelasPelatihan $kelas): BinaryFileResponse
    {
        if (! $kelas->daftar_hadir_generated_path || ! Storage::disk('public')->exists($kelas->daftar_hadir_generated_path)) {
            abort(404, 'File Daftar Hadir belum tersedia.');
        }

        $slug = Str::slug($kelas->program_pelatihan ?: $kelas->nama_kelas) ?: 'kelas-'.$kelas->id;

        return response()->download(
            Storage::disk('public')->path($kelas->daftar_hadir_generated_path),
            'Daftar-Hadir-'.$slug.'.docx'
        );
    }

    public function uploadDaftarHadirFinal(Request $request, KelasPelatihan $kelas): RedirectResponse
    {
        $request->validate([
            'daftar_hadir_final' => 'required|file|mimes:pdf,docx,jpg,jpeg,png,webp|max:20480',
        ]);

        if ($kelas->daftar_hadir_final_path && Storage::disk('public')->exists($kelas->daftar_hadir_final_path)) {
            Storage::disk('public')->delete($kelas->daftar_hadir_final_path);
        }

        $finalPath = $request->file('daftar_hadir_final')->store('pemberdayaan/kelas/daftar-hadir-final', 'public');

        $kelas->update([
            'daftar_hadir_final_path' => $finalPath,
            'daftar_hadir_final_uploaded_at' => now(),
        ]);

        KelasLog::create([
            'kelas_id' => $kelas->id,
            'aksi' => 'upload_daftar_hadir_final',
            'deskripsi' => 'File Daftar Hadir Fix (sudah ditandatangani/final) diupload dan tersimpan.',
            'user_id' => $request->user()?->id,
        ]);

        return back()->with('success', 'File Daftar Hadir Fix berhasil disimpan.');
    }

    public function downloadDaftarHadirFinal(KelasPelatihan $kelas): BinaryFileResponse
    {
        if (! $kelas->daftar_hadir_final_path || ! Storage::disk('public')->exists($kelas->daftar_hadir_final_path)) {
            abort(404, 'File Daftar Hadir Fix belum tersedia.');
        }

        $ext = pathinfo($kelas->daftar_hadir_final_path, PATHINFO_EXTENSION) ?: 'pdf';
        $slug = Str::slug($kelas->program_pelatihan ?: $kelas->nama_kelas) ?: 'kelas-'.$kelas->id;

        return response()->download(
            Storage::disk('public')->path($kelas->daftar_hadir_final_path),
            'Daftar-Hadir-Fix-'.$slug.'.'.$ext
        );
    }

    // =========================================================================
    // DRIVE BERKAS ADMINISTRASI, PENYELENGGARA & INSTRUKTUR + GENERATOR 13 FILE
    // =========================================================================

    /**
     * Upload file ke Drive Kelas:
     * - Mode 'wajib' (default): nama file WAJIB sesuai salah satu dari 13 nama dokumen wajib (atau target_slot_kode) agar tertandai selesai.
     * - Mode 'pendukung': berkas tambahan / materi mengajar instruktur (modul, silabus, PPT, CV, dll.) bebas nama.
     */
    public function uploadDriveFiles(
        Request $request,
        KelasPelatihan $kelas,
        DokumentasiCompressionService $compressor
    ): RedirectResponse {
        $validated = $request->validate([
            'mode' => 'nullable|in:wajib,pendukung',
            'target_slot_kode' => 'nullable|string|max:60',
            'judul' => 'nullable|string|max:255',
            'keterangan' => 'nullable|string|max:1000',
            'sk_nomor' => 'nullable|string|max:150',
            'files' => 'required|array|min:1|max:25',
            'files.*' => 'required|file|max:51200',
        ]);

        $mode = $validated['mode'] ?? 'wajib';
        $targetSlotKode = trim((string) ($validated['target_slot_kode'] ?? ''));
        $customJudul = trim((string) ($validated['judul'] ?? ''));
        $keterangan = $validated['keterangan'] ?? null;
        $uploadedFiles = $request->file('files', []);

        if ($mode === 'pendukung') {
            $savedCount = 0;
            foreach ($uploadedFiles as $idx => $file) {
                if (! $file || ! $file->isValid()) {
                    continue;
                }

                $result = $compressor->storeAndCompress($file, $kelas->id, 'kelas-instruktur');
                $defaultJudul = pathinfo($result['original_name'], PATHINFO_FILENAME) ?: 'Materi Instruktur';
                $judul = $customJudul !== ''
                    ? (count($uploadedFiles) > 1 ? "{$customJudul} (".($idx + 1).')' : $customJudul)
                    : $defaultJudul;

                KelasDokumen::create([
                    'kelas_id' => $kelas->id,
                    'jenis' => 'instruktur',
                    'slot_kode' => null,
                    'judul' => $judul,
                    'keterangan' => $keterangan,
                    'kategori' => $result['kategori'],
                    'file_path' => $result['file_path'],
                    'original_name' => $result['original_name'],
                    'stored_name' => $result['stored_name'],
                    'mime_type' => $result['mime_type'],
                    'original_size' => $result['original_size'],
                    'compressed_size' => $result['compressed_size'],
                    'compression_method' => $result['compression_method'],
                    'storage_encoding' => $result['storage_encoding'],
                    'uploaded_by' => $request->user()?->id,
                ]);
                $savedCount++;
            }

            KelasLog::create([
                'kelas_id' => $kelas->id,
                'aksi' => 'upload_drive_pendukung',
                'deskripsi' => "{$savedCount} file Materi / Berkas Pendukung Instruktur ditambahkan ke Drive Kelas.",
                'user_id' => $request->user()?->id,
            ]);

            return back()->with('success', "{$savedCount} file Materi / Pendukung Instruktur berhasil disimpan ke Drive.");
        }

        // MODE WAJIB: nama file harus sesuai nama dokumen wajib agar tertandai selesai
        if ($targetSlotKode !== '') {
            $targetSlot = KelasDriveGeneratorService::findSlot($targetSlotKode);
            if (! $targetSlot) {
                return back()->with('error', 'Slot dokumen wajib tidak dikenali.');
            }

            foreach ($uploadedFiles as $file) {
                if (! $file || ! $file->isValid()) {
                    continue;
                }
                $origName = $file->getClientOriginalName();
                if (! KelasDriveGeneratorService::doesFilenameMatchSlot($origName, $targetSlotKode)) {
                    return back()->with(
                        'error',
                        "Nama file \"{$origName}\" tidak sesuai! Harap beri nama file yang memuat \"{$targetSlot['nama']}\" (contoh: \"{$targetSlot['nama']}.pdf\") agar tertandai selesai."
                    );
                }
            }
        }

        $matchedQueue = [];
        $unmatchedNames = [];

        foreach ($uploadedFiles as $file) {
            if (! $file || ! $file->isValid()) {
                continue;
            }

            $origName = $file->getClientOriginalName();
            $resolvedKode = $targetSlotKode !== ''
                ? $targetSlotKode
                : KelasDriveGeneratorService::matchSlotByFilename($origName);

            if (! $resolvedKode) {
                $unmatchedNames[] = $origName;

                continue;
            }

            $slotMeta = KelasDriveGeneratorService::findSlot($resolvedKode);
            if (! $slotMeta) {
                $unmatchedNames[] = $origName;

                continue;
            }

            $matchedQueue[] = [
                'file' => $file,
                'kode' => $resolvedKode,
                'slot' => $slotMeta,
            ];
        }

        if ($matchedQueue === []) {
            $badList = implode(', ', array_slice($unmatchedNames, 0, 5));

            return back()->with(
                'error',
                "Gagal menandai selesai: Nama file ({$badList}) tidak cocok dengan 13 nama dokumen wajib Drive. Pastikan nama file sesuai nama dokumen (contoh: \"SK Penyelenggara.pdf\", \"Daftar Hadir Peserta.pdf\", \"Tanda Terima Baju Praktik.pdf\")."
            );
        }

        $completedNames = [];
        foreach ($matchedQueue as $item) {
            $file = $item['file'];
            $slotKode = $item['kode'];
            $slotMeta = $item['slot'];

            $result = $compressor->storeAndCompress($file, $kelas->id, 'kelas-drive');
            $baseTitle = pathinfo($result['original_name'], PATHINFO_FILENAME) ?: $slotMeta['nama'];

            KelasDokumen::create([
                'kelas_id' => $kelas->id,
                'jenis' => 'drive_kelas',
                'slot_kode' => $slotKode,
                'judul' => $baseTitle,
                'keterangan' => $keterangan,
                'kategori' => $result['kategori'],
                'file_path' => $result['file_path'],
                'original_name' => $result['original_name'],
                'stored_name' => $result['stored_name'],
                'mime_type' => $result['mime_type'],
                'original_size' => $result['original_size'],
                'compressed_size' => $result['compressed_size'],
                'compression_method' => $result['compression_method'],
                'storage_encoding' => $result['storage_encoding'],
                'uploaded_by' => $request->user()?->id,
            ]);

            if ($slotKode === 'sk_penyelenggara' && ! empty($validated['sk_nomor'])) {
                $kelas->update(['sk_nomor' => $validated['sk_nomor']]);
            }

            $completedNames[] = $slotMeta['nama'];
        }

        $uniqueCompleted = array_values(array_unique($completedNames));
        $summaryNames = implode(', ', $uniqueCompleted);

        KelasLog::create([
            'kelas_id' => $kelas->id,
            'aksi' => 'upload_drive_wajib',
            'deskripsi' => count($matchedQueue)." file berkas wajib Drive berhasil diupload & ditandai selesai ({$summaryNames}).",
            'user_id' => $request->user()?->id,
        ]);

        if ($unmatchedNames !== []) {
            $rejectedList = implode(', ', $unmatchedNames);

            return back()
                ->with('success', count($matchedQueue)." berkas sesuai nama berhasil ditandai selesai: {$summaryNames}.")
                ->with('error', count($unmatchedNames)." file ditolak karena namanya tidak sesuai nama dokumen wajib: {$rejectedList}.");
        }

        return back()->with('success', "Berkas berhasil masuk Drive & ditandai selesai: {$summaryNames}.");
    }

    /**
     * Generate & download 1 file Word (.docx) dari 13 jenis dokumen Generator Kelas.
     */
    public function generateDriveDocx(
        Request $request,
        KelasPelatihan $kelas,
        string $slotKode,
        KelasDriveGeneratorService $generator,
        DocxTemplateService $docxService
    ): BinaryFileResponse {
        $slot = KelasDriveGeneratorService::findSlot($slotKode);
        abort_unless($slot !== null, 404, 'Jenis dokumen generator tidak ditemukan.');

        $mode = $request->query('mode') === 'standar' ? 'standar' : 'auto';
        $skNomor = trim((string) $request->query('sk_nomor', ''));

        if ($slotKode === 'sk_penyelenggara' && $skNomor !== '' && $request->user()?->hasRole(['super_admin', 'admin_pemberdayaan'])) {
            $kelas->update(['sk_nomor' => $skNomor]);
        }

        $generated = $generator->generateSingleDocx($kelas, $slotKode, $docxService, $mode);

        KelasLog::create([
            'kelas_id' => $kelas->id,
            'aksi' => 'generate_dokumen_drive',
            'deskripsi' => "Generate file '{$slot['nama']}' (.docx) melalui Generator Drive Kelas.",
            'user_id' => $request->user()?->id,
        ]);

        $keepOnDisk = in_array($slotKode, ['sk_penyelenggara', 'daftar_hadir_peserta'], true);

        return response()
            ->download($generated['full_path'], $generated['download_name'])
            ->deleteFileAfterSend(! $keepOnDisk);
    }

    /**
     * Generate sekaligus seluruh 13 dokumen (.docx) dalam 1 paket arsip (.zip).
     */
    public function generateDriveZip(
        Request $request,
        KelasPelatihan $kelas,
        KelasDriveGeneratorService $generator,
        DocxTemplateService $docxService
    ): BinaryFileResponse {
        $zipResult = $generator->generateAllZip($kelas, $docxService);

        KelasLog::create([
            'kelas_id' => $kelas->id,
            'aksi' => 'generate_paket_drive',
            'deskripsi' => 'Generate Paket Lengkap 13 Dokumen Kelas (.zip) melalui Generator Drive Kelas.',
            'user_id' => $request->user()?->id,
        ]);

        return response()
            ->download($zipResult['full_path'], $zipResult['download_name'])
            ->deleteFileAfterSend(true);
    }

    /**
     * Simpan / ganti Template Custom (.docx) untuk salah satu dari 13 jenis dokumen Generator.
     */
    public function uploadGeneratorTemplate(
        Request $request,
        KelasPelatihan $kelas,
        string $slotKode
    ): RedirectResponse {
        $slot = KelasDriveGeneratorService::findSlot($slotKode);
        abort_unless($slot !== null, 404);

        $request->validate([
            'template_file' => 'required|file|mimes:docx|max:10240',
        ]);

        $disk = Storage::disk('public');
        $disk->makeDirectory('pemberdayaan/kelas/master-templates');
        $relPath = KelasDriveGeneratorService::masterTemplateRelativePath($slotKode);

        if ($disk->exists($relPath)) {
            $disk->delete($relPath);
        }

        $request->file('template_file')->storeAs(
            'pemberdayaan/kelas/master-templates',
            $slotKode.'.docx',
            'public'
        );

        KelasLog::create([
            'kelas_id' => $kelas->id,
            'aksi' => 'upload_template_generator',
            'deskripsi' => "Template custom (.docx) untuk generator '{$slot['nama']}' diperbarui.",
            'user_id' => $request->user()?->id,
        ]);

        return back()->with('success', "Template custom (.docx) untuk '{$slot['nama']}' berhasil disimpan.");
    }

    /**
     * Reset / hapus Template Custom (.docx) agar kembali memakai format standar otomatis.
     */
    public function resetGeneratorTemplate(
        Request $request,
        KelasPelatihan $kelas,
        string $slotKode
    ): RedirectResponse {
        $slot = KelasDriveGeneratorService::findSlot($slotKode);
        abort_unless($slot !== null, 404);

        $disk = Storage::disk('public');
        $relPath = KelasDriveGeneratorService::masterTemplateRelativePath($slotKode);

        if ($disk->exists($relPath)) {
            $disk->delete($relPath);
        }

        KelasLog::create([
            'kelas_id' => $kelas->id,
            'aksi' => 'reset_template_generator',
            'deskripsi' => "Template custom generator '{$slot['nama']}' direset ke format standar otomatis.",
            'user_id' => $request->user()?->id,
        ]);

        return back()->with('success', "Generator '{$slot['nama']}' dikembalikan ke format standar otomatis.");
    }

    // =========================================================================
    // DOKUMEN INSTRUKTUR / DOKUMENTASI / LAPORAN (MULTI-FILE & TERKOMPRES RINGAN)
    // =========================================================================

    public function storeDokumen(
        Request $request,
        KelasPelatihan $kelas,
        DokumentasiCompressionService $compressor
    ): RedirectResponse {
        $isLaporanPdf = $request->input('jenis') === 'laporan_pelatihan';

        $validated = $request->validate([
            'jenis' => 'nullable|in:instruktur,dokumentasi,penyelenggara,laporan_pelatihan',
            'tanggal_dokumentasi' => 'nullable|date',
            'hari_ke' => 'nullable|integer|min:1|max:365',
            'judul' => 'nullable|string|max:255',
            'keterangan' => 'nullable|string|max:1000',
            'files' => 'required|array|min:1|max:20',
            'files.*' => $isLaporanPdf ? 'required|file|mimes:pdf|max:51200' : 'required|file|max:51200',
        ], [
            'files.*.mimes' => 'Seluruh Laporan Pelatihan Fix wajib dalam format PDF (.pdf).',
        ]);

        $jenis = $validated['jenis'] ?? 'instruktur';
        $customJudul = trim((string) ($validated['judul'] ?? ''));
        $keterangan = $validated['keterangan'] ?? null;
        $uploadedFiles = $request->file('files', []);

        $count = 0;
        foreach ($uploadedFiles as $idx => $file) {
            if (! $file || ! $file->isValid()) {
                continue;
            }

            $result = $compressor->storeAndCompress($file, $kelas->id, 'kelas-'.$jenis);
            $defaultJudul = pathinfo($result['original_name'], PATHINFO_FILENAME) ?: 'Dokumen';
            $judul = $customJudul !== ''
                ? (count($uploadedFiles) > 1 ? "{$customJudul} (".($idx + 1).')' : $customJudul)
                : $defaultJudul;

            KelasDokumen::create([
                'kelas_id' => $kelas->id,
                'jenis' => $jenis,
                'tanggal_dokumentasi' => $jenis === 'dokumentasi' ? ($validated['tanggal_dokumentasi'] ?? now()->toDateString()) : null,
                'hari_ke' => $jenis === 'dokumentasi' ? ($validated['hari_ke'] ?? null) : null,
                'judul' => $judul,
                'keterangan' => $keterangan,
                'kategori' => $result['kategori'],
                'file_path' => $result['file_path'],
                'original_name' => $result['original_name'],
                'stored_name' => $result['stored_name'],
                'mime_type' => $result['mime_type'],
                'original_size' => $result['original_size'],
                'compressed_size' => $result['compressed_size'],
                'compression_method' => $result['compression_method'],
                'storage_encoding' => $result['storage_encoding'],
                'uploaded_by' => $request->user()?->id,
            ]);

            $count++;
        }

        $jenisLabel = match ($jenis) {
            'laporan_pelatihan' => 'Laporan Pelatihan Fix (PDF)',
            'dokumentasi' => 'Dokumentasi Pelatihan',
            'instruktur' => 'Dokumen Instruktur',
            default => $jenis,
        };

        KelasLog::create([
            'kelas_id' => $kelas->id,
            'aksi' => 'upload_'.$jenis,
            'deskripsi' => "{$count} file {$jenisLabel} diupload & dikompres ringan.",
            'user_id' => $request->user()?->id,
        ]);

        return back()->with('success', "{$count} file {$jenisLabel} berhasil diupload & tersimpan ringan.");
    }

    public function previewDokumen(KelasDokumen $dokumen): BinaryFileResponse|StreamedResponse
    {
        return $this->serveDokumen($dokumen, 'inline');
    }

    public function downloadDokumen(KelasDokumen $dokumen): BinaryFileResponse|StreamedResponse
    {
        return $this->serveDokumen($dokumen, 'attachment');
    }

    public function destroyDokumen(Request $request, KelasDokumen $dokumen): RedirectResponse
    {
        $kelasId = $dokumen->kelas_id;
        $judul = $dokumen->judul;

        if ($dokumen->file_path && Storage::disk('public')->exists($dokumen->file_path)) {
            Storage::disk('public')->delete($dokumen->file_path);
        }

        $dokumen->delete();

        KelasLog::create([
            'kelas_id' => $kelasId,
            'aksi' => 'hapus_dokumen',
            'deskripsi' => "Dokumen '{$judul}' dihapus.",
            'user_id' => $request->user()?->id,
        ]);

        return back()->with('success', 'Dokumen berhasil dihapus.');
    }

    private function serveDokumen(KelasDokumen $dokumen, string $disposition): BinaryFileResponse|StreamedResponse
    {
        $disk = Storage::disk('public');
        if (! $dokumen->file_path || ! $disk->exists($dokumen->file_path)) {
            abort(404, 'File dokumen tidak ditemukan.');
        }

        $fullPath = $disk->path($dokumen->file_path);
        $filename = str_replace(['"', "\r", "\n"], '', $dokumen->stored_name ?: $dokumen->original_name);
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
            }, 200, [
                'Content-Type' => $mime,
                'Content-Disposition' => "{$disposition}; filename=\"{$filename}\"",
                'Cache-Control' => 'private, max-age=3600',
            ]);
        }

        if ($disposition === 'inline') {
            return response()->file($fullPath, [
                'Content-Type' => $mime,
                'Content-Disposition' => "inline; filename=\"{$filename}\"",
            ]);
        }

        return response()->download($fullPath, $filename, [
            'Content-Type' => $mime,
        ]);
    }
}
