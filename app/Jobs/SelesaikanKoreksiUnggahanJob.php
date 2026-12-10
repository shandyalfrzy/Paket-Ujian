<?php

namespace App\Jobs;

use App\Models\KoreksiUnggahan;
use App\Models\LembarKoreksi;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class SelesaikanKoreksiUnggahanJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $timeout = 60;
    public int $tries = 1;

    public function __construct(
        public readonly int $koreksiUnggahanId,
    ) {}

    public function handle(): void
    {
        $unggahan = KoreksiUnggahan::with('lembar')->find($this->koreksiUnggahanId);
        if (!$unggahan) {
            return;
        }

        $total = $unggahan->lembar->count();
        if ($total === 0) {
            $unggahan->update([
                'status' => KoreksiUnggahan::STATUS_GAGAL,
                'pesan_error' => 'Tidak ada halaman lembar jawab yang berhasil diproses.',
            ]);

            return;
        }

        $gagal = $unggahan->lembar->where('status', LembarKoreksi::STATUS_GAGAL);
        if ($gagal->count() === $total) {
            $pesanPertama = (string) ($gagal->first()?->pesan_error ?: 'Semua lembar gagal dibaca.');
            $unggahan->update([
                'status' => KoreksiUnggahan::STATUS_GAGAL,
                'pesan_error' => $total === 1
                    ? $pesanPertama
                    : "Semua {$total} lembar gagal dibaca. Contoh galat: {$pesanPertama}",
            ]);

            return;
        }

        $unggahan->update([
            'status' => KoreksiUnggahan::STATUS_SELESAI,
            'pesan_error' => null,
        ]);
    }
}
