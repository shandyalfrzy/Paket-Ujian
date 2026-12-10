<?php

namespace App\Agents;

use App\Contracts\LlmClient;
use App\Models\SoalVarian;
use App\Services\MapelProfile;
use RuntimeException;

class AgentPerbaiki
{
    public function __construct(
        private readonly LlmClient $llm,
    ) {}

    /**
     * F5: Memperbaiki soal varian berdasarkan alasan kegagalan verifikasi.
     */
    public function repair(SoalVarian $varian, string $alasanGagal): SoalVarian
    {
        $varian->update([
            'status' => SoalVarian::STATUS_PERLU_PERBAIKAN,
            'alasan_gagal' => $alasanGagal,
        ]);

        $sumber = $varian->soalSumber;
        $opsiLines = [];
        foreach (($varian->opsi ?? []) as $huruf => $teks) {
            $opsiLines[] = "{$huruf}. {$teks}";
        }
        $opsiText = implode("\n", $opsiLines);
        $rawMapel = $varian->bankSoal?->mata_pelajaran;
        $mapel = MapelProfile::nama($rawMapel);
        $panduan = MapelProfile::panduan($rawMapel);

        $prompt = <<<PROMPT
Anda adalah agen perbaikan soal pilihan ganda SMA ({$mapel}).
Panduan mata pelajaran: {$panduan}
Perbaiki soal varian berikut agar tidak ambigu, faktual, hanya punya SATU jawaban benar yang jelas, dan tetap sesuai label materi/kompetensi/level kognitif.

Label yang dikunci:
- Materi: {$sumber?->materi}
- Kompetensi: {$sumber?->kompetensi}
- Level kognitif: {$sumber?->level_kognitif}

Alasan gagal verifikasi:
{$alasanGagal}

Soal varian saat ini:
{$varian->pertanyaan}
{$opsiText}
Kunci saat ini: {$varian->kunci}

Kembalikan HANYA JSON valid dengan skema:
{
  "pertanyaan": "teks pertanyaan yang sudah diperbaiki",
  "opsi": {
    "A": "...",
    "B": "...",
    "C": "...",
    "D": "...",
    "E": "..."
  },
  "kunci": "A"
}
PROMPT;

        $result = $this->llm->generateJson($prompt, 'perbaiki', [
            'bank_soal_id' => $varian->bank_soal_id,
            'soal_sumber_id' => $varian->soal_sumber_id,
            'soal_varian_id' => $varian->id,
        ]);

        $pertanyaan = trim((string) ($result['pertanyaan'] ?? ''));
        $opsi = $result['opsi'] ?? [];
        $kunci = strtoupper(trim((string) ($result['kunci'] ?? '')));

        $cleanOpsi = [];
        if (is_array($opsi)) {
            foreach (['A', 'B', 'C', 'D', 'E'] as $huruf) {
                if (isset($opsi[$huruf]) && trim((string) $opsi[$huruf]) !== '') {
                    $cleanOpsi[$huruf] = trim((string) $opsi[$huruf]);
                }
            }
        }

        if ($pertanyaan === '' || count($cleanOpsi) < 4 || !in_array($kunci, array_keys($cleanOpsi), true)) {
            throw new RuntimeException('Keluaran agen perbaiki tidak memenuhi skema soal pilihan ganda.');
        }

        $varian->update([
            'pertanyaan' => $pertanyaan,
            'opsi' => $cleanOpsi,
            'kunci' => $kunci,
            'jumlah_percobaan' => $varian->jumlah_percobaan + 1,
            'status' => SoalVarian::STATUS_DIBUAT,
        ]);

        return $varian->fresh();
    }
}
