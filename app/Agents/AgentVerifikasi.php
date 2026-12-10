<?php

namespace App\Agents;

use App\Contracts\LlmClient;
use App\Models\SoalVarian;
use App\Services\MapelProfile;

class AgentVerifikasi
{
    public function __construct(
        private readonly LlmClient $llm,
    ) {}

    /**
     * F5: Model berbeda menjawab soal TANPA melihat kunci dan mengecek ambiguitas.
     *
     * @return array{lolos: bool, jawaban_model: string, ambigu: bool, alasan: string}
     */
    public function verify(SoalVarian $varian): array
    {
        $varian->update(['status' => SoalVarian::STATUS_DIVERIFIKASI]);

        $opsiLines = [];
        foreach (($varian->opsi ?? []) as $huruf => $teks) {
            $opsiLines[] = "{$huruf}. {$teks}";
        }
        $opsiText = implode("\n", $opsiLines);
        $rawMapel = $varian->bankSoal?->mata_pelajaran;
        $mapel = MapelProfile::nama($rawMapel);
        $panduan = MapelProfile::panduan($rawMapel);

        $prompt = <<<PROMPT
Anda adalah agen verifikasi soal ujian pilihan ganda SMA ({$mapel}).
Panduan mata pelajaran: {$panduan}
Jawab soal berikut secara mandiri TANPA mengetahui kunci jawaban, lalu nilai apakah ada opsi yang ambigu atau lebih dari satu jawaban benar.
Jika jawaban bergantung pada fakta yang tidak yakin atau tidak dapat dipastikan kebenarannya, tandai ambigu sebagai true.

Kembalikan HANYA JSON valid dengan skema:
{
  "jawaban": "A|B|C|D|E",
  "ambigu": false,
  "alasan": "penjelasan singkat mengapa jawaban tersebut benar atau mengapa soal ambigu"
}

Soal:
{$varian->pertanyaan}
{$opsiText}
PROMPT;

        $result = $this->llm->generateJson(
            $prompt,
            'verifikasi',
            [
                'bank_soal_id' => $varian->bank_soal_id,
                'soal_sumber_id' => $varian->soal_sumber_id,
                'soal_varian_id' => $varian->id,
            ],
            $this->llm->verifierModel(),
        );

        $jawaban = strtoupper(trim((string) ($result['jawaban'] ?? '')));
        $ambigu = filter_var($result['ambigu'] ?? false, FILTER_VALIDATE_BOOLEAN);
        $alasan = trim((string) ($result['alasan'] ?? ''));

        $cocokKunci = $jawaban === strtoupper((string) $varian->kunci);
        $lolos = $cocokKunci && !$ambigu;

        if (!$lolos && $alasan === '') {
            $alasan = !$cocokKunci
                ? "Jawaban verifikator ({$jawaban}) berbeda dengan kunci ({$varian->kunci})."
                : 'Verifikator menandai soal/opsi bersifat ambigu.';
        }

        return [
            'lolos' => $lolos,
            'jawaban_model' => $jawaban,
            'ambigu' => $ambigu,
            'alasan' => $alasan,
        ];
    }
}
