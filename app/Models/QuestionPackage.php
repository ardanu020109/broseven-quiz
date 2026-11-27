<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class QuestionPackage extends Model
{
    use SoftDeletes;

    /** teacher_id, category_id, start_at, end_at, dan is_active diisi eksplisit oleh service. */
    protected $fillable = [
        'title',
        'description',
        'duration_minutes',
        'passing_score',
        'shuffle_questions',
        'shuffle_options',
        'show_answer_review',
    ];

    protected function casts(): array
    {
        return [
            'start_at' => 'datetime',
            'end_at' => 'datetime',
            'duration_minutes' => 'integer',
            'passing_score' => 'integer',
            'shuffle_questions' => 'boolean',
            'shuffle_options' => 'boolean',
            'show_answer_review' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function scopeOwnedBy(Builder $query, User|int $owner): Builder
    {
        return $query->where('teacher_id', $owner instanceof User ? $owner->id : $owner);
    }

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'teacher_id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(QuestionCategory::class, 'category_id');
    }

    public function questions(): HasMany
    {
        return $this->hasMany(Question::class);
    }

    public function assignmentStudents(): HasMany
    {
        return $this->hasMany(\App\Models\AssignmentStudent::class, 'question_package_id');
    }

    public function attempts(): HasMany
    {
        return $this->hasMany(\App\Models\ExamAttempt::class, 'question_package_id');
    }

    /** draft | scheduled | open | ended */
    public function availability(): string
    {
        if (! $this->is_active) {
            return 'draft';
        }

        $now = now();

        if ($this->start_at && $now->lt($this->start_at)) {
            return 'scheduled';
        }

        if ($this->end_at && $now->gt($this->end_at)) {
            return 'ended';
        }

        return 'open';
    }
}
