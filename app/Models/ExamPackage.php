<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ExamPackage extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'title',
        'subject',
        'version_count',
        'source_filename',
        'source_path',
        'source_size',
        'question_count',
        'status',
        'error_message',
    ];

    protected function casts(): array
    {
        return [
            'version_count' => 'integer',
            'source_size' => 'integer',
            'question_count' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function questions(): HasMany
    {
        return $this->hasMany(ExamQuestion::class)->orderBy('package_label')->orderBy('question_number');
    }
}
