<?php

namespace App\Jobs;

use App\Models\BankSoal;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class SelesaikanBankSoalJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $timeout = 60;
    public int $tries = 1;

    public function __construct(
        public readonly int $bankSoalId,
    ) {}

    public function handle(): void
    {
        $bankSoal = BankSoal::find($this->bankSoalId);
        if (!$bankSoal || $bankSoal->status === BankSoal::STATUS_CANCELLED) {
            return;
        }

        $bankSoal->update([
            'status' => BankSoal::STATUS_REVIEW_READY,
            'pesan_error' => null,
        ]);
    }
}
