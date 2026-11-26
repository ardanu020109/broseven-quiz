<?php

namespace App\Policies;

use App\Models\Assignment;
use App\Models\User;

class AssignmentPolicy
{
    /** Hanya teacher pemilik yang boleh mengelola assignment. */
    public function manage(User $user, Assignment $assignment): bool
    {
        return $user->isTeacher() && (int) $assignment->teacher_id === (int) $user->id;
    }
}
