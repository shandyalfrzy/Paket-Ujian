<?php

namespace App\Jobs;

use App\Models\KoreksiUnggahan;
use App\Models\LembarKoreksi;
use App\Services\KoreksiService;
use App\Services\LembarJawabLayout;
use App\Services\OmrProcessService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Storage;
use Throwable;

class ProsesLembarKoreksiJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $timeout = 120;
    public int $tries = 1;

    public function __construct(
        public readonly int $lembarKoreksiId,
    ) {}

    public function handle(KoreksiService $koreksiService, OmrProcessService $omr): void
    {
        $lembar = LembarKoreksi::with(['unggahan.paket.bankSoal'])->find($this->lembarKoreksiId);
        if (!$lembar || !$lembar->unggahan || !$lembar->unggahan->paket || !$lembar->unggahan->bankSoal) {
            return;
        }

        $unggahan = $lembar->unggahan;
        $paket = $unggahan->paket;
        $bankSoal = $unggahan->bankSoal;

        try {
            $approvedQuestions = $koreksiService->pastikanPaketSiap($paket);
            $layout = LembarJawabLayout::fromQuestions($approvedQuestions)->toArray();

            $disk = Storage::disk('local');
            $imageAbsolutePath = $disk->path($lembar->path_gambar);

            $debugRelativePath = sprintf(
                'koreksi/%d/%d/debug/halaman-%03d.jpg',
                $bankSoal->user_id,
                $unggahan->id,
                $lembar->halaman,
            );
            $debugAbsolutePath = $disk->path($debugRelativePath);

            $hasil = $omr->bacaLembar($imageAbsolutePath, $layout, $debugAbsolutePath);

            if (!($hasil['ok'] ?? false)) {
                $pesan = (string) ($hasil['pesan'] ?? 'Lembar tidak dapat dibaca oleh sistem OMR.');
                $lembar->update([
                    'status' => LembarKoreksi::STATUS_GAGAL,
                    'pesan_error' => $pesan,
                ]);

                return;
            }

            $jawabanTerbaca = is_array($hasil['jawaban'] ?? null) ? $hasil['jawaban'] : [];
            $noAbsenRaw = $hasil['no_absen']['angka'] ?? null;
            $noAbsen = is_numeric($noAbsenRaw) ? (int) $noAbsenRaw : null;

            $skor = $koreksiService->hitung($paket, $jawabanTerbaca);

            $lembar->update([
                'path_debug' => is_file($debugAbsolutePath) ? $debugRelativePath : null,
                'no_absen' => $noAbsen,
                'jawaban_terbaca' => $jawabanTerbaca,
                'status' => LembarKoreksi::STATUS_PERLU_CEK,
                'skor_benar' => $skor['skor_benar'],
                'skor_total' => $skor['skor_total'],
                'nilai' => $skor['nilai'],
                'pesan_error' => null,
            ]);
        } catch (Throwable $e) {
            $lembar->update([
                'status' => LembarKoreksi::STATUS_GAGAL,
                'pesan_error' => $e->getMessage() !== '' ? $e->getMessage() : 'Terjadi kesalahan saat membaca lembar jawab.',
            ]);
        }
    }

    public function failed(Throwable $e): void
    {
        $lembar = LembarKoreksi::with('unggahan')->find($this->lembarKoreksiId);
        if (!$lembar) {
            return;
        }

        $pesan = $e->getMessage() !== '' ? $e->getMessage() : 'Pembacaan lembar gagal atau melebihi batas waktu.';
        $lembar->update([
            'status' => LembarKoreksi::STATUS_GAGAL,
            'pesan_error' => $pesan,
        ]);

        // Pastikan status unggahan tidak macet di "diproses" jika tidak ada lembar lain yang masih berjalan.
        $unggahan = $lembar->unggahan;
        if ($unggahan && !$unggahan->lembar()->where('status', LembarKoreksi::STATUS_DIPROSES)->exists()) {
            $adaBerhasil = $unggahan->lembar()
                ->whereIn('status', [LembarKoreksi::STATUS_PERLU_CEK, LembarKoreksi::STATUS_DIKONFIRMASI])
                ->exists();

            $unggahan->update([
                'status' => $adaBerhasil ? KoreksiUnggahan::STATUS_SELESAI : KoreksiUnggahan::STATUS_GAGAL,
                'pesan_error' => $adaBerhasil ? null : $pesan,
            ]);
        }
    }
}
