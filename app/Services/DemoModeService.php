<?php

namespace App\Services;

use App\Models\BankSoal;
use App\Models\LlmLog;
use App\Models\Paket;
use App\Models\SoalSumber;
use App\Models\SoalVarian;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Storage;

class DemoModeService
{
    public const SAMPLE_PDF_PATH = 'demo/contoh-ppkn-kelas-x.pdf';

    /**
     * F9: Menyediakan PDF contoh berteks asli PPKn yang siap diunggah atau diunduh pengunjung expo.
     */
    public function ensureSamplePdf(): string
    {
        if (!Storage::disk('local')->exists(self::SAMPLE_PDF_PATH)) {
            $html = <<<'HTML'
<!DOCTYPE html>
<html lang="id">
<head><meta charset="UTF-8"><style>body{font-family:DejaVu Sans,sans-serif;font-size:11px;line-height:1.5;}</style></head>
<body>
<h2>BANK SOAL CONTOH PPKn KELAS X (KURIKULUM MERDEKA)</h2>
<p>1. Rumusan dasar negara Pancasila yang sah dan resmi tercantum dalam Pembukaan UUD NRI Tahun 1945 alinea ke-...<br>
A. Pertama<br>B. Kedua<br>C. Ketiga<br>D. Keempat<br>E. Kelima<br>Kunci: D</p>
<p>2. Contoh penerapan sila ketiga Pancasila (Persatuan Indonesia) di lingkungan sekolah adalah...<br>
A. Memilih teman berdasarkan kesamaan suku<br>B. Mengikuti upacara bendera dengan khidmat dan menjaga kerukunan antarsiswa<br>C. Memaksakan pendapat pribadi dalam rapat OSIS<br>D. Mengabaikan kegiatan kerja bakti kelas<br>E. Menyebarkan rumor tentang kelompok lain<br>Kunci: B</p>
<p>3. Hak dan kewajiban warga negara dalam bidang hukum dan pemerintahan diatur secara tegas dalam UUD NRI Tahun 1945 Pasal...<br>
A. Pasal 27 ayat (1)<br>B. Pasal 28A<br>C. Pasal 29 ayat (2)<br>D. Pasal 31 ayat (1)<br>E. Pasal 33 ayat (1)<br>Kunci: A</p>
</body>
</html>
HTML;
            $pdfBytes = Pdf::loadHTML($html)->setPaper('a4')->output();
            Storage::disk('local')->put(self::SAMPLE_PDF_PATH, $pdfBytes);
        }

        return self::SAMPLE_PDF_PATH;
    }

    /**
     * F9: Memutar ulang hasil nyata tersimpan tanpa memanggil API LLM (tahan kuota habis saat expo).
     */
    public function replayDemo(User $user): BankSoal
    {
        $samplePath = $this->ensureSamplePdf();
        $size = Storage::disk('local')->size($samplePath);

        $bankSoal = BankSoal::create([
            'user_id' => $user->id,
            'judul' => '[Demo] Bank Soal PPKn Kelas X',
            'mata_pelajaran' => 'PPKn',
            'kurikulum' => 'Merdeka',
            'jumlah_versi' => 2,
            'nama_berkas' => 'contoh-ppkn-kelas-x.pdf',
            'path_berkas' => $samplePath,
            'ukuran_berkas' => $size,
            'jumlah_soal' => 3,
            'teks_ekstrak' => 'Bank soal contoh PPKn Kelas X (Mode Demo).',
            'status' => BankSoal::STATUS_REVIEW_READY,
        ]);

        $paketA = Paket::create(['bank_soal_id' => $bankSoal->id, 'kode' => 'A', 'status' => Paket::STATUS_DRAFT]);
        $paketB = Paket::create(['bank_soal_id' => $bankSoal->id, 'kode' => 'B', 'status' => Paket::STATUS_DRAFT]);

        $items = [
            [
                'nomor' => 1,
                'pertanyaan' => 'Rumusan dasar negara Pancasila yang sah dan resmi tercantum dalam Pembukaan UUD NRI Tahun 1945 alinea ke-...',
                'opsi' => ['A' => 'Pertama', 'B' => 'Kedua', 'C' => 'Ketiga', 'D' => 'Keempat', 'E' => 'Kelima'],
                'kunci' => 'D',
                'materi' => 'Kedudukan Pancasila dalam Pembukaan UUD 1945',
                'kompetensi' => 'Menunjukkan letak rumusan sah Pancasila dalam konstitusi',
                'level_kognitif' => 'C1',
                'varianA' => [
                    'pertanyaan' => 'Bagian Pembukaan UUD NRI Tahun 1945 yang memuat rumusan resmi lima sila Pancasila sekaligus tujuan negara Indonesia adalah alinea...',
                    'opsi' => ['A' => 'Kesatu', 'B' => 'Kedua', 'C' => 'Ketiga', 'D' => 'Keempat', 'E' => 'Penjelasan'],
                    'kunci' => 'D',
                ],
                'varianB' => [
                    'pertanyaan' => 'Ketika menelaah naskah Pembukaan UUD NRI Tahun 1945, siswa menemukan rumusan sah dasar negara Pancasila berada pada alinea...',
                    'opsi' => ['A' => 'Alinea ke-1', 'B' => 'Alinea ke-2', 'C' => 'Alinea ke-3', 'D' => 'Alinea ke-4', 'E' => 'Batang Tubuh'],
                    'kunci' => 'D',
                ],
            ],
            [
                'nomor' => 2,
                'pertanyaan' => 'Contoh penerapan sila ketiga Pancasila (Persatuan Indonesia) di lingkungan sekolah adalah...',
                'opsi' => [
                    'A' => 'Memilih teman berdasarkan kesamaan suku',
                    'B' => 'Mengikuti upacara bendera dengan khidmat dan menjaga kerukunan antarsiswa',
                    'C' => 'Memaksakan pendapat pribadi dalam rapat OSIS',
                    'D' => 'Mengabaikan kegiatan kerja bakti kelas',
                    'E' => 'Menyebarkan rumor tentang kelompok lain',
                ],
                'kunci' => 'B',
                'materi' => 'Pengamalan Sila Ketiga Pancasila',
                'kompetensi' => 'Menerapkan nilai persatuan di lingkungan sekolah',
                'level_kognitif' => 'C3',
                'varianA' => [
                    'pertanyaan' => 'Di sebuah SMA yang siswanya berasal dari berbagai daerah, tindakan yang paling mencerminkan nilai sila ketiga Pancasila adalah...',
                    'opsi' => [
                        'A' => 'Membentuk kelompok belajar khusus satu daerah asal',
                        'B' => 'Bekerja sama menyukseskan pentas budaya Nusantara di sekolah',
                        'C' => 'Menolak berdiskusi dengan teman yang berbeda logat',
                        'D' => 'Mengutamakan kepentingan kelompok sendiri dalam lomba',
                        'E' => 'Menghindari kegiatan ekstrakurikuler lintas kelas',
                    ],
                    'kunci' => 'B',
                ],
                'varianB' => [
                    'pertanyaan' => 'Saat terjadi perbedaan pendapat antarkelas menjelang perayaan hari kemerdekaan, sikap siswa yang sesuai dengan sila Persatuan Indonesia adalah...',
                    'opsi' => [
                        'A' => 'Memboikot kegiatan sekolah bersama',
                        'B' => 'Mengutamakan kekompakan sekolah dan menyatukan ide lintas kelas',
                        'C' => 'Membuat acara tandingan di luar sekolah',
                        'D' => 'Menyalahkan panitia dari kelas lain di media sosial',
                        'E' => 'Meminta kelas lain mengalah tanpa diskusi',
                    ],
                    'kunci' => 'B',
                ],
            ],
            [
                'nomor' => 3,
                'pertanyaan' => 'Hak dan kewajiban warga negara dalam bidang hukum dan pemerintahan diatur secara tegas dalam UUD NRI Tahun 1945 Pasal...',
                'opsi' => ['A' => 'Pasal 27 ayat (1)', 'B' => 'Pasal 28A', 'C' => 'Pasal 29 ayat (2)', 'D' => 'Pasal 31 ayat (1)', 'E' => 'Pasal 33 ayat (1)'],
                'kunci' => 'A',
                'materi' => 'Hak dan Kewajiban Warga Negara dalam UUD 1945',
                'kompetensi' => 'Mengidentifikasi dasar konstitusional kesamaan kedudukan di hadapan hukum',
                'level_kognitif' => 'C2',
                'varianA' => [
                    'pertanyaan' => 'Ketentuan konstitusi yang menegaskan bahwa segala warga negara bersamaan kedudukannya di dalam hukum dan pemerintahan terdapat pada...',
                    'opsi' => ['A' => 'Pasal 27 ayat (1)', 'B' => 'Pasal 28D ayat (3)', 'C' => 'Pasal 29 ayat (1)', 'D' => 'Pasal 30 ayat (1)', 'E' => 'Pasal 34 ayat (1)'],
                    'kunci' => 'A',
                ],
                'varianB' => [
                    'pertanyaan' => 'Prinsip persamaan kedudukan warga negara di hadapan hukum dan kewajiban menjunjung hukum tanpa kecuali dijamin oleh UUD NRI Tahun 1945...',
                    'opsi' => ['A' => 'Pasal 27 ayat (1)', 'B' => 'Pasal 28E ayat (1)', 'C' => 'Pasal 31 ayat (2)', 'D' => 'Pasal 32 ayat (1)', 'E' => 'Pasal 33 ayat (3)'],
                    'kunci' => 'A',
                ],
            ],
        ];

        foreach ($items as $item) {
            $sumber = SoalSumber::create([
                'bank_soal_id' => $bankSoal->id,
                'nomor' => $item['nomor'],
                'pertanyaan' => $item['pertanyaan'],
                'opsi' => $item['opsi'],
                'kunci' => $item['kunci'],
                'materi' => $item['materi'],
                'kompetensi' => $item['kompetensi'],
                'level_kognitif' => $item['level_kognitif'],
            ]);

            foreach ([[$paketA, $item['varianA']], [$paketB, $item['varianB']]] as [$paket, $v]) {
                $varian = SoalVarian::create([
                    'bank_soal_id' => $bankSoal->id,
                    'paket_id' => $paket->id,
                    'soal_sumber_id' => $sumber->id,
                    'nomor' => $item['nomor'],
                    'pertanyaan' => $v['pertanyaan'],
                    'opsi' => $v['opsi'],
                    'kunci' => $v['kunci'],
                    'status' => SoalVarian::STATUS_LOLOS,
                    'jumlah_percobaan' => 0,
                    'keputusan_guru' => 'pending',
                ]);

                LlmLog::create([
                    'bank_soal_id' => $bankSoal->id,
                    'soal_sumber_id' => $sumber->id,
                    'soal_varian_id' => $varian->id,
                    'penyedia' => 'demo-replay',
                    'model' => 'gemini-2.5-flash-lite',
                    'peran_agen' => 'verifikasi',
                    'prompt' => '[Mode Demo] Verifikasi soal varian #' . $item['nomor'],
                    'respons' => json_encode(['jawaban' => $v['kunci'], 'ambigu' => false, 'alasan' => 'Lolos verifikasi (Mode Demo).']),
                    'durasi_ms' => 420,
                    'hasil' => 'sukses',
                ]);
            }
        }

        return $bankSoal;
    }
}
