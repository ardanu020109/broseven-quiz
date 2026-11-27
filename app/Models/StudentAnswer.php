<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StudentAnswer extends Model
{
    /** Semua atribut diisi eksplisit oleh service. */
    protected $fillable = [];

    protected function casts(): array
    {
        return [
            'answered_at' => 'datetime',
            'reviewed_at' => 'datetime',
            'is_correct' => 'boolean',
            'similarity' => 'float',
            'score' => 'float',
        ];
    }

    public function attempt(): BelongsTo
    {
        return $this->belongsTo(ExamAttempt::class, 'exam_attempt_id');
    }

    public function question(): BelongsTo
    {
        return $this->belongsTo(Question::class);
    }

    public function option(): BelongsTo
    {
        return $this->belongsTo(QuestionOption::class, 'question_option_id');
    }
}
