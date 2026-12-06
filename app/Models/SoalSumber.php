<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SoalSumber extends Model
{
    use HasFactory;

    protected $table = 'soal_sumber';

    protected $fillable = [
        'bank_soal_id',
        'nomor',
        'pertanyaan',
        'opsi',
        'kunci',
        'materi',
        'kompetensi',
        'level_kognitif',
    ];

    protected function casts(): array
    {
        return [
            'nomor' => 'integer',
            'opsi' => 'array',
        ];
    }

    public function bankSoal(): BelongsTo
    {
        return $this->belongsTo(BankSoal::class);
    }

    public function varian(): HasMany
    {
        return $this->hasMany(SoalVarian::class);
    }

    public function hasAnalisis(): bool
    {
        return !empty($this->materi) && !empty($this->kompetensi) && !empty($this->level_kognitif);
    }
}
