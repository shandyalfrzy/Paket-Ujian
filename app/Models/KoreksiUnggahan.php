<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class KoreksiUnggahan extends Model
{
    use HasFactory;

    public const STATUS_ANTRE = 'antre';
    public const STATUS_DIPROSES = 'diproses';
    public const STATUS_SELESAI = 'selesai';
    public const STATUS_GAGAL = 'gagal';

    protected $table = 'koreksi_unggahan';

    protected $fillable = [
        'bank_soal_id',
        'paket_id',
        'nama_berkas',
        'path_berkas',
        'jumlah_halaman',
        'status',
        'pesan_error',
    ];

    protected function casts(): array
    {
        return [
            'jumlah_halaman' => 'integer',
        ];
    }

    public function bankSoal(): BelongsTo
    {
        return $this->belongsTo(BankSoal::class);
    }

    public function paket(): BelongsTo
    {
        return $this->belongsTo(Paket::class);
    }

    public function lembar(): HasMany
    {
        return $this->hasMany(LembarKoreksi::class)->orderBy('halaman');
    }
}
