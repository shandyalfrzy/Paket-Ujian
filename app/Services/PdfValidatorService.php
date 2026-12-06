<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;
use Smalot\PdfParser\Parser;
use Throwable;

class PdfValidatorService
{
    public const MAX_QUESTIONS = 50;
    private const MIN_READABLE_CHARS = 20;

    public function __construct(
        private readonly Parser $parser = new Parser(),
    ) {}

    /**
     * Validasi berkas PDF sesuai F1:
     * - Harus berkas PDF valid yang dapat dibaca.
     * - Harus memiliki lapisan teks (bukan PDF hasil scan / gambar).
     * - Estimasi jumlah soal tidak melebihi 50 soal per pekerjaan.
     *
     * @return array{text: string, estimated_questions: int|null}
     *
     * @throws ValidationException
     */
    public function validateAndExtract(UploadedFile $file): array
    {
        $path = $file->getRealPath();
        $header = $path ? @file_get_contents($path, false, null, 0, 5) : false;

        if ($header !== '%PDF-') {
            throw ValidationException::withMessages([
                'pdf_file' => 'Berkas tidak terbaca sebagai dokumen PDF yang valid.',
            ]);
        }

        try {
            $pdf = $this->parser->parseFile($path);
            $rawText = $pdf->getText();
        } catch (Throwable) {
            throw ValidationException::withMessages([
                'pdf_file' => 'Dokumen PDF rusak, terenkripsi, atau tidak dapat dibaca oleh sistem.',
            ]);
        }

        $normalizedText = $this->normalizeText($rawText);
        $alnumCount = mb_strlen(preg_replace('/[^\p{L}\p{N}]+/u', '', $normalizedText) ?? '');

        if ($alnumCount < self::MIN_READABLE_CHARS) {
            throw ValidationException::withMessages([
                'pdf_file' => 'PDF tidak memiliki lapisan teks yang dapat dibaca (kemungkinan hasil scan atau gambar). Unggah PDF berteks asli.',
            ]);
        }

        $estimatedQuestions = $this->estimateQuestionCount($normalizedText);

        if ($estimatedQuestions !== null && $estimatedQuestions > self::MAX_QUESTIONS) {
            throw ValidationException::withMessages([
                'pdf_file' => "Jumlah soal terdeteksi ({$estimatedQuestions} soal) melebihi batas maksimal " . self::MAX_QUESTIONS . ' soal per pekerjaan.',
            ]);
        }

        return [
            'text' => $normalizedText,
            'estimated_questions' => $estimatedQuestions,
        ];
    }

    private function normalizeText(string $text): string
    {
        $text = str_replace(["\r\n", "\r"], "\n", $text);
        $text = preg_replace('/[ \t]+/', ' ', $text) ?? $text;
        $text = preg_replace("/\n{3,}/", "\n\n", $text) ?? $text;

        return trim($text);
    }

    /**
     * Estimasi konservatif jumlah soal bernomor (mis. "1. ...", "2) ...") di awal baris.
     * Mengembalikan null jika pola penomoran tidak terdeteksi agar tetap dilanjutkan ke tahap parsing LLM (F2).
     */
    private function estimateQuestionCount(string $text): ?int
    {
        preg_match_all('/^\s*(\d{1,3})[\.\)]\s+\S/m', $text, $matches);

        if (empty($matches[1])) {
            return null;
        }

        $uniqueNumbers = [];
        foreach ($matches[1] as $numStr) {
            $num = (int) $numStr;
            if ($num >= 1 && $num <= 200) {
                $uniqueNumbers[$num] = true;
            }
        }

        $count = count($uniqueNumbers);

        return $count > 0 ? $count : null;
    }
}
