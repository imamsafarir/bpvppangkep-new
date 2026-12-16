<?php

namespace Modules\Pemberdayaan\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Pemberdayaan\Models\MejaSeleksi;
use Modules\Pemberdayaan\Models\PertanyaanSeleksi;
use Modules\Pemberdayaan\Models\PesertaSeleksi;
use Modules\Pemberdayaan\Models\TimSeleksi;
use Modules\Pemberdayaan\Services\SiapKerjaImportService;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SeleksiController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();
        $canManage = $user ? $user->hasRole(['super_admin', 'admin_pemberdayaan']) : false;

        $search = trim((string) $request->query('search', ''));
        $status = (string) $request->query('status', '');

        $pesertaQuery = PesertaSeleksi::query()
            ->with(['meja', 'penilai:id,name'])
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('nama', 'like', "%{$search}%")
                        ->orWhere('nik', 'like', "%{$search}%")
                        ->orWhere('nomor_antrian', 'like', "%{$search}%")
                        ->orWhere('kode_transaksi', 'like', "%{$search}%")
                        ->orWhere('program_pelatihan', 'like', "%{$search}%");
                });
            })
            ->when($status !== '', fn ($q) => $q->where('status', $status))
            ->orderBy('id');

        $peserta = $pesertaQuery->paginate(20)->withQueryString();

        $stats = [
            'total' => PesertaSeleksi::count(),
            'menunggu' => PesertaSeleksi::where('status', 'menunggu')->count(),
            'sedang_seleksi' => PesertaSeleksi::whereIn('status', ['dipanggil', 'sedang_seleksi'])->count(),
            'selesai' => PesertaSeleksi::where('status', 'selesai')->count(),
            'tidak_hadir' => PesertaSeleksi::where('status', 'tidak_hadir')->count(),
        ];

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

        $pertanyaan = PertanyaanSeleksi::query()
            ->orderBy('urutan')
            ->orderBy('id')
            ->get();

        $totalMaxScore = (int) $pertanyaan->where('is_active', true)->sum('max_score');

        $mejaAktif = MejaSeleksi::query()
            ->with(['user:id,name', 'pesertaAktif'])
            ->where('is_active', true)
            ->orderBy('nama_meja')
            ->get();

        return Inertia::render('Pemberdayaan::Seleksi/Index', [
            'canManage' => $canManage,
            'peserta' => $peserta,
            'stats' => $stats,
            'filters' => [
                'search' => $search,
                'status' => $status,
            ],
            'timSeleksi' => $timSeleksi,
            'pegawaiOptions' => $pegawaiOptions,
            'pertanyaan' => $pertanyaan,
            'totalMaxScore' => $totalMaxScore,
            'mejaAktif' => $mejaAktif,
            'liveTvUrl' => route('pemberdayaan.live-tv'),
            'timSeleksiDashboardUrl' => route('admin.pemberdayaan.tim-seleksi.index'),
        ]);
    }

    public function storePeserta(Request $request): RedirectResponse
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

        PesertaSeleksi::create([
            ...$validated,
            'nomor_antrian' => PesertaSeleksi::generateNextQueueNumber(),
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

    public function importSiapKerja(Request $request, SiapKerjaImportService $importer): RedirectResponse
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
            if (! empty($row['kode_transaksi'])) {
                $existing = PesertaSeleksi::where('kode_transaksi', $row['kode_transaksi'])->first();
            }
            if (! $existing && ! empty($row['nik'])) {
                $existing = PesertaSeleksi::where('nik', $row['nik'])->first();
            }

            if ($existing) {
                $existing->update($row);
                $updated++;
            } else {
                PesertaSeleksi::create([
                    ...$row,
                    'nomor_antrian' => PesertaSeleksi::generateNextQueueNumber(),
                    'status' => 'menunggu',
                ]);
                $created++;
            }
        }

        return back()->with('success', "Import SIAPKerja selesai: {$created} peserta baru ditambahkan, {$updated} peserta diperbarui.");
    }

    public function exportSiapKerja(Request $request): StreamedResponse
    {
        $status = (string) $request->query('status', '');

        $pesertaList = PesertaSeleksi::query()
            ->when($status !== '', fn ($q) => $q->where('status', $status))
            ->orderBy('id')
            ->get();

        $headers = SiapKerjaImportService::SIAPKERJA_HEADERS;
        $filename = 'transaksi-siapkerja-seleksi-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($pesertaList, $headers) {
            $handle = fopen('php://output', 'w');
            if ($handle === false) {
                return;
            }

            // UTF-8 BOM so Excel opens Indonesian characters cleanly
            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, $headers);

            foreach ($pesertaList as $p) {
                $raw = is_array($p->siapkerja_raw) ? $p->siapkerja_raw : [];

                $fallbackMap = [
                    'Kode Transaksi Pelatihan' => $p->kode_transaksi ?? '',
                    'NIK' => $p->nik ?? '',
                    'Name' => $p->nama ?? '',
                    'No HP' => $p->no_hp ?? '',
                    'Email' => $p->email ?? '',
                    'Gender' => $p->gender ?? '',
                    'Alamat' => $p->alamat ?? '',
                    'VIN_Code' => $p->vin_code ?? '',
                    'Name Program Pelatihan' => $p->program_pelatihan ?? '',
                    'Course Code' => $p->course_code ?? '',
                    'Name Kejuruan' => $p->kejuruan ?? '',
                    'Metode Pelatihan' => $p->metode_pelatihan ?? '',
                    'Tanggal Mulai Pelatihan' => $p->tanggal_mulai ? $p->tanggal_mulai->format('Y-m-d') : '',
                    'Tanggal Selesai Pelatihan' => $p->tanggal_selesai ? $p->tanggal_selesai->format('Y-m-d') : '',
                ];

                $line = [];
                foreach ($headers as $col) {
                    $val = $raw[$col] ?? ($fallbackMap[$col] ?? '');
                    $line[] = (string) $val;
                }

                fputcsv($handle, $line);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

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

        // Automatically grant tim_seleksi_pemberdayaan role so the pegawai can access Dashboard Tim Seleksi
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

    public function storePertanyaan(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'pertanyaan' => 'required|string|max:1000',
            'max_score' => 'required|integer|min:1|max:100',
            'urutan' => 'nullable|integer|min:1',
            'is_active' => 'boolean',
        ]);

        $isActive = $validated['is_active'] ?? true;
        $currentTotal = (int) PertanyaanSeleksi::where('is_active', true)->sum('max_score');

        if ($isActive && ($currentTotal + (int) $validated['max_score']) > 100) {
            $sisa = max(0, 100 - $currentTotal);

            return back()->with('error', "Total bobot skor pertanyaan aktif tidak boleh melebihi 100. Sisa bobot yang tersedia: {$sisa}.");
        }

        $nextUrutan = $validated['urutan'] ?? ((int) PertanyaanSeleksi::max('urutan') + 1);

        PertanyaanSeleksi::create([
            'pertanyaan' => $validated['pertanyaan'],
            'max_score' => (int) $validated['max_score'],
            'urutan' => $nextUrutan,
            'is_active' => $isActive,
        ]);

        return back()->with('success', 'Pertanyaan seleksi berhasil ditambahkan.');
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
        $otherTotal = (int) PertanyaanSeleksi::where('is_active', true)
            ->where('id', '!=', $pertanyaan->id)
            ->sum('max_score');

        if ($isActive && ($otherTotal + (int) $validated['max_score']) > 100) {
            $sisa = max(0, 100 - $otherTotal);

            return back()->with('error', "Total bobot skor pertanyaan aktif tidak boleh melebihi 100. Maksimal untuk pertanyaan ini: {$sisa}.");
        }

        $pertanyaan->update([
            'pertanyaan' => $validated['pertanyaan'],
            'max_score' => (int) $validated['max_score'],
            'urutan' => $validated['urutan'] ?? $pertanyaan->urutan,
            'is_active' => $isActive,
        ]);

        return back()->with('success', 'Pertanyaan seleksi berhasil diperbarui.');
    }

    public function destroyPertanyaan(PertanyaanSeleksi $pertanyaan): RedirectResponse
    {
        $pertanyaan->delete();

        return back()->with('success', 'Pertanyaan seleksi berhasil dihapus.');
    }
}
