<?php

namespace App\Policies;

use App\Models\ExamAttempt;
use App\Models\User;

class ExamAttemptPolicy
{
    /** Hanya teacher pemilik assignment yang boleh melihat dan memeriksa hasil ujian. */
    public function manage(User $user, ExamAttempt $attempt): bool
    {
        return $user->isTeacher() && (int) $attempt->teacher_id === (int) $user->id;
    }
}
