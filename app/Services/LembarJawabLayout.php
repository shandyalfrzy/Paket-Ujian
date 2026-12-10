<?php

namespace App\Services;

use App\Models\SoalVarian;
use InvalidArgumentException;

class LembarJawabLayout
{
    public const PAGE_WIDTH_MM = 210.0;
    public const PAGE_HEIGHT_MM = 297.0;
    public const MAX_QUESTIONS = 50;
    public const ROWS_PER_COLUMN = 25;
    public const BUBBLE_DIAMETER_MM = 6.0;
    public const ROW_PITCH_MM = 8.0;
    public const OPTION_PITCH_MM = 10.5;
    public const ABSEN_PITCH_MM = 7.3;

    /** @var array<int, array<int, string>> */
    private array $opsiPerSoal;

    /** @var array<string, array{x: float, y: float, size: float}> */
    private array $cornerMarkers;

    /** @var array{x: float, y: float, width: float, height: float} */
    private array $orientationMarker;

    /** @var array<int, array{digit: int, nilai: int, x: float, y: float, diameter: float}> */
    private array $absenBubbles = [];

    /** @var array<int, array{nomor: int, huruf: string, x: float, y: float, diameter: float}> */
    private array $answerBubbles = [];

    /** @var array<int, array{nomor: int, x: float, y: float, kolom: int, baris: int}> */
    private array $questionLabels = [];

    /**
     * @param  array<int, array<int, string>>  $opsiPerSoal
     */
    public function __construct(array $opsiPerSoal)
    {
        $normalized = array_values($opsiPerSoal);
        $count = count($normalized);

        if ($count === 0) {
            throw new InvalidArgumentException('Jumlah soal minimal 1 untuk membuat layout lembar jawab.');
        }

        if ($count > self::MAX_QUESTIONS) {
            throw new InvalidArgumentException('Jumlah soal maksimal ' . self::MAX_QUESTIONS . ' untuk lembar jawab OMR.');
        }

        $this->opsiPerSoal = array_map(
            static fn (array $opsi): array => array_values(array_map(
                static fn (string $h): string => strtoupper(trim($h)),
                $opsi,
            )),
            $normalized,
        );

        $this->buildLayout();
    }

    /**
     * @param  iterable<int, SoalVarian>  $questions
     */
    public static function fromQuestions(iterable $questions): self
    {
        $opsiPerSoal = [];
        foreach ($questions as $question) {
            $opsi = $question->opsi_akhir ?: $question->opsi ?? [];
            $opsiPerSoal[] = array_keys(is_array($opsi) ? $opsi : []);
        }

        return new self($opsiPerSoal);
    }

    public function jumlahSoal(): int
    {
        return count($this->opsiPerSoal);
    }

    /**
     * @return array<string, array{x: float, y: float, size: float}>
     */
    public function cornerMarkers(): array
    {
        return $this->cornerMarkers;
    }

    /**
     * @return array{x: float, y: float, width: float, height: float}
     */
    public function orientationMarker(): array
    {
        return $this->orientationMarker;
    }

    /**
     * @return array<int, array{digit: int, nilai: int, x: float, y: float, diameter: float}>
     */
    public function absenBubbles(): array
    {
        return $this->absenBubbles;
    }

    /**
     * @return array<int, array{nomor: int, huruf: string, x: float, y: float, diameter: float}>
     */
    public function answerBubbles(): array
    {
        return $this->answerBubbles;
    }

    /**
     * @return array<int, array{nomor: int, x: float, y: float, kolom: int, baris: int}>
     */
    public function questionLabels(): array
    {
        return $this->questionLabels;
    }

    /**
     * @return array{
     *     page: array{width_mm: float, height_mm: float, orientation: string},
     *     jumlah_soal: int,
     *     corner_markers: array<string, array{x: float, y: float, size: float}>,
     *     orientation_marker: array{x: float, y: float, width: float, height: float},
     *     absen_bubbles: array<int, array{digit: int, nilai: int, x: float, y: float, diameter: float}>,
     *     answer_bubbles: array<int, array{nomor: int, huruf: string, x: float, y: float, diameter: float}>,
     *     question_labels: array<int, array{nomor: int, x: float, y: float, kolom: int, baris: int}>,
     *     areas: array<string, array{x: float, y: float, width: float, height: float}>
     * }
     */
    public function toArray(): array
    {
        return [
            'page' => [
                'width_mm' => self::PAGE_WIDTH_MM,
                'height_mm' => self::PAGE_HEIGHT_MM,
                'orientation' => 'portrait',
            ],
            'jumlah_soal' => $this->jumlahSoal(),
            'corner_markers' => $this->cornerMarkers,
            'orientation_marker' => $this->orientationMarker,
            'absen_bubbles' => $this->absenBubbles,
            'answer_bubbles' => $this->answerBubbles,
            'question_labels' => $this->questionLabels,
            'areas' => $this->areas(),
        ];
    }

    /**
     * @return array<string, array{x: float, y: float, width: float, height: float}>
     */
    public function areas(): array
    {
        return [
            'header' => ['x' => 14.0, 'y' => 19.0, 'width' => 182.0, 'height' => 15.0],
            'kode_paket' => ['x' => 152.0, 'y' => 19.0, 'width' => 44.0, 'height' => 15.0],
            'identitas' => ['x' => 14.0, 'y' => 36.0, 'width' => 90.0, 'height' => 26.0],
            'absen' => ['x' => 106.0, 'y' => 36.0, 'width' => 90.0, 'height' => 26.0],
            'petunjuk' => ['x' => 14.0, 'y' => 64.0, 'width' => 182.0, 'height' => 7.0],
        ];
    }

    private function buildLayout(): void
    {
        $markerSize = 8.0;
        $margin = 10.0;

        $this->cornerMarkers = [
            'top_left' => ['x' => $margin, 'y' => $margin, 'size' => $markerSize],
            'top_right' => ['x' => self::PAGE_WIDTH_MM - $margin - $markerSize, 'y' => $margin, 'size' => $markerSize],
            'bottom_left' => ['x' => $margin, 'y' => self::PAGE_HEIGHT_MM - $margin - $markerSize, 'size' => $markerSize],
            'bottom_right' => ['x' => self::PAGE_WIDTH_MM - $margin - $markerSize, 'y' => self::PAGE_HEIGHT_MM - $margin - $markerSize, 'size' => $markerSize],
        ];

        $this->orientationMarker = [
            'x' => 21.0,
            'y' => 11.5,
            'width' => 5.0,
            'height' => 5.0,
        ];

        $absenStartX = 124.0;
        $absenStartY = 47.0;
        $absenRowPitch = 9.0;

        for ($digit = 1; $digit <= 2; $digit++) {
            $cy = $absenStartY + (($digit - 1) * $absenRowPitch);
            for ($nilai = 0; $nilai <= 9; $nilai++) {
                $cx = $absenStartX + ($nilai * self::ABSEN_PITCH_MM);
                $this->absenBubbles[] = [
                    'digit' => $digit,
                    'nilai' => $nilai,
                    'x' => round($cx, 2),
                    'y' => round($cy, 2),
                    'diameter' => self::BUBBLE_DIAMETER_MM,
                ];
            }
        }

        $colLabelX = [0 => 18.0, 1 => 110.0];
        $colBubbleStartX = [0 => 33.0, 1 => 125.0];
        $startY = 78.0;

        foreach ($this->opsiPerSoal as $index => $opsi) {
            $nomor = $index + 1;
            $kolom = intdiv($index, self::ROWS_PER_COLUMN);
            $baris = $index % self::ROWS_PER_COLUMN;
            $cy = $startY + ($baris * self::ROW_PITCH_MM);

            $this->questionLabels[] = [
                'nomor' => $nomor,
                'x' => $colLabelX[$kolom],
                'y' => round($cy, 2),
                'kolom' => $kolom,
                'baris' => $baris,
            ];

            foreach ($opsi as $optIdx => $huruf) {
                $cx = $colBubbleStartX[$kolom] + ($optIdx * self::OPTION_PITCH_MM);
                $this->answerBubbles[] = [
                    'nomor' => $nomor,
                    'huruf' => $huruf,
                    'x' => round($cx, 2),
                    'y' => round($cy, 2),
                    'diameter' => self::BUBBLE_DIAMETER_MM,
                ];
            }
        }
    }
}
