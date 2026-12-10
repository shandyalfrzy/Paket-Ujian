<?php

namespace App\Services;

use App\Models\Paket;
use App\Models\SoalVarian;
use Illuminate\Support\Collection;
use RuntimeException;

class KoreksiService
{
    public function __construct(
        private readonly PaketAssemblerService $assembler,
    ) {}

    /**
     * Memastikan paket memiliki soal yang disetujui dan sudah dirakit (opsi_akhir & kunci_akhir terisi),
     * sama persis dengan aturan pada PaketExportService.
     *
     * @return Collection<int, SoalVarian>
     */
    public function pastikanPaketSiap(Paket $paket): Collection
    {
        $questions = $paket->soalVarian()
            ->where('keputusan_guru', 'approved')
            ->orderBy('nomor')
            ->get();

        if ($questions->isEmpty()) {
            throw new RuntimeException("Paket {$paket->kode} belum memiliki soal yang disetujui.");
        }

        if ($questions->contains(fn (SoalVarian $q) => empty($q->opsi_akhir) || empty($q->kunci_akhir))) {
            $bankSoal = $paket->bankSoal;
            if (!$bankSoal) {
                throw new RuntimeException("Bank soal untuk Paket {$paket->kode} tidak ditemukan.");
            }

            $this->assembler->assemble($bankSoal);

            $questions = $paket->soalVarian()
                ->where('keputusan_guru', 'approved')
                ->orderBy('nomor')
                ->get();
        }

        return $questions->values();
    }

    /**
     * Menghitung skor lembar siswa terhadap `kunci_akhir` (BUKAN `kunci`) soal disetujui, urut nomor.
     * Nomor ke-i pada lembar jawab = soal ke-i pada urutan tersebut.
     * Kosong, ganda, dan ragu yang belum dikonfirmasi dihitung salah.
     *
     * @param  array<int|string, mixed>  $jawaban
     * @return array{
     *     skor_benar: int,
     *     skor_salah: int,
     *     skor_kosong: int,
     *     skor_total: int,
     *     nilai: float,
     *     rincian: array<int, array{nomor: int, jawaban: string|null, kunci: string, status_baca: string, benar: bool}>
     * }
     */
    public function hitung(Paket $paket, array $jawaban): array
    {
        $questions = $this->pastikanPaketSiap($paket);
        $skorBenar = 0;
        $skorSalah = 0;
        $skorKosong = 0;
        $rincian = [];

        foreach ($questions as $index => $soal) {
            $nomorLembar = $index + 1;
            $kunciAkhir = strtoupper(trim((string) $soal->kunci_akhir));
            $entri = $jawaban[$nomorLembar] ?? $jawaban[(string) $nomorLembar] ?? null;

            [$huruf, $statusBaca] = $this->ekstrakJawaban($entri);

            $benar = false;
            if ($statusBaca === 'ganda' || $statusBaca === 'ragu') {
                // Ganda dan ragu yang tidak dikonfirmasi dihitung salah.
                $skorSalah++;
            } elseif ($statusBaca === 'kosong' || $huruf === null || $huruf === '') {
                $skorKosong++;
            } elseif ($huruf === $kunciAkhir) {
                $skorBenar++;
                $benar = true;
            } else {
                $skorSalah++;
            }

            $rincian[$nomorLembar] = [
                'nomor' => $nomorLembar,
                'jawaban' => $huruf,
                'kunci' => $kunciAkhir,
                'status_baca' => $statusBaca,
                'benar' => $benar,
            ];
        }

        $skorTotal = $questions->count();
        $nilai = $skorTotal > 0 ? round(($skorBenar / $skorTotal) * 100, 2) : 0.0;

        return [
            'skor_benar' => $skorBenar,
            'skor_salah' => $skorSalah,
            'skor_kosong' => $skorKosong,
            'skor_total' => $skorTotal,
            'nilai' => $nilai,
            'rincian' => $rincian,
        ];
    }

    /**
     * Mengubah `jawaban_terbaca` menjadi peta awal `nomor => huruf|null` untuk form konfirmasi.
     * Hanya status `ok` yang membawa huruf awal; kosong/ganda/ragu dibiarkan null atau saran huruf.
     *
     * @param  array<int|string, mixed>  $jawabanTerbaca
     * @return array<string, string|null>
     */
    public function normalisasiJawabanFinal(array $jawabanTerbaca, int $jumlahSoal): array
    {
        $final = [];
        for ($i = 1; $i <= $jumlahSoal; $i++) {
            $key = (string) $i;
            $entri = $jawabanTerbaca[$i] ?? $jawabanTerbaca[$key] ?? null;
            [$huruf, $status] = $this->ekstrakJawaban($entri);

            $final[$key] = ($status === 'ok' && $huruf !== null && $huruf !== '') ? $huruf : null;
        }

        return $final;
    }

    /**
     * @return array{0: string|null, 1: string}
     */
    private function ekstrakJawaban(mixed $entri): array
    {
        if ($entri === null || $entri === '') {
            return [null, 'kosong'];
        }

        if (is_string($entri)) {
            $huruf = strtoupper(trim($entri));

            return $huruf === '' ? [null, 'kosong'] : [$huruf, 'ok'];
        }

        if (is_array($entri)) {
            $status = strtolower(trim((string) ($entri['status'] ?? '')));
            $rawHuruf = $entri['huruf'] ?? null;
            $huruf = is_string($rawHuruf) ? strtoupper(trim($rawHuruf)) : null;
            if ($huruf === '') {
                $huruf = null;
            }

            if ($status === '') {
                $status = $huruf === null ? 'kosong' : 'ok';
            }

            return [$huruf, $status];
        }

        return [null, 'kosong'];
    }
}
