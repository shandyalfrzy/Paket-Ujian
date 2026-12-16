<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;

class GeminiTest extends Command
{
    protected $signature = 'gemini:test';
    protected $description = 'Uji panggilan ke slot Gemini yang dikonfigurasi dan minta JSON valid';

    public function handle(): int
    {
        $slots = [
            [
                'label' => 'Slot 1 (parser, generate, perbaiki)',
                'key' => trim((string) config('services.gemini.key', '')),
                'model' => (string) config('services.gemini.model', 'gemini-3.5-flash-lite'),
            ],
        ];

        $key2 = trim((string) config('services.gemini.key_2', ''));
        if ($key2 !== '') {
            $slots[] = [
                'label' => 'Slot 2 (analisis, verifikasi)',
                'key' => $key2,
                'model' => (string) config('services.gemini.verifier_model', 'gemini-3.1-flash-lite'),
            ];
        }

        if ($slots[0]['key'] === '') {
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

        foreach ($slots as $slot) {
            $mulai = microtime(true);

            $response = Http::withHeaders(['x-goog-api-key' => $slot['key']])
                ->timeout(60)
                ->post("https://generativelanguage.googleapis.com/v1beta/models/{$slot['model']}:generateContent", [
                    'contents' => [['parts' => [['text' => $prompt]]]],
                    'generationConfig' => ['responseMimeType' => 'application/json'],
                ]);

            if ($response->failed()) {
                $this->error("[{$slot['label']}] Gagal ({$slot['model']}). Status: " . $response->status());
                $this->line($response->body());
                return self::FAILURE;
            }

            $teks = $response->json('candidates.0.content.parts.0.text');
            $data = json_decode((string) $teks, true);

            if (! is_array($data)) {
                $this->error("[{$slot['label']}] Respons bukan JSON valid ({$slot['model']}):");
                $this->line((string) $teks);
                return self::FAILURE;
            }

            $this->info("[{$slot['label']}] Berhasil. Model: {$slot['model']} (" . round(microtime(true) - $mulai, 1) . ' detik)');
            $this->line(json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        }

        return self::SUCCESS;
    }
}