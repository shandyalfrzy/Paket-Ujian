<?php

namespace App\Services;

use App\Models\BankSoal;
use App\Models\Paket;
use App\Models\SoalVarian;
use RuntimeException;

class PaketAssemblerService
{
    /**
     * F8: Merakit paket hanya dari soal yang disetujui guru, mengacak opsi,
     * menyebar posisi kunci secara merata, dan menyimpan `opsi_akhir` + `kunci_akhir`.
     */
    public function assemble(BankSoal $bankSoal): BankSoal
    {
        $paketList = $bankSoal->paket()->with(['soalVarian' => function ($q) {
            $q->where('keputusan_guru', 'approved')->orderBy('nomor');
        }])->get();

        $totalApproved = 0;

        foreach ($paketList as $paket) {
            $approved = $paket->soalVarian;
            if ($approved->isEmpty()) {
                continue;
            }

            $totalApproved += $approved->count();

            // Buat urutan target huruf kunci yang tersebar merata (A, B, C, D, E, ...)
            $targetKeys = $this->buildBalancedKeys($approved->count(), $approved->first());

            foreach ($approved->values() as $idx => $varian) {
                $targetKey = $targetKeys[$idx];
                [$opsiAkhir, $kunciAkhir] = $this->shuffleOptionsForTargetKey(
                    $varian->opsi ?? [],
                    strtoupper((string) $varian->kunci),
                    $targetKey,
                );

                $varian->update([
                    'opsi_akhir' => $opsiAkhir,
                    'kunci_akhir' => $kunciAkhir,
                ]);
            }

            $paket->update(['status' => Paket::STATUS_SIAP]);
        }

        if ($totalApproved === 0) {
            throw new RuntimeException('Belum ada soal yang disetujui untuk dirakit menjadi paket.');
        }

        $bankSoal->update(['status' => BankSoal::STATUS_COMPLETED]);

        return $bankSoal->fresh(['paket']);
    }

    /**
     * @return array<int, string>
     */
    private function buildBalancedKeys(int $count, SoalVarian $sample): array
    {
        $availableKeys = array_keys($sample->opsi ?? ['A' => '', 'B' => '', 'C' => '', 'D' => '', 'E' => '']);
        $keyCount = max(count($availableKeys), 1);

        $targets = [];
        for ($i = 0; $i < $count; $i++) {
            $targets[] = $availableKeys[$i % $keyCount];
        }

        shuffle($targets);

        return $targets;
    }

    /**
     * @param  array<string, string>  $opsi
     * @return array{0: array<string, string>, 1: string}
     */
    private function shuffleOptionsForTargetKey(array $opsi, string $currentKey, string $targetKey): array
    {
        $letters = array_keys($opsi);
        if (!in_array($currentKey, $letters, true)) {
            return [$opsi, $currentKey];
        }

        if (!in_array($targetKey, $letters, true)) {
            $targetKey = $letters[0];
        }

        $correctText = $opsi[$currentKey];
        $distractors = [];
        foreach ($opsi as $letter => $text) {
            if ($letter !== $currentKey) {
                $distractors[] = $text;
            }
        }
        shuffle($distractors);

        $opsiAkhir = [];
        $dIdx = 0;
        foreach ($letters as $letter) {
            if ($letter === $targetKey) {
                $opsiAkhir[$letter] = $correctText;
            } else {
                $opsiAkhir[$letter] = $distractors[$dIdx++] ?? '';
            }
        }

        return [$opsiAkhir, $targetKey];
    }
}
