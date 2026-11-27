<?php

namespace App\Services;

use App\Enums\AssignmentStatus;
use App\Models\Assignment;
use App\Models\AssignmentStudent;
use Illuminate\Support\Facades\DB;

class AssignmentStatusService
{
    /**
     * Tandai student yang belum mulai sebagai Expired jika deadline sudah lewat.
     * Dipanggil secara lazy saat daftar atau detail dibuka (satu query UPDATE).
     */
    public function syncExpired(?int $teacherId = null): int
    {
        $query = DB::table('assignment_students')
            ->join('assignments', 'assignments.id', '=', 'assignment_students.assignment_id')
            ->where('assignment_students.status', AssignmentStatus::Assigned->value)
            ->where('assignments.deadline_at', '<', now());

        if ($teacherId !== null) {
            $query->where('assignments.teacher_id', $teacherId);
        }

        return $query->update([
            'assignment_students.status' => AssignmentStatus::Expired->value,
            'assignment_students.updated_at' => now(),
        ]);
    }

    /** Sama dengan syncExpired(), tetapi hanya untuk satu student (dipakai halaman student). */
    public function syncExpiredForStudent(int $studentId): int
    {
        return DB::table('assignment_students')
            ->join('assignments', 'assignments.id', '=', 'assignment_students.assignment_id')
            ->where('assignment_students.student_id', $studentId)
            ->where('assignment_students.status', AssignmentStatus::Assigned->value)
            ->where('assignments.deadline_at', '<', now())
            ->update([
                'assignment_students.status' => AssignmentStatus::Expired->value,
                'assignment_students.updated_at' => now(),
            ]);
    }

    /** Deadline diperpanjang: student Expired (yang belum pernah mulai) kembali menjadi Assigned. */
    public function reviveFor(Assignment $assignment): void
    {
        if (! $assignment->deadline_at->isFuture()) {
            return;
        }

        AssignmentStudent::query()
            ->where('assignment_id', $assignment->id)
            ->where('status', AssignmentStatus::Expired->value)
            ->update(['status' => AssignmentStatus::Assigned->value]);
    }
}
