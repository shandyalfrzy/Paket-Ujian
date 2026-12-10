<?php

namespace App\Jobs;

use App\Agents\AgentParser;
use App\Models\BankSoal;
use App\Models\Paket;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Bus;
use Throwable;

class ProsesBankSoalJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $timeout = 300;
    public int $tries = 1;

    public function __construct(
        public readonly int $bankSoalId,
    ) {}

    public function handle(AgentParser $parser): void
    {
        $bankSoal = BankSoal::find($this->bankSoalId);
        if (!$bankSoal || $bankSoal->status === BankSoal::STATUS_CANCELLED) {
            return;
        }

        $bankSoal->update([
            'status' => BankSoal::STATUS_PROCESSING,
            'pesan_error' => null,
        ]);

        try {
            $soalSumberList = $parser->parse($bankSoal);

            $kodePaket = $bankSoal->jumlah_versi === 3 ? ['A', 'B', 'C'] : ['A', 'B'];
            foreach ($kodePaket as $kode) {
                Paket::firstOrCreate(
                    ['bank_soal_id' => $bankSoal->id, 'kode' => $kode],
                    ['status' => Paket::STATUS_DRAFT],
                );
            }

            if ($this->isCancelled($bankSoal)) {
                return;
            }

            $jobs = [];
            foreach ($soalSumberList as $soalSumber) {
                $jobs[] = new ProsesSoalJob($soalSumber->id);
            }
            $jobs[] = new SelesaikanBankSoalJob($bankSoal->id);

            $bankSoalId = $bankSoal->id;

            Bus::chain($jobs)
                ->catch(function (Throwable $e) use ($bankSoalId): void {
                    $bank = BankSoal::find($bankSoalId);
                    if ($bank && $bank->status !== BankSoal::STATUS_CANCELLED) {
                        $bank->update([
                            'status' => BankSoal::STATUS_FAILED,
                            'pesan_error' => $e->getMessage(),
                        ]);
                    }
                })
                ->dispatch();
        } catch (Throwable $e) {
            $bankSoal->update([
                'status' => BankSoal::STATUS_FAILED,
                'pesan_error' => $e->getMessage(),
            ]);
        }
    }

    public function failed(Throwable $e): void
    {
        $bankSoal = BankSoal::find($this->bankSoalId);
        if ($bankSoal && $bankSoal->status !== BankSoal::STATUS_CANCELLED) {
            $bankSoal->update([
                'status' => BankSoal::STATUS_FAILED,
                'pesan_error' => $e->getMessage() !== '' ? $e->getMessage() : 'Pemrosesan bank soal gagal atau melebihi batas waktu.',
            ]);
        }
    }

    private function isCancelled(BankSoal $bankSoal): bool
    {
        return $bankSoal->fresh()?->status === BankSoal::STATUS_CANCELLED;
    }
}
