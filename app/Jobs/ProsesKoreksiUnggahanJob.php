<?php

namespace App\Jobs;

use App\Models\KoreksiUnggahan;
use App\Models\LembarKoreksi;
use App\Services\OmrProcessService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Storage;
use Throwable;

class ProsesKoreksiUnggahanJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $timeout = 180;
    public int $tries = 1;

    public function __construct(
        public readonly int $koreksiUnggahanId,
    ) {}

    public function handle(OmrProcessService $omr): void
    {
        $unggahan = KoreksiUnggahan::with(['bankSoal', 'paket'])->find($this->koreksiUnggahanId);
        if (!$unggahan || !$unggahan->bankSoal || !$unggahan->paket) {
            return;
        }

        $unggahan->update([
            'status' => KoreksiUnggahan::STATUS_DIPROSES,
            'pesan_error' => null,
        ]);

        try {
            $disk = Storage::disk('local');
            $absoluteSource = $disk->path($unggahan->path_berkas);
            $ext = strtolower(pathinfo($unggahan->nama_berkas, PATHINFO_EXTENSION));
            $baseFolder = 'koreksi/' . $unggahan->bankSoal->user_id . '/' . $unggahan->id;

            $lembarIds = [];

            if ($ext === 'pdf') {
                $pagesDir = $disk->path($baseFolder . '/halaman');
                $pngFiles = $omr->pecahPdfKeGambar($absoluteSource, $pagesDir);

                $unggahan->lembar()->delete();
                foreach ($pngFiles as $idx => $pngAbsolute) {
                    $halaman = $idx + 1;
                    $relativePath = $baseFolder . '/halaman/' . basename($pngAbsolute);

                    $lembar = LembarKoreksi::create([
                        'koreksi_unggahan_id' => $unggahan->id,
                        'halaman' => $halaman,
                        'path_gambar' => $relativePath,
                        'status' => LembarKoreksi::STATUS_DIPROSES,
                    ]);
                    $lembarIds[] = $lembar->id;
                }

                $unggahan->update(['jumlah_halaman' => count($lembarIds)]);
            } else {
                $existing = $unggahan->lembar()->first();
                if (!$existing) {
                    $existing = LembarKoreksi::create([
                        'koreksi_unggahan_id' => $unggahan->id,
                        'halaman' => 1,
                        'path_gambar' => $unggahan->path_berkas,
                        'status' => LembarKoreksi::STATUS_DIPROSES,
                    ]);
                }
                $lembarIds[] = $existing->id;
                $unggahan->update(['jumlah_halaman' => 1]);
            }

            $jobs = [];
            foreach ($lembarIds as $lembarId) {
                $jobs[] = new ProsesLembarKoreksiJob($lembarId);
            }
            $jobs[] = new SelesaikanKoreksiUnggahanJob($unggahan->id);

            $unggahanId = $unggahan->id;

            Bus::chain($jobs)
                ->catch(function (Throwable $e) use ($unggahanId): void {
                    $u = KoreksiUnggahan::find($unggahanId);
                    if ($u) {
                        $u->update([
                            'status' => KoreksiUnggahan::STATUS_GAGAL,
                            'pesan_error' => $e->getMessage() !== '' ? $e->getMessage() : 'Pemrosesan unggahan koreksi gagal.',
                        ]);
                    }
                })
                ->dispatch();
        } catch (Throwable $e) {
            $unggahan->update([
                'status' => KoreksiUnggahan::STATUS_GAGAL,
                'pesan_error' => $e->getMessage() !== '' ? $e->getMessage() : 'Gagal menyiapkan halaman koreksi.',
            ]);
        }
    }

    public function failed(Throwable $e): void
    {
        $unggahan = KoreksiUnggahan::find($this->koreksiUnggahanId);
        if ($unggahan) {
            $unggahan->update([
                'status' => KoreksiUnggahan::STATUS_GAGAL,
                'pesan_error' => $e->getMessage() !== '' ? $e->getMessage() : 'Pemrosesan unggahan koreksi gagal atau melebihi batas waktu.',
            ]);
        }
    }
}
