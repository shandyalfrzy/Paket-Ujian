<?php

namespace App\Services;

use App\Models\BankSoal;
use App\Models\Paket;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use PhpOffice\PhpWord\IOFactory;
use PhpOffice\PhpWord\PhpWord;
use RuntimeException;
use Symfony\Component\HttpFoundation\Response;

class PaketExportService
{
    public function __construct(
        private readonly PaketAssemblerService $assembler,
    ) {}

    /**
     * F8: Ekspor paket ujian (soal / kunci / lembar_jawab) dalam format PDF atau Word (.docx).
     */
    public function export(BankSoal $bankSoal, string $paketKode, string $type, string $format): Response
    {
        $paketKode = strtoupper($paketKode);

        $paket = $bankSoal->paket()->where('kode', $paketKode)->first();
        if (!$paket) {
            throw new RuntimeException("Paket {$paketKode} tidak ditemukan.");
        }

        $questions = $paket->soalVarian()
            ->where('keputusan_guru', 'approved')
            ->orderBy('nomor')
            ->get();

        if ($questions->isEmpty()) {
            throw new RuntimeException("Paket {$paketKode} belum memiliki soal yang disetujui.");
        }

        // Pastikan sudah dirakit (opsi_akhir & kunci_akhir terisi)
        if ($questions->contains(fn ($q) => empty($q->opsi_akhir) || empty($q->kunci_akhir))) {
            $this->assembler->assemble($bankSoal);
            $questions = $paket->soalVarian()
                ->where('keputusan_guru', 'approved')
                ->orderBy('nomor')
                ->get();
        }

        $slug = Str::slug($bankSoal->judul ?: 'paket-ujian');
        $filename = "{$slug}-paket-{$paketKode}-{$type}.{$format}";

        if ($format === 'pdf') {
            return $this->exportPdf($bankSoal, $paket, $questions, $type, $filename);
        }

        return $this->exportDocx($bankSoal, $paket, $questions, $type, $filename);
    }

    /**
     * @param  Collection<int, \App\Models\SoalVarian>  $questions
     */
    private function exportPdf(BankSoal $bankSoal, Paket $paket, Collection $questions, string $type, string $filename): Response
    {
        $view = match ($type) {
            'kunci' => 'exports.kunci-jawaban',
            'lembar_jawab' => 'exports.lembar-jawab',
            default => 'exports.paket-soal',
        };

        $pdf = Pdf::loadView($view, [
            'bankSoal' => $bankSoal,
            'paket' => $paket,
            'questions' => $questions->values(),
        ])->setPaper('a4', 'portrait');

        return $pdf->download($filename);
    }

    /**
     * @param  Collection<int, \App\Models\SoalVarian>  $questions
     */
    private function exportDocx(BankSoal $bankSoal, Paket $paket, Collection $questions, string $type, string $filename): Response
    {
        $phpWord = new PhpWord();
        $phpWord->setDefaultFontName('Calibri');
        $phpWord->setDefaultFontSize(11);

        $section = $phpWord->addSection();
        $judulDoc = match ($type) {
            'kunci' => "KUNCI JAWABAN — {$bankSoal->judul} (PAKET {$paket->kode})",
            'lembar_jawab' => "LEMBAR JAWAB — {$bankSoal->judul} (KODE PAKET: {$paket->kode})",
            default => "{$bankSoal->judul} — PAKET {$paket->kode}",
        };

        $section->addText($judulDoc, ['bold' => true, 'size' => 14]);
        $meta = trim(($bankSoal->mata_pelajaran ?: 'Mata Pelajaran Umum') . ' | Kurikulum ' . ($bankSoal->kurikulum ?: 'Merdeka'));
        $section->addText($meta, ['size' => 10, 'color' => '555555']);
        $section->addTextBreak(1);

        if ($type === 'kunci') {
            $table = $section->addTable(['borderSize' => 6, 'borderColor' => '999999', 'cellMargin' => 80]);
            $table->addRow();
            $table->addCell(1200)->addText('No', ['bold' => true]);
            $table->addCell(1500)->addText('Kunci', ['bold' => true]);
            foreach ($questions->values() as $idx => $q) {
                $table->addRow();
                $table->addCell(1200)->addText((string) ($idx + 1));
                $table->addCell(1500)->addText((string) ($q->kunci_akhir ?: $q->kunci), ['bold' => true]);
            }
        } elseif ($type === 'lembar_jawab') {
            $section->addText('Kode Siswa / No. Absen: ________________________   Kelas: ____________');
            $section->addText('Petunjuk: Tuliskan huruf jawaban (A/B/C/D/E) dengan jelas pada kotak jawaban.');
            $section->addTextBreak(1);

            $table = $section->addTable(['borderSize' => 8, 'borderColor' => '333333', 'cellMargin' => 100]);
            $half = (int) ceil($questions->count() / 2);
            for ($i = 0; $i < $half; $i++) {
                $leftNo = $i + 1;
                $rightNo = $i + 1 + $half;
                $table->addRow();
                $table->addCell(900)->addText("{$leftNo}.", ['bold' => true]);
                $table->addCell(2000)->addText('[     ]');
                if ($rightNo <= $questions->count()) {
                    $table->addCell(900)->addText("{$rightNo}.", ['bold' => true]);
                    $table->addCell(2000)->addText('[     ]');
                } else {
                    $table->addCell(900)->addText('');
                    $table->addCell(2000)->addText('');
                }
            }
        } else {
            foreach ($questions->values() as $idx => $q) {
                $no = $idx + 1;
                $section->addText("{$no}. {$q->pertanyaan}", ['bold' => false]);
                foreach (($q->opsi_akhir ?: $q->opsi ?? []) as $huruf => $teks) {
                    $section->addText("    {$huruf}. {$teks}");
                }
                $section->addTextBreak(1);
            }
        }

        $tempPath = tempnam(sys_get_temp_dir(), 'paket_ujian_') . '.docx';
        IOFactory::createWriter($phpWord, 'Word2007')->save($tempPath);

        return response()->download($tempPath, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        ])->deleteFileAfterSend(true);
    }
}
