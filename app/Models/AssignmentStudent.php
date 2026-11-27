<?php

namespace App\Models;

use App\Enums\AssignmentStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class AssignmentStudent extends Model
{
    /** Semua atribut diisi eksplisit oleh service. */
    protected $fillable = [];

    protected function casts(): array
    {
        return [
            'status' => AssignmentStatus::class,
        ];
    }

    public function assignment(): BelongsTo
    {
        return $this->belongsTo(Assignment::class);
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(User::class, 'student_id')->withTrashed();
    }

    public function attempt(): HasOne
    {
        return $this->hasOne(ExamAttempt::class, 'assignment_student_id');
    }
}
