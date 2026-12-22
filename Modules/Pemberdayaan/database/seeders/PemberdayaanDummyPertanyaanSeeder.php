<?php

namespace Modules\Pemberdayaan\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Pemberdayaan\Models\KegiatanSeleksi;
use Modules\Pemberdayaan\Models\MasterPertanyaan;
use Modules\Pemberdayaan\Models\MasterSoalUjian;
use Modules\Pemberdayaan\Models\PertanyaanSeleksi;
use Modules\Pemberdayaan\Models\SoalUjian;

class PemberdayaanDummyPertanyaanSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Dummy Master Pertanyaan Wawancara (5 pertanyaan x 20 = 100 poin)
        $wawancaraItems = [
            [
                'pertanyaan' => 'Apa motivasi utama Anda mengikuti program pelatihan di BPVP Pangkep ini?',
                'max_score' => 20,
                'urutan' => 1,
                'is_active' => true,
            ],
            [
                'pertanyaan' => 'Bagaimana kesesuaian latar belakang pendidikan atau pengalaman Anda dengan kejuruan yang dipilih?',
                'max_score' => 20,
                'urutan' => 2,
                'is_active' => true,
            ],
            [
                'pertanyaan' => 'Apakah Anda berkomitmen penuh mengikuti seluruh jadwal pelatihan dari awal hingga selesai dan uji kompetensi?',
                'max_score' => 20,
                'urutan' => 3,
                'is_active' => true,
            ],
            [
                'pertanyaan' => 'Apa rencana kerja atau rencana wirausaha Anda setelah lulus dari pelatihan ini?',
                'max_score' => 20,
                'urutan' => 4,
                'is_active' => true,
            ],
            [
                'pertanyaan' => 'Penilaian sikap, kedisiplinan, dan kemampuan komunikasi peserta selama wawancara.',
                'max_score' => 20,
                'urutan' => 5,
                'is_active' => true,
            ],
        ];

        MasterPertanyaan::query()->delete();
        foreach ($wawancaraItems as $item) {
            MasterPertanyaan::create($item);
        }

        // 2. Dummy Master Soal Essay CBT (4 soal x 25 = 100 poin)
        $essayItems = [
            [
                'tipe' => 'essay',
                'pertanyaan' => 'Jelaskan secara singkat apa yang Anda ketahui tentang program pelatihan/kejuruan yang Anda daftar dan keterampilan apa yang ingin Anda kuasai.',
                'bobot' => 25,
                'urutan' => 1,
                'is_active' => true,
            ],
            [
                'tipe' => 'essay',
                'pertanyaan' => 'Ceritakan pengalaman kerja, organisasi, atau proyek mandiri yang pernah Anda lakukan dan pelajaran penting apa yang Anda dapatkan.',
                'bobot' => 25,
                'urutan' => 2,
                'is_active' => true,
            ],
            [
                'tipe' => 'essay',
                'pertanyaan' => 'Jika Anda menghadapi kendala teknis atau perbedaan pendapat dalam tim saat pelatihan maupun bekerja, bagaimana cara Anda menyelesaikannya?',
                'bobot' => 25,
                'urutan' => 3,
                'is_active' => true,
            ],
            [
                'tipe' => 'essay',
                'pertanyaan' => 'Tuliskan target jangka pendek (6 bulan) dan jangka panjang (2 tahun) Anda di dunia kerja atau wirausaha setelah lulus pelatihan ini.',
                'bobot' => 25,
                'urutan' => 4,
                'is_active' => true,
            ],
        ];

        MasterSoalUjian::query()->delete();
        foreach ($essayItems as $item) {
            MasterSoalUjian::create($item);
        }

        // 3. Sinkronkan ke Kegiatan Seleksi yang sudah ada jika belum memiliki pertanyaan wawancara / soal CBT
        $kegiatanList = KegiatanSeleksi::all();
        foreach ($kegiatanList as $kegiatan) {
            if ($kegiatan->pertanyaan()->count() === 0) {
                foreach ($wawancaraItems as $item) {
                    PertanyaanSeleksi::create([
                        'kegiatan_id' => $kegiatan->id,
                        ...$item,
                    ]);
                }
            }

            if ($kegiatan->soalUjian()->count() === 0) {
                foreach ($essayItems as $item) {
                    SoalUjian::create([
                        'kegiatan_id' => $kegiatan->id,
                        ...$item,
                    ]);
                }
            }
        }
    }
}
