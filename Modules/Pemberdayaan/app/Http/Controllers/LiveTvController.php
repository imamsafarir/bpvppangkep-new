<?php

namespace Modules\Pemberdayaan\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Pemberdayaan\Models\MejaSeleksi;
use Modules\Pemberdayaan\Models\PesertaSeleksi;

class LiveTvController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Pemberdayaan::Seleksi/LiveTv', $this->buildQueuePayload());
    }

    public function data(): JsonResponse
    {
        return response()->json($this->buildQueuePayload());
    }

    /**
     * @return array<string, mixed>
     */
    protected function buildQueuePayload(): array
    {
        $mejaAktif = MejaSeleksi::query()
            ->with([
                'user:id,name',
                'pesertaAktif:id,nomor_antrian,nama,program_pelatihan,kejuruan,status,meja_id,dipanggil_at',
            ])
            ->where('is_active', true)
            ->orderBy('nomor_meja')
            ->orderBy('nama_meja')
            ->get();

        $antrianBerikutnya = PesertaSeleksi::query()
            ->where('status', 'menunggu')
            ->orderBy('id')
            ->limit(12)
            ->get(['id', 'nomor_antrian', 'nama', 'program_pelatihan', 'kejuruan']);

        $stats = [
            'menunggu' => PesertaSeleksi::where('status', 'menunggu')->count(),
            'dipanggil' => PesertaSeleksi::whereIn('status', ['dipanggil', 'sedang_seleksi'])->count(),
            'selesai' => PesertaSeleksi::where('status', 'selesai')->count(),
        ];

        return [
            'mejaAktif' => $mejaAktif,
            'antrianBerikutnya' => $antrianBerikutnya,
            'stats' => $stats,
            'updatedAt' => now()->format('H:i:s'),
        ];
    }
}
