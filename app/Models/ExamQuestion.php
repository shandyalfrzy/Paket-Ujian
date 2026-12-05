<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ExamQuestion extends Model
{
    use HasFactory;

    protected $fillable = [
        'exam_package_id',
        'package_label',
        'question_number',
        'source_stem',
        'variant_stem',
        'options',
        'answer_key',
        'topic',
        'competency',
        'cognitive_level',
        'verification_status',
        'review_status',
    ];

    protected function casts(): array
    {
        return [
            'question_number' => 'integer',
            'options' => 'array',
        ];
    }

    public function examPackage(): BelongsTo
    {
        return $this->belongsTo(ExamPackage::class);
    }
}
