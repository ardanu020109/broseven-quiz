<?php

namespace App\Services;

use App\Enums\AssignmentStatus;
use App\Models\ActivityLog;
use App\Models\ExamAttempt;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class StudentDashboardService
{
    public function __construct(
        private readonly ExamService $exams,
        private readonly AssignmentStatusService $statuses,
        private readonly StudentResultService $results,
    ) {
    }

    public function summary(User $student): array
    {
        // Kumpulkan ujian yang waktunya habis dan periksa yang belum dinilai.
        $this->results->prepare($student);
        $this->statuses->syncExpiredForStudent($student->id);

        $byStatus = DB::table('assignment_students')
            ->where('student_id', $student->id)
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $count = fn (AssignmentStatus $status) => (int) ($byStatus[$status->value] ?? 0);

        $scores = ExamAttempt::query()
            ->where('student_id', $student->id)
            ->whereNotNull('graded_at')
            ->selectRaw('COUNT(*) as graded, SUM(total_score) as total, AVG(percentage) as average, MAX(percentage) as highest')
            ->first();

        $last = ExamAttempt::query()
            ->with('package')
            ->where('student_id', $student->id)
            ->orderByRaw('COALESCE(submitted_at, started_at) DESC')
            ->first();

        $upcoming = $this->exams->listQuery($student)
            ->whereIn('assignment_students.status', [AssignmentStatus::InProgress->value, AssignmentStatus::Assigned->value])
            ->orderByRaw("FIELD(assignment_students.status, 'in_progress', 'assigned')")
            ->orderBy('assignment_students.id')
            ->limit(4)
            ->get()
            ->map(fn ($row) => $this->exams->describe($row))
            ->all();

        return [
            'counts' => [
                'total' => array_sum(array_map('intval', $byStatus->all())),
                'not_started' => $count(AssignmentStatus::Assigned),
                'in_progress' => $count(AssignmentStatus::InProgress),
                'completed' => $count(AssignmentStatus::Completed),
                'expired' => $count(AssignmentStatus::Expired),
            ],
            'scores' => [
                'graded' => (int) ($scores->graded ?? 0),
                'total' => $scores && $scores->graded > 0 ? round((float) $scores->total, 2) : null,
                'average' => $scores && $scores->graded > 0 ? round((float) $scores->average, 1) : null,
                'highest' => $scores && $scores->graded > 0 ? round((float) $scores->highest, 1) : null,
            ],
            'last_activity' => $last ? [
                'title' => $last->package?->title,
                'kind' => $last->submitted_at ? 'submitted' : 'started',
                'at' => ($last->submitted_at ?? $last->started_at)?->toIso8601String(),
            ] : null,
            'upcoming' => $upcoming,
            'recent_results' => $this->recentResults($student),
            'recent_activities' => ActivityLog::query()
                ->where('user_id', $student->id)
                ->latest('created_at')
                ->latest('id')
                ->limit(8)
                ->get()
                ->map(fn (ActivityLog $log) => [
                    'id' => $log->id,
                    'action' => $log->action,
                    'description' => $log->description,
                    'created_at' => $log->created_at?->toIso8601String(),
                ])
                ->all(),
        ];
    }

    /** @return array<int, array<string, mixed>> */
    private function recentResults(User $student): array
    {
        return ExamAttempt::query()
            ->with('package')
            ->where('student_id', $student->id)
            ->whereNotNull('graded_at')
            ->orderByDesc('submitted_at')
            ->orderByDesc('id')
            ->limit(4)
            ->get()
            ->map(fn (ExamAttempt $a) => [
                'id' => $a->id,
                'title' => $a->package?->title,
                'percentage' => round((float) $a->percentage, 1),
                'passed' => (bool) $a->passed,
                'submitted_at' => $a->submitted_at?->toIso8601String(),
            ])
            ->all();
    }
}
