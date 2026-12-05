<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;

class GeminiTest extends Command
{
    protected $signature = 'gemini:test';
    protected $description = 'Uji satu panggilan ke Gemini dan minta JSON valid';

    public function handle(): int
    {
        $key = config('services.gemini.key');
        $model = config('services.gemini.model');

        if (! $key) {
            $this->error('GEMINI_API_KEY belum diisi di .env');
            return self::FAILURE;
        }

        $prompt = <<<'TXT'
Ubah soal pilihan ganda berikut menjadi JSON dengan field: soal (string),
opsi (objek dengan kunci A sampai E), dan kunci (satu huruf).

1. Sila pertama Pancasila berbunyi ...
A. Ketuhanan Yang Maha Esa
B. Kemanusiaan yang adil dan beradab
C. Persatuan Indonesia
D. Kerakyatan yang dipimpin oleh hikmat kebijaksanaan dalam permusyawaratan/perwakilan
E. Keadilan sosial bagi seluruh rakyat Indonesia
Kunci: A
TXT;

        $mulai = microtime(true);

        $response = Http::withHeaders(['x-goog-api-key' => $key])
            ->timeout(60)
            ->post("https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent", [
                'contents' => [['parts' => [['text' => $prompt]]]],
                'generationConfig' => ['responseMimeType' => 'application/json'],
            ]);

        if ($response->failed()) {
            $this->error('Gagal. Status: ' . $response->status());
            $this->line($response->body());
            return self::FAILURE;
        }

        $teks = $response->json('candidates.0.content.parts.0.text');
        $data = json_decode((string) $teks, true);

        if (! is_array($data)) {
            $this->error('Respons bukan JSON valid:');
            $this->line((string) $teks);
            return self::FAILURE;
        }

        $this->info('Berhasil. Model: ' . $model . ' (' . round(microtime(true) - $mulai, 1) . ' detik)');
        $this->line(json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

        return self::SUCCESS;
    }
}