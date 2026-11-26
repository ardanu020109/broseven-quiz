<?php

namespace App\Policies;

use App\Models\QuestionPackage;
use App\Models\User;

class QuestionPackagePolicy
{
    /** Hanya teacher pemilik yang boleh mengelola paket (dan soal di dalamnya). */
    public function manage(User $user, QuestionPackage $package): bool
    {
        return $user->isTeacher() && (int) $package->teacher_id === (int) $user->id;
    }
}
