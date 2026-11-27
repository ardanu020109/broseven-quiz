<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class TeacherDashboardService
{
    public function summary(User $teacher): array
    {
        $studentIds = User::query()->students()->where('teacher_id', $teacher->id)->select('id');

        return [
            'counts' => $this->counts($teacher),
            'top_student' => $this->topStudent($teacher),
            'charts' => ['logins' => $this->logins(clone $studentIds)],
            'recent_activities' => $this->activities($teacher, clone $studentIds),
        ];
    }

    private function counts(User $teacher): array
    {
        $students = User::query()->students()->where('teacher_id', $teacher->id);
        $id = $teacher->id;

        $packages = $this->ready('question_packages', ['teacher_id', 'deleted_at'])
            ? DB::table('question_packages')->where('teacher_id', $id)->whereNull('deleted_at')->count()
            : 0;

        $questions = $this->ready('questions', ['question_package_id']) && $this->ready('question_packages', ['teacher_id', 'deleted_at'])
            ? DB::table('questions')
                ->join('question_packages', 'question_packages.id', '=', 'questions.question_package_id')
                ->where('question_packages.teacher_id', $id)
                ->whereNull('question_packages.deleted_at')
                ->count()
            : 0;

        $assignments = $this->ready('assignments', ['teacher_id'])
            ? DB::table('assignments')->where('teacher_id', $id)->count()
            : 0;

        $average = $this->ready('exam_attempts', ['teacher_id', 'percentage', 'submitted_at'])
            ? DB::table('exam_attempts')->where('teacher_id', $id)->whereNotNull('submitted_at')->avg('percentage')
            : null;

        return [
            'students_total' => (clone $students)->count(),
            'students_active' => (clone $students)->where('is_active', true)->count(),
            'packages_total' => $packages,
            'questions_total' => $questions,
            'assignments_total' => $assignments,
            'exams_in_progress' => $this->assignmentStatus($id, 'in_progress'),
            'exams_completed' => $this->assignmentStatus($id, 'completed'),
            'average_score' => $average === null ? null : round((float) $average, 1),
        ];
    }

    private function assignmentStatus(int $teacherId, string $status): int
    {
        if (! $this->ready('assignment_students', ['assignment_id', 'status']) || ! $this->ready('assignments', ['teacher_id'])) {
            return 0;
        }

        return DB::table('assignment_students')
            ->join('assignments', 'assignments.id', '=', 'assignment_students.assignment_id')
            ->where('assignments.teacher_id', $teacherId)
            ->where('assignment_students.status', $status)
            ->count();
    }

    private function topStudent(User $teacher): ?array
    {
        if (! $this->ready('exam_attempts', ['teacher_id', 'student_id', 'percentage', 'submitted_at'])) {
            return null;
        }

        $row = DB::table('exam_attempts')
            ->join('users', 'users.id', '=', 'exam_attempts.student_id')
            ->where('exam_attempts.teacher_id', $teacher->id)
            ->whereNotNull('exam_attempts.submitted_at')
            ->whereNotNull('exam_attempts.percentage')
            ->orderByDesc('exam_attempts.percentage')
            ->orderBy('exam_attempts.submitted_at')
            ->first(['users.name', 'exam_attempts.percentage']);

        return $row ? ['name' => $row->name, 'percentage' => round((float) $row->percentage, 1)] : null;
    }

    /** @return array<int, array{date: string, total: int}> */
    private function logins($studentIds): array
    {
        $timezone = config('broseven.display_timezone', 'Asia/Makassar');
        $start = CarbonImmutable::now($timezone)->startOfDay()->subDays(6);

        $perDay = ActivityLog::query()
            ->where('action', 'auth.login')
            ->whereIn('user_id', $studentIds)
            ->where('created_at', '>=', $start->setTimezone('UTC'))
            ->pluck('created_at')
            ->countBy(fn ($at) => CarbonImmutable::parse($at)->setTimezone($timezone)->format('Y-m-d'));

        $result = [];

        for ($i = 0; $i < 7; $i++) {
            $date = $start->addDays($i)->format('Y-m-d');
            $result[] = ['date' => $date, 'total' => (int) ($perDay[$date] ?? 0)];
        }

        return $result;
    }

    private function activities(User $teacher, $studentIds): array
    {
        return ActivityLog::query()
            ->with('user:id,name')
            ->where(fn ($q) => $q->where('user_id', $teacher->id)->orWhereIn('user_id', $studentIds))
            ->latest('created_at')
            ->latest('id')
            ->limit(10)
            ->get()
            ->map(fn (ActivityLog $log) => [
                'id' => $log->id,
                'action' => $log->action,
                'description' => $log->description,
                'user_name' => $log->user?->name,
                'created_at' => $log->created_at?->toIso8601String(),
            ])
            ->all();
    }

    /** Pastikan tabel dan kolom ada (tabel dibuat di fase mendatang). */
    private function ready(string $table, array $columns = []): bool
    {
        if (! Schema::hasTable($table)) {
            return false;
        }

        foreach ($columns as $column) {
            if (! Schema::hasColumn($table, $column)) {
                return false;
            }
        }

        return true;
    }
}
