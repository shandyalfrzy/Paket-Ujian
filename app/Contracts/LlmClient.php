<?php

namespace App\Contracts;

interface LlmClient
{
    /**
     * Mengirim prompt ke LLM, meminta respons JSON terstruktur, dan mencatat log (F10).
     *
     * @param  array{bank_soal_id?: int|null, soal_sumber_id?: int|null, soal_varian_id?: int|null}  $context
     * @return array<string, mixed>
     */
    public function generateJson(
        string $prompt,
        string $role,
        array $context = [],
        ?string $modelOverride = null,
    ): array;

    public function defaultModel(): string;

    public function verifierModel(): string;
}
