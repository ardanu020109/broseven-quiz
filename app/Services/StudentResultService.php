<?php

namespace App\Services;

use App\Exceptions\ExamException;
use App\Models\ExamAttempt;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;
use Throwable;

/**
 * Hasil ujian dari sisi student. Semua query dikunci ke student yang login.
 */
class StudentResultService
{
    public function __construct(
        private readonly ExamService $exams,
        private readonly ExamGradingService $grader,
        private readonly ExamResultService $results,
    ) {
    }

    /** Kumpulkan ujian milik student yang waktunya habis, lalu periksa yang belum dinilai. */
    public function prepare(User $student): void
    {
        $this->exams->finalizeExpired($student->id);

        ExamAttempt::query()
            ->where('student_id', $student->id)
            ->whereNotNull('submitted_at')
            ->whereNull('graded_at')
            ->orderBy('id')
            ->limit(20)
            ->get()
            ->each(function (ExamAttempt $attempt) {
                try {
                    $this->grader->grade($attempt);
                } catch (Throwable $e) {
                    report($e);
                }
            });
    }

    /** @param  array{search: string, result: ?string, sort: string, dir: string}  $filters */
    public function listQuery(User $student, array $filters): Builder
    {
        $query = ExamAttempt::query()
            ->where('student_id', $student->id)
            ->whereNotNull('submitted_at')
            ->with(['package', 'teacher:id,name']);

        if ($filters['search'] !== '') {
            $like = '%'.addcslashes(mb_substr($filters['search'], 0, 100), '\\%_').'%';

            $query->whereHas('package', fn ($q) => $q->where('title', 'like', $like));
        }

        match ($filters['result']) {
            'passed' => $query->whereNotNull('graded_at')->where('passed', true),
            'failed' => $query->whereNotNull('graded_at')->where('passed', false),
            'pending' => $query->whereNull('graded_at'),
            default => null,
        };

        $direction = $filters['dir'] === 'asc' ? 'asc' : 'desc';

        if ($filters['sort'] === 'percentage') {
            $query->orderByRaw('percentage IS NULL')->orderBy('percentage', $direction);
        } else {
            $query->orderBy('submitted_at', $direction);
        }

        return $query->orderBy('id', $direction);
    }

    /** Ringkasan satu attempt (tanpa soal dan tanpa kunci jawaban). */
    public function present(ExamAttempt $attempt): array
    {
        $graded = $attempt->graded_at !== null;

        return [
            'id' => $attempt->id,
            'title' => $attempt->package?->title,
            'teacher_name' => $attempt->teacher?->name,
            'started_at' => $attempt->started_at?->toIso8601String(),
            'submitted_at' => $attempt->submitted_at?->toIso8601String(),
            'submit_reason' => $attempt->submit_reason,
            'duration_seconds' => $attempt->started_at && $attempt->submitted_at
                ? (int) round($attempt->started_at->diffInSeconds($attempt->submitted_at, true))
                : null,
            'question_count' => count($attempt->question_order ?? []),
            'graded' => $graded,
            'correct_count' => $graded ? $attempt->correct_count : null,
            'wrong_count' => $graded ? $attempt->wrong_count : null,
            'unanswered_count' => $graded ? $attempt->unanswered_count : null,
            'essay_count' => $graded ? $attempt->essay_count : null,
            'total_score' => $graded ? round((float) $attempt->total_score, 2) : null,
            'max_score' => $graded ? round((float) $attempt->max_score, 2) : null,
            'percentage' => $graded ? round((float) $attempt->percentage, 2) : null,
            'passed' => $graded ? (bool) $attempt->passed : null,
            'passing_score' => $attempt->package?->passing_score,
            'review_allowed' => (bool) $attempt->package?->show_answer_review,
        ];
    }

    /** Statistik dan tren nilai (10 hasil terakhir). */
    public function summary(User $student): array
    {
        $row = ExamAttempt::query()
            ->where('student_id', $student->id)
            ->whereNotNull('submitted_at')
            ->selectRaw('COUNT(*) as total')
            ->selectRaw('SUM(CASE WHEN graded_at IS NOT NULL THEN 1 ELSE 0 END) as graded')
            ->selectRaw('AVG(percentage) as average')
            ->selectRaw('MAX(percentage) as highest')
            ->selectRaw('SUM(CASE WHEN passed = 1 THEN 1 ELSE 0 END) as passed')
            ->first();

        $graded = (int) ($row->graded ?? 0);

        $trend = ExamAttempt::query()
            ->with('package')
            ->where('student_id', $student->id)
            ->whereNotNull('graded_at')
            ->orderByDesc('submitted_at')
            ->orderByDesc('id')
            ->limit(10)
            ->get()
            ->reverse()
            ->values()
            ->map(fn (ExamAttempt $a) => [
                'id' => $a->id,
                'title' => $a->package?->title,
                'percentage' => round((float) $a->percentage, 1),
                'passed' => (bool) $a->passed,
                'submitted_at' => $a->submitted_at?->toIso8601String(),
            ])
            ->all();

        return [
            'total' => (int) ($row->total ?? 0),
            'graded' => $graded,
            'average' => $graded ? round((float) $row->average, 1) : null,
            'highest' => $graded ? round((float) $row->highest, 1) : null,
            'passed' => (int) ($row->passed ?? 0),
            'trend' => $trend,
        ];
    }

    /**
     * Detail hasil. Soal, kunci jawaban, dan pembahasan hanya disertakan jika
     * teacher mengizinkan (show_answer_review). Jika tidak, daftar soal KOSONG.
     */
    public function detail(User $student, int $attemptId): array
    {
        $attempt = ExamAttempt::query()->where('student_id', $student->id)->findOrFail($attemptId);
        Gate::authorize('view', $attempt);

        if ($attempt->submitted_at === null) {
            throw new ExamException('in_progress', 'Ujian ini belum selesai dikerjakan.');
        }

        if ($attempt->graded_at === null) {
            $this->grader->grade($attempt);
            $attempt = ExamAttempt::query()->findOrFail($attemptId);
        }

        $attempt->load(['package', 'teacher:id,name']);

        $data = $this->present($attempt);

        // ExamResultService::detail() memuat kunci jawaban: hanya dipanggil bila diizinkan.
        $data['questions'] = $data['review_allowed']
            ? $this->results->detail($attempt)['questions']
            : [];

        return $data;
    }
}
