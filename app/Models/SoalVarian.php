<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SoalVarian extends Model
{
    use HasFactory;

    public const STATUS_DIBUAT = 'dibuat';
    public const STATUS_DIVERIFIKASI = 'diverifikasi';
    public const STATUS_PERLU_PERBAIKAN = 'perlu_perbaikan';
    public const STATUS_LOLOS = 'lolos';
    public const STATUS_DISETUJUI = 'disetujui';
    public const STATUS_DITOLAK = 'ditolak';
    public const STATUS_GAGAL = 'gagal';

    protected $table = 'soal_varian';

    protected $fillable = [
        'bank_soal_id',
        'paket_id',
        'soal_sumber_id',
        'nomor',
        'pertanyaan',
        'opsi',
        'kunci',
        'status',
        'jumlah_percobaan',
        'alasan_gagal',
        'keputusan_guru',
        'sudah_diregenerasi',
        'opsi_akhir',
        'kunci_akhir',
    ];

    protected function casts(): array
    {
        return [
            'nomor' => 'integer',
            'opsi' => 'array',
            'jumlah_percobaan' => 'integer',
            'sudah_diregenerasi' => 'boolean',
            'opsi_akhir' => 'array',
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

    public function soalSumber(): BelongsTo
    {
        return $this->belongsTo(SoalSumber::class);
    }

    /**
     * Format agar cocok dengan prop `questions` di halaman Review.vue.
     *
     * @return array<string, mixed>
     */
    public function toFrontendArray(): array
    {
        $verificationStatus = match ($this->status) {
            self::STATUS_LOLOS, self::STATUS_DISETUJUI, self::STATUS_DITOLAK => 'passed',
            self::STATUS_GAGAL => 'failed',
            default => 'pending',
        };

        return [
            'id' => $this->id,
            'package_label' => $this->paket?->kode ?? 'A',
            'question_number' => $this->nomor,
            'source_stem' => $this->soalSumber?->pertanyaan ?? '',
            'variant_stem' => $this->pertanyaan,
            'options' => $this->opsi ?? [],
            'answer_key' => $this->kunci,
            'topic' => $this->soalSumber?->materi,
            'competency' => $this->soalSumber?->kompetensi,
            'cognitive_level' => $this->soalSumber?->level_kognitif,
            'verification_status' => $verificationStatus,
            'review_status' => $this->keputusan_guru ?? 'pending',
            'status' => $this->status,
            'already_regenerated' => (bool) $this->sudah_diregenerasi,
            'failure_reason' => $this->alasan_gagal,
        ];
    }
}
