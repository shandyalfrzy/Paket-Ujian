<?php

namespace App\Services\Llm;

use App\Contracts\LlmClient;
use App\Models\LlmLog;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Throwable;

class GeminiLlmClient implements LlmClient
{
    private const MAX_ATTEMPTS = 5;

    private static array $lastCallFinishedAt = [];

    public function defaultModel(): string
    {
        return (string) config('services.gemini.model', 'gemini-3.5-flash-lite');
    }

    public function verifierModel(): string
    {
        return (string) config('services.gemini.verifier_model', 'gemini-3.1-flash-lite');
    }

    public function generateJson(
        string $prompt,
        string $role,
        array $context = [],
        ?string $modelOverride = null,
    ): array {
        [$key, $model] = $this->resolveCredentials($role, $modelOverride);

        if ($key === '') {
            $this->recordLog($context, $model, $role, $prompt, null, 0, 'gagal', 'GEMINI_API_KEY belum dikonfigurasi di .env');
            throw new RuntimeException('GEMINI_API_KEY belum dikonfigurasi di .env.');
        }

        $bucket = hash('sha256', $key . '|' . $model);

        if (!app()->runningUnitTests()) {
            $pacing = (int) config('services.gemini.call_delay_seconds', 3);
            if ($pacing > 0 && isset(self::$lastCallFinishedAt[$bucket])) {
                $elapsed = microtime(true) - self::$lastCallFinishedAt[$bucket];
                if ($elapsed < $pacing) {
                    usleep((int) round(($pacing - $elapsed) * 1_000_000));
                }
            }
        }

        $start = microtime(true);
        $lastError = null;
        $rawBody = null;

        for ($attempt = 1; $attempt <= self::MAX_ATTEMPTS; $attempt++) {
            try {
                $response = Http::withHeaders(['x-goog-api-key' => $key])
                    ->timeout(90)
                    ->post("https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent", [
                        'contents' => [
                            ['parts' => [['text' => $prompt]]],
                        ],
                        'generationConfig' => [
                            'responseMimeType' => 'application/json',
                        ],
                    ]);

                self::$lastCallFinishedAt[$bucket] = microtime(true);

                $rawBody = $response->body();

                if ($response->status() === 429 || $response->serverError()) {
                    $lastError = "HTTP {$response->status()}: " . mb_substr($rawBody, 0, 300);
                    if ($attempt < self::MAX_ATTEMPTS) {
                        $waitSeconds = $this->resolveRetryDelay($response->header('Retry-After'), $rawBody, $attempt);
                        if (!app()->runningUnitTests()) {
                            sleep($waitSeconds);
                        }
                        continue;
                    }
                    break;
                }

                if ($response->failed()) {
                    $lastError = "HTTP {$response->status()}: " . mb_substr($rawBody, 0, 300);
                    break;
                }

                $text = (string) $response->json('candidates.0.content.parts.0.text', '');
                $decoded = $this->decodeJson($text);

                if (!is_array($decoded)) {
                    $lastError = 'Respons model bukan JSON valid.';
                    $rawBody = $text;
                    break;
                }

                $durationMs = (int) round((microtime(true) - $start) * 1000);
                $this->recordLog($context, $model, $role, $prompt, $text, $durationMs, 'sukses', null);

                return $decoded;
            } catch (Throwable $e) {
                $lastError = $e->getMessage();
                if ($attempt < self::MAX_ATTEMPTS) {
                    self::$lastCallFinishedAt[$bucket] = microtime(true);
                    if (!app()->runningUnitTests()) {
                        sleep($attempt * 2);
                    }
                    continue;
                }
            }
        }

        $durationMs = (int) round((microtime(true) - $start) * 1000);
        $this->recordLog($context, $model, $role, $prompt, $rawBody, $durationMs, 'gagal', $lastError);

        throw new RuntimeException("Panggilan LLM ({$role}) gagal: " . ($lastError ?? 'kesalahan tidak diketahui'));
    }

    private function resolveCredentials(string $role, ?string $modelOverride): array
    {
        $slot = (int) config("services.gemini.agents.{$role}", 1);
        $primaryKey = trim((string) config('services.gemini.key', ''));
        $secondaryKey = trim((string) config('services.gemini.key_2', ''));

        if ($slot === 2) {
            $key = $secondaryKey !== '' ? $secondaryKey : $primaryKey;
            $model = $modelOverride ?: $this->verifierModel();

            return [$key, $model];
        }

        $key = $primaryKey !== '' ? $primaryKey : $secondaryKey;
        $model = $modelOverride ?: $this->defaultModel();

        return [$key, $model];
    }

    private function resolveRetryDelay(?string $retryAfterHeader, string $body, int $attempt): int
    {
        if ($retryAfterHeader && is_numeric($retryAfterHeader)) {
            return max(5, min((int) ceil((float) $retryAfterHeader), 65));
        }

        if (preg_match('/retry in\s+(\d+(?:\.\d+)?)s/i', $body, $m)) {
            return max(5, min((int) ceil((float) $m[1]) + 1, 65));
        }

        return min($attempt * 15, 60);
    }

    /**
     * @return array<string, mixed>|null
     */
    private function decodeJson(string $text): ?array
    {
        $trimmed = trim($text);
        if (str_starts_with($trimmed, '```')) {
            $trimmed = preg_replace('/^```(?:json)?\s*|\s*```$/i', '', $trimmed) ?? $trimmed;
        }

        $decoded = json_decode(trim($trimmed), true);

        return is_array($decoded) ? $decoded : null;
    }

    /**
     * @param  array{bank_soal_id?: int|null, soal_sumber_id?: int|null, soal_varian_id?: int|null}  $context
     */
    private function recordLog(
        array $context,
        string $model,
        string $role,
        string $prompt,
        ?string $response,
        int $durationMs,
        string $result,
        ?string $errorMessage,
    ): void {
        LlmLog::create([
            'bank_soal_id' => $context['bank_soal_id'] ?? null,
            'soal_sumber_id' => $context['soal_sumber_id'] ?? null,
            'soal_varian_id' => $context['soal_varian_id'] ?? null,
            'penyedia' => 'gemini',
            'model' => $model,
            'peran_agen' => $role,
            'prompt' => $prompt,
            'respons' => $response,
            'durasi_ms' => $durationMs,
            'hasil' => $result,
            'pesan_error' => $errorMessage,
        ]);
    }
}
