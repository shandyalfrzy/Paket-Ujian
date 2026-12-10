<?php

namespace App\Jobs;

use App\Agents\AgentAnalisis;
use App\Agents\AgentGenerate;
use App\Agents\AgentPerbaiki;
use App\Agents\AgentVerifikasi;
use App\Models\BankSoal;
use App\Models\SoalSumber;
use App\Models\SoalVarian;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Throwable;

class ProsesSoalJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public const MAX_REPAIR_ATTEMPTS = 2;

    public int $timeout = 300;
    public int $tries = 1;

    public function __construct(
        public readonly int $soalSumberId,
    ) {}

    public function handle(
        AgentAnalisis $analisis,
        AgentGenerate $generator,
        AgentVerifikasi $verifikator,
        AgentPerbaiki $perbaiki,
    ): void {
        $soalSumber = SoalSumber::with('bankSoal')->find($this->soalSumberId);
        if (!$soalSumber || !$soalSumber->bankSoal) {
            return;
        }

        $bankSoal = $soalSumber->bankSoal;
        if ($bankSoal->status === BankSoal::STATUS_CANCELLED) {
            return;
        }

        $soalSumber = $analisis->analyze($soalSumber);
        $paketList = $bankSoal->paket()->orderBy('kode')->get();

        $existingStems = SoalVarian::where('soal_sumber_id', $soalSumber->id)
            ->pluck('pertanyaan')
            ->filter()
            ->values()
            ->all();

        foreach ($paketList as $paket) {
            if ($this->isCancelled($bankSoal)) {
                return;
            }

            $varian = SoalVarian::where('soal_sumber_id', $soalSumber->id)
                ->where('paket_id', $paket->id)
                ->first();

            if ($varian !== null) {
                if (in_array($varian->status, [
                    SoalVarian::STATUS_LOLOS,
                    SoalVarian::STATUS_GAGAL,
                    SoalVarian::STATUS_DISETUJUI,
                    SoalVarian::STATUS_DITOLAK,
                ], true)) {
                    continue;
                }

                $this->verifyWithRepairLoop($varian, $verifikator, $perbaiki);
                continue;
            }

            $varian = $generator->generate($soalSumber, $paket, $existingStems);
            $existingStems[] = $varian->pertanyaan;

            $this->verifyWithRepairLoop($varian, $verifikator, $perbaiki);
        }
    }

    public function failed(Throwable $e): void
    {
        $soalSumber = SoalSumber::with('bankSoal')->find($this->soalSumberId);
        $bankSoal = $soalSumber?->bankSoal;

        if ($bankSoal && $bankSoal->status !== BankSoal::STATUS_CANCELLED) {
            $bankSoal->update([
                'status' => BankSoal::STATUS_FAILED,
                'pesan_error' => $e->getMessage() !== '' ? $e->getMessage() : 'Pemrosesan soal gagal atau melebihi batas waktu.',
            ]);
        }
    }

    private function verifyWithRepairLoop(
        SoalVarian $varian,
        AgentVerifikasi $verifikator,
        AgentPerbaiki $perbaiki,
    ): void {
        for ($repairAttempt = 0; $repairAttempt <= self::MAX_REPAIR_ATTEMPTS; $repairAttempt++) {
            $hasil = $verifikator->verify($varian);

            if ($hasil['lolos']) {
                $varian->update([
                    'status' => SoalVarian::STATUS_LOLOS,
                    'alasan_gagal' => null,
                ]);

                return;
            }

            if ($repairAttempt < self::MAX_REPAIR_ATTEMPTS) {
                $varian = $perbaiki->repair($varian, $hasil['alasan']);
                continue;
            }

            $varian->update([
                'status' => SoalVarian::STATUS_GAGAL,
                'alasan_gagal' => $hasil['alasan'],
            ]);
        }
    }

    private function isCancelled(BankSoal $bankSoal): bool
    {
        return $bankSoal->fresh()?->status === BankSoal::STATUS_CANCELLED;
    }
}
