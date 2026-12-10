<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LembarKoreksi extends Model
{
    use HasFactory;

    public const STATUS_DIPROSES = 'diproses';
    public const STATUS_PERLU_CEK = 'perlu_cek';
    public const STATUS_DIKONFIRMASI = 'dikonfirmasi';
    public const STATUS_GAGAL = 'gagal';

    protected $table = 'lembar_koreksi';

    protected $fillable = [
        'koreksi_unggahan_id',
        'halaman',
        'path_gambar',
        'path_debug',
        'no_absen',
        'nama_siswa',
        'jawaban_terbaca',
        'jawaban_final',
        'status',
        'skor_benar',
        'skor_total',
        'nilai',
        'pesan_error',
    ];

    protected function casts(): array
    {
        return [
            'halaman' => 'integer',
            'no_absen' => 'integer',
            'jawaban_terbaca' => 'array',
            'jawaban_final' => 'array',
            'skor_benar' => 'integer',
            'skor_total' => 'integer',
            'nilai' => 'float',
        ];
    }

    public function unggahan(): BelongsTo
    {
        return $this->belongsTo(KoreksiUnggahan::class, 'koreksi_unggahan_id');
    }

    public function jumlahMasalahTerbaca(): int
    {
        $jawaban = $this->jawaban_terbaca ?? [];
        $masalah = 0;
        foreach ($jawaban as $item) {
            $status = is_array($item) ? ($item['status'] ?? 'kosong') : 'kosong';
            if ($status !== 'ok') {
                $masalah++;
            }
        }

        return $masalah;
    }
}
