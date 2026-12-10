<?php

namespace App\Agents;

use App\Contracts\LlmClient;
use App\Models\BankSoal;
use App\Models\SoalSumber;
use App\Services\PdfValidatorService;
use Illuminate\Support\Collection;
use RuntimeException;

class AgentParser
{
    public function __construct(
        private readonly LlmClient $llm,
    ) {}

    /**
     * F2: Mengubah teks mentah PDF menjadi data terstruktur `soal_sumber` dengan validasi skema.
     *
     * @return Collection<int, SoalSumber>
     */
    public function parse(BankSoal $bankSoal): Collection
    {
        $rawText = trim((string) $bankSoal->teks_ekstrak);
        if ($rawText === '') {
            throw new RuntimeException('Teks ekstrak PDF kosong, tidak dapat diurai oleh agen parser.');
        }

        $prompt = <<<PROMPT
Anda adalah agen parser bank soal pilihan ganda berbahasa Indonesia (SMA/sederajat). Mata pelajaran bisa apa saja.
Tugas Anda: ekstrak seluruh soal pilihan ganda dari teks berikut ke format JSON persis seperti skema ini:
{
  "soal": [
    {
      "nomor": 1,
      "pertanyaan": "teks pertanyaan lengkap",
      "opsi": {
        "A": "teks opsi A",
        "B": "teks opsi B",
        "C": "teks opsi C",
        "D": "teks opsi D",
        "E": "teks opsi E"
      },
      "kunci": "A"
    }
  ]
}

Aturan wajib:
- Kembalikan HANYA JSON valid sesuai skema di atas.
- Field "kunci" wajib satu huruf kapital: A, B, C, D, atau E.
- Jangan mengarang soal yang tidak ada di teks.
- Jika teks hanya punya opsi A-D, tetap sertakan opsi yang tersedia (minimal A-D).

Teks sumber PDF:
{$rawText}
PROMPT;

        $result = $this->llm->generateJson($prompt, 'parser', [
            'bank_soal_id' => $bankSoal->id,
        ]);

        $items = $result['soal'] ?? null;
        if (!is_array($items) || count($items) === 0) {
            throw new RuntimeException('Format parsing tidak sesuai skema: array "soal" kosong atau tidak ditemukan.');
        }

        if (count($items) > PdfValidatorService::MAX_QUESTIONS) {
            throw new RuntimeException(
                'Jumlah soal hasil parsing (' . count($items) . ') melebihi batas maksimal ' . PdfValidatorService::MAX_QUESTIONS . ' soal.'
            );
        }

        $validatedItems = [];
        foreach ($items as $idx => $item) {
            $labelNomor = $idx + 1;
            if (!is_array($item)) {
                throw new RuntimeException("Skema parsing tidak valid pada soal urutan ke-{$labelNomor}: bukan objek.");
            }

            $pertanyaan = trim((string) ($item['pertanyaan'] ?? ''));
            $opsi = $item['opsi'] ?? null;
            $kunci = strtoupper(trim((string) ($item['kunci'] ?? '')));

            if ($pertanyaan === '') {
                throw new RuntimeException("Skema parsing tidak valid pada soal ke-{$labelNomor}: field \"pertanyaan\" kosong.");
            }

            if (!is_array($opsi) || count($opsi) < 4) {
                throw new RuntimeException("Skema parsing tidak valid pada soal ke-{$labelNomor}: \"opsi\" minimal harus memuat A-D.");
            }

            $cleanOpsi = [];
            foreach (['A', 'B', 'C', 'D', 'E'] as $huruf) {
                if (isset($opsi[$huruf]) && trim((string) $opsi[$huruf]) !== '') {
                    $cleanOpsi[$huruf] = trim((string) $opsi[$huruf]);
                }
            }

            if (!in_array($kunci, array_keys($cleanOpsi), true)) {
                throw new RuntimeException("Skema parsing tidak valid pada soal ke-{$labelNomor}: \"kunci\" ({$kunci}) tidak cocok dengan opsi yang tersedia.");
            }

            $validatedItems[] = [
                'nomor' => isset($item['nomor']) && is_numeric($item['nomor']) ? (int) $item['nomor'] : $labelNomor,
                'pertanyaan' => $pertanyaan,
                'opsi' => $cleanOpsi,
                'kunci' => $kunci,
            ];
        }

        $bankSoal->soalSumber()->delete();

        $saved = collect();
        foreach ($validatedItems as $row) {
            $saved->push($bankSoal->soalSumber()->create($row));
        }

        $bankSoal->update(['jumlah_soal' => $saved->count()]);

        return $saved;
    }
}
