<?php

namespace App\Console\Commands;

use App\Models\BankSoal;
use App\Models\Paket;
use App\Services\LembarJawabLayout;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

/**
 * Mengekspor satu lembar jawab OMR contoh (PDF dari template asli) beserta layout JSON-nya.
 * Dipakai oleh skrip uji sintetis di scripts/omr/uji. Tidak menyentuh database.
 */
class OmrContohLembar extends Command
{
    protected $signature = 'omr:contoh-lembar
        {folder=storage/app/omr-uji : Folder keluaran (layout.json dan lembar.pdf)}
        {--soal=30 : Jumlah soal (1-50)}
        {--seed=7 : Seed acak untuk campuran soal 4 opsi dan 5 opsi}';

    protected $description = 'Ekspor lembar jawab OMR contoh (PDF) dan layout JSON untuk uji pembaca OMR';

    public function handle(): int
    {
        $jumlah = (int) $this->option('soal');
        if ($jumlah < 1 || $jumlah > LembarJawabLayout::MAX_QUESTIONS) {
            $this->error('Jumlah soal harus 1 sampai ' . LembarJawabLayout::MAX_QUESTIONS . '.');

            return self::FAILURE;
        }

        mt_srand((int) $this->option('seed'));
        $opsiPerSoal = [];
        for ($i = 0; $i < $jumlah; $i++) {
            // Sebagian kecil soal hanya punya opsi A-D, supaya pembaca diuji pada jumlah opsi berbeda.
            $opsiPerSoal[] = mt_rand(1, 100) <= 20 ? ['A', 'B', 'C', 'D'] : ['A', 'B', 'C', 'D', 'E'];
        }

        $layout = (new LembarJawabLayout($opsiPerSoal))->toArray();

        $folder = $this->argument('folder');
        if (!str_starts_with($folder, DIRECTORY_SEPARATOR) && !preg_match('/^[A-Za-z]:[\\\\\\/]/', $folder)) {
            $folder = base_path($folder);
        }
        File::ensureDirectoryExists($folder);

        $bankSoal = new BankSoal(['judul' => 'Lembar Uji OMR', 'mata_pelajaran' => 'Uji']);
        $paket = new Paket(['kode' => 'A']);

        Pdf::loadView('exports.lembar-jawab', [
            'bankSoal' => $bankSoal,
            'paket' => $paket,
            'questions' => collect(),
            'layout' => $layout,
        ])->setPaper('a4', 'portrait')->save($folder . DIRECTORY_SEPARATOR . 'lembar.pdf');

        File::put(
            $folder . DIRECTORY_SEPARATOR . 'layout.json',
            json_encode($layout, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_PRESERVE_ZERO_FRACTION),
        );

        $this->info("Lembar contoh ({$jumlah} soal) disimpan di {$folder}");

        return self::SUCCESS;
    }
}
