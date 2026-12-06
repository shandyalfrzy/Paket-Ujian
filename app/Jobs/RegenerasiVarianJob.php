<?php

namespace App\Jobs;

use App\Agents\AgentGenerate;
use App\Agents\AgentPerbaiki;
use App\Agents\AgentVerifikasi;
use App\Models\SoalVarian;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Throwable;

class RegenerasiVarianJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $timeout = 300;
    public int $tries = 1;

    public function __construct(
        public readonly int $soalVarianId,
    ) {}

    public function handle(
        AgentGenerate $generator,
        AgentVerifikasi $verifikator,
        AgentPerbaiki $perbaiki,
    ): void {
        $varian = SoalVarian::with(['soalSumber', 'paket'])->find($this->soalVarianId);
        if (!$varian || !$varian->soalSumber || !$varian->paket) {
            return;
        }

        $existingStems = SoalVarian::where('soal_sumber_id', $varian->soal_sumber_id)
            ->pluck('pertanyaan')
            ->filter()
            ->values()
            ->all();

        try {
            $pengganti = $generator->generate($varian->soalSumber, $varian->paket, $existingStems);

            // Salin hasil regenerasi ke record varian yang sama agar ID/urutan tetap rapi
            $varian->update([
                'pertanyaan' => $pengganti->pertanyaan,
                'opsi' => $pengganti->opsi,
                'kunci' => $pengganti->kunci,
                'status' => SoalVarian::STATUS_DIBUAT,
                'jumlah_percobaan' => 0,
                'alasan_gagal' => null,
                'keputusan_guru' => 'pending',
                'sudah_diregenerasi' => true,
                'opsi_akhir' => null,
                'kunci_akhir' => null,
            ]);
            $pengganti->delete();

            for ($attempt = 0; $attempt <= ProsesBankSoalJob::MAX_REPAIR_ATTEMPTS; $attempt++) {
                $hasil = $verifikator->verify($varian);

                if ($hasil['lolos']) {
                    $varian->update([
                        'status' => SoalVarian::STATUS_LOLOS,
                        'alasan_gagal' => null,
                    ]);

                    return;
                }

                if ($attempt < ProsesBankSoalJob::MAX_REPAIR_ATTEMPTS) {
                    $varian = $perbaiki->repair($varian, $hasil['alasan']);
                    continue;
                }

                $varian->update([
                    'status' => SoalVarian::STATUS_GAGAL,
                    'alasan_gagal' => $hasil['alasan'],
                ]);
            }
        } catch (Throwable $e) {
            $varian->update([
                'status' => SoalVarian::STATUS_GAGAL,
                'alasan_gagal' => 'Regenerasi gagal: ' . $e->getMessage(),
                'sudah_diregenerasi' => true,
            ]);
        }
    }
}
