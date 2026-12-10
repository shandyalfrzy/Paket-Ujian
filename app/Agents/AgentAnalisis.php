<?php

namespace App\Agents;

use App\Contracts\LlmClient;
use App\Models\SoalSumber;
use App\Services\MapelProfile;

class AgentAnalisis
{
    public function __construct(
        private readonly LlmClient $llm,
    ) {}

    /**
     * F3: Memberi label materi, kompetensi, dan level kognitif (C1-C6).
     * Di-cache di database: jika label sudah ada, tidak memanggil LLM ulang.
     */
    public function analyze(SoalSumber $soalSumber): SoalSumber
    {
        if ($soalSumber->hasAnalisis()) {
            return $soalSumber;
        }

        $opsiText = $this->formatOpsi($soalSumber->opsi ?? []);
        $mapel = MapelProfile::nama($soalSumber->bankSoal?->mata_pelajaran);
        $kurikulum = $soalSumber->bankSoal?->kurikulum ?: 'Merdeka';

        $prompt = <<<PROMPT
Anda adalah agen analisis soal ujian SMA/sederajat ({$mapel}, Kurikulum {$kurikulum}).
Analisis soal sumber berikut dan kembalikan HANYA JSON valid dengan skema:
{
  "materi": "topik/materi spesifik yang diuji",
  "kompetensi": "kompetensi atau indikator pencapaian yang diuji",
  "level_kognitif": "C1|C2|C3|C4|C5|C6"
}

Soal:
{$soalSumber->pertanyaan}
{$opsiText}
Kunci: {$soalSumber->kunci}
PROMPT;

        $result = $this->llm->generateJson($prompt, 'analisis', [
            'bank_soal_id' => $soalSumber->bank_soal_id,
            'soal_sumber_id' => $soalSumber->id,
        ]);

        $soalSumber->update([
            'materi' => trim((string) ($result['materi'] ?? 'Materi Umum')) ?: 'Materi Umum',
            'kompetensi' => trim((string) ($result['kompetensi'] ?? 'Memahami konsep materi')) ?: 'Memahami konsep materi',
            'level_kognitif' => strtoupper(trim((string) ($result['level_kognitif'] ?? 'C2'))) ?: 'C2',
        ]);

        return $soalSumber->fresh();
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
