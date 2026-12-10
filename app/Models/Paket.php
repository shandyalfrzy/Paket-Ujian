<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Paket extends Model
{
    use HasFactory;

    public const STATUS_DRAFT = 'draft';
    public const STATUS_SIAP = 'siap';

    protected $table = 'paket';

    protected $fillable = [
        'bank_soal_id',
        'kode',
        'status',
    ];

    public function bankSoal(): BelongsTo
    {
        return $this->belongsTo(BankSoal::class);
    }

    public function soalVarian(): HasMany
    {
        return $this->hasMany(SoalVarian::class)->orderBy('nomor');
    }

    public function koreksiUnggahan(): HasMany
    {
        return $this->hasMany(KoreksiUnggahan::class);
    }
}
