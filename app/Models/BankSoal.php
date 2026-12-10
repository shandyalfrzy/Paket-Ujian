<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BankSoal extends Model
{
    use HasFactory;

    public const STATUS_QUEUED = 'queued';
    public const STATUS_PROCESSING = 'processing';
    public const STATUS_REVIEW_READY = 'review_ready';
    public const STATUS_COMPLETED = 'completed';
    public const STATUS_FAILED = 'failed';
    public const STATUS_CANCELLED = 'cancelled';

    protected $table = 'bank_soal';

    protected $fillable = [
        'user_id',
        'judul',
        'mata_pelajaran',
        'kurikulum',
        'jumlah_versi',
        'nama_berkas',
        'path_berkas',
        'ukuran_berkas',
        'jumlah_soal',
        'teks_ekstrak',
        'status',
        'pesan_error',
    ];

    protected function casts(): array
    {
        return [
            'jumlah_versi' => 'integer',
            'ukuran_berkas' => 'integer',
            'jumlah_soal' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function soalSumber(): HasMany
    {
        return $this->hasMany(SoalSumber::class)->orderBy('nomor');
    }

    public function paket(): HasMany
    {
        return $this->hasMany(Paket::class)->orderBy('kode');
    }

    public function soalVarian(): HasMany
    {
        return $this->hasMany(SoalVarian::class)->orderBy('paket_id')->orderBy('nomor');
    }

    public function llmLogs(): HasMany
    {
        return $this->hasMany(LlmLog::class);
    }

    public function koreksiUnggahan(): HasMany
    {
        return $this->hasMany(KoreksiUnggahan::class);
    }

    /**
     * Format atribut agar selaras dengan prop halaman Vue yang sudah ada.
     *
     * @return array<string, mixed>
     */
    public function toFrontendArray(): array
    {
        return [
            'id' => $this->id,
            'title' => $this->judul,
            'subject' => $this->mata_pelajaran,
            'kurikulum' => $this->kurikulum,
            'version_count' => $this->jumlah_versi,
            'source_filename' => $this->nama_berkas,
            'source_size' => $this->ukuran_berkas,
            'question_count' => $this->jumlah_soal,
            'questions_count' => $this->soal_varian_count ?? 0,
            'status' => $this->status,
            'error_message' => $this->pesan_error,
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
