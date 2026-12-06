<?php

namespace App\Jobs;

use App\Agents\AgentAnalisis;
use App\Agents\AgentGenerate;
use App\Agents\AgentParser;
use App\Agents\AgentPerbaiki;
use App\Agents\AgentVerifikasi;
use App\Models\BankSoal;
use App\Models\Paket;
use App\Models\SoalVarian;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Throwable;

class ProsesBankSoalJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public const MAX_REPAIR_ATTEMPTS = 2;

    public int $timeout = 900;
    public int $tries = 1;

    public function __construct(
        public readonly int $bankSoalId,
    ) {}

    public function handle(
        AgentParser $parser,
        AgentAnalisis $analisis,
        AgentGenerate $generator,
        AgentVerifikasi $verifikator,
        AgentPerbaiki $perbaiki,
    ): void {
        $bankSoal = BankSoal::find($this->bankSoalId);
        if (!$bankSoal || $bankSoal->status === BankSoal::STATUS_CANCELLED) {
            return;
        }

        $bankSoal->update([
            'status' => BankSoal::STATUS_PROCESSING,
            'pesan_error' => null,
        ]);

        try {
            // [1] PARSING (F2)
            $soalSumberList = $parser->parse($bankSoal);

            // Siapkan paket A, B, (C)
            $kodePaket = $bankSoal->jumlah_versi === 3 ? ['A', 'B', 'C'] : ['A', 'B'];
            $paketList = collect();
            foreach ($kodePaket as $kode) {
                $paketList->push(
                    Paket::firstOrCreate(
                        ['bank_soal_id' => $bankSoal->id, 'kode' => $kode],
                        ['status' => Paket::STATUS_DRAFT],
                    )
                );
            }

            // [2] ANALISIS (F3) + [3] GENERATE (F4) + [4]-[5] VERIFIKASI & PERBAIKI (F5)
            foreach ($soalSumberList as $soalSumber) {
                if ($this->isCancelled($bankSoal)) {
                    return;
                }

                $soalSumber = $analisis->analyze($soalSumber);
                $existingStems = [];

                foreach ($paketList as $paket) {
                    if ($this->isCancelled($bankSoal)) {
                        return;
                    }

                    $varian = $generator->generate($soalSumber, $paket, $existingStems);
                    $existingStems[] = $varian->pertanyaan;

                    $this->verifyWithRepairLoop($varian, $verifikator, $perbaiki);
                }
            }

            if (!$this->isCancelled($bankSoal)) {
                $bankSoal->update([
                    'status' => BankSoal::STATUS_REVIEW_READY,
                    'pesan_error' => null,
                ]);
            }
        } catch (Throwable $e) {
            $bankSoal->update([
                'status' => BankSoal::STATUS_FAILED,
                'pesan_error' => $e->getMessage(),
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
