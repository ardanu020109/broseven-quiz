<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Assignment extends Model
{
    /** teacher_id dan question_package_id diisi eksplisit oleh service (tidak dari input). */
    protected $fillable = [
        'start_at',
        'deadline_at',
        'duration_minutes',
    ];

    protected function casts(): array
    {
        return [
            'start_at' => 'datetime',
            'deadline_at' => 'datetime',
            'duration_minutes' => 'integer',
        ];
    }

    public function scopeOwnedBy(Builder $query, User|int $owner): Builder
    {
        return $query->where('assignments.teacher_id', $owner instanceof User ? $owner->id : $owner);
    }

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'teacher_id');
    }

    public function package(): BelongsTo
    {
        return $this->belongsTo(QuestionPackage::class, 'question_package_id')->withTrashed();
    }

    public function students(): HasMany
    {
        return $this->hasMany(AssignmentStudent::class);
    }

    /** upcoming | running | ended */
    public function phase(): string
    {
        $now = now();

        if ($now->lt($this->start_at)) {
            return 'upcoming';
        }

        return $now->gt($this->deadline_at) ? 'ended' : 'running';
    }
}
