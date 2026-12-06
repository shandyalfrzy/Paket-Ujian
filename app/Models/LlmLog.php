<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LlmLog extends Model
{
    use HasFactory;

    protected $table = 'llm_log';

    protected $fillable = [
        'bank_soal_id',
        'soal_sumber_id',
        'soal_varian_id',
        'penyedia',
        'model',
        'peran_agen',
        'prompt',
        'respons',
        'durasi_ms',
        'hasil',
        'pesan_error',
    ];

    protected function casts(): array
    {
        return [
            'durasi_ms' => 'integer',
        ];
    }

    public function bankSoal(): BelongsTo
    {
        return $this->belongsTo(BankSoal::class);
    }
}
