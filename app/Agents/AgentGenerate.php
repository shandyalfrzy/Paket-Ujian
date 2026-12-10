<?php

namespace App\Agents;

use App\Contracts\LlmClient;
use App\Models\Paket;
use App\Models\SoalSumber;
use App\Models\SoalVarian;
use App\Services\MapelProfile;
use RuntimeException;

class AgentGenerate
{
    public function __construct(
        private readonly LlmClient $llm,
    ) {}

    /**
     * F4: Membuat 1 soal varian untuk paket tertentu dengan mengunci label dari F3.
     *
     * @param  array<int, string>  $existingVariantStems
     */
    public function generate(SoalSumber $soalSumber, Paket $paket, array $existingVariantStems = []): SoalVarian
    {
        $opsiText = $this->formatOpsi($soalSumber->opsi ?? []);
        $rawMapel = $soalSumber->bankSoal?->mata_pelajaran;
        $mapel = MapelProfile::nama($rawMapel);
        $panduan = MapelProfile::panduan($rawMapel);
        $kurikulum = $soalSumber->bankSoal?->kurikulum ?: 'Merdeka';
        $hindari = empty($existingVariantStems)
            ? 'Tidak ada.'
            : implode("\n- ", array_merge([''], $existingVariantStems));

        $prompt = <<<PROMPT
Anda adalah agen pembuat varian soal pilihan ganda SMA ({$mapel}, Kurikulum {$kurikulum}) untuk Paket {$paket->kode}.
Buat 1 soal pilihan ganda BARU yang menguji materi, kompetensi, dan level kognitif yang SAMA PERSIS dengan soal sumber, tetapi BERBEDA bentuk, konteks kasus, atau cara berpikirnya.

Label yang DIKUNCI (wajib dipertahankan):
- Materi: {$soalSumber->materi}
- Kompetensi: {$soalSumber->kompetensi}
- Level kognitif: {$soalSumber->level_kognitif}

Panduan mata pelajaran ({$mapel}):
{$panduan}

Aturan wajib:
- Dilarang menyalin atau hanya mengganti 1-2 kata dari soal sumber.
- Dilarang mengulang varian sebelumnya:{$hindari}
- Hanya ada SATU jawaban yang benar dan tidak ambigu; pengecoh harus masuk akal.
- Dilarang menggunakan opsi "semua jawaban benar" atau "tidak ada jawaban yang benar" (atau variasi sejenisnya).
- Kembalikan HANYA JSON valid dengan skema:
{
  "pertanyaan": "teks pertanyaan baru",
  "opsi": {
    "A": "...",
    "B": "...",
    "C": "...",
    "D": "...",
    "E": "..."
  },
  "kunci": "A"
}

Soal sumber:
{$soalSumber->pertanyaan}
{$opsiText}
Kunci sumber: {$soalSumber->kunci}
PROMPT;

        $result = $this->llm->generateJson($prompt, 'generate', [
            'bank_soal_id' => $soalSumber->bank_soal_id,
            'soal_sumber_id' => $soalSumber->id,
        ]);

        [$pertanyaan, $opsi, $kunci] = $this->validateVariantPayload($result);

        return SoalVarian::create([
            'bank_soal_id' => $soalSumber->bank_soal_id,
            'paket_id' => $paket->id,
            'soal_sumber_id' => $soalSumber->id,
            'nomor' => $soalSumber->nomor,
            'pertanyaan' => $pertanyaan,
            'opsi' => $opsi,
            'kunci' => $kunci,
            'status' => SoalVarian::STATUS_DIBUAT,
            'jumlah_percobaan' => 0,
            'keputusan_guru' => 'pending',
        ]);
    }

    /**
     * @param  array<string, mixed>  $result
     * @return array{0: string, 1: array<string, string>, 2: string}
     */
    private function validateVariantPayload(array $result): array
    {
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
            throw new RuntimeException('Keluaran agen generate tidak memenuhi skema soal pilihan ganda.');
        }

        return [$pertanyaan, $cleanOpsi, $kunci];
    }

    /**
     * @param  array<string, string>  $opsi
     */
    private function formatOpsi(array $opsi): string
    {
        $lines = [];
        foreach ($opsi as $key => $val) {
            $lines[] = "{$key}. {$val}";
        }

        return implode("\n", $lines);
    }
}
