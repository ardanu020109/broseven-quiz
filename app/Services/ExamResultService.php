<?php

namespace App\Services;

use App\Enums\QuestionType;
use App\Exceptions\ExamException;
use App\Models\AssignmentStudent;
use App\Models\ExamAttempt;
use App\Models\Question;
use App\Models\QuestionPackage;
use App\Models\StudentAnswer;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class ExamResultService
{
    public function __construct(private readonly ExamGradingService $grader)
    {
    }

    /**
     * Peringkat seluruh ujian ter-nilai pada paket: attempt_id => indeks (0 = peringkat 1).
     * Urutan: nilai tertinggi, lalu waktu pengerjaan tercepat, lalu waktu kumpul paling awal.
     *
     * @return array<int, int>
     */
    public function rankMap(int $packageId): array
    {
        $ids = ExamAttempt::query()
            ->where('question_package_id', $packageId)
            ->whereNotNull('graded_at')
            ->whereNotNull('submitted_at')
            ->orderByDesc('total_score')
            ->orderByRaw('TIMESTAMPDIFF(SECOND, started_at, submitted_at) ASC')
            ->orderBy('submitted_at')
            ->orderBy('id')
            ->pluck('id')
            ->all();

        return array_flip($ids);
    }

    /**
     * Query baris hasil: setiap student yang mendapat paket ini (selesai atau belum).
     *
     * @param  array{search: string, status: ?string, student_id: ?int, sort: string, dir: string}  $filters
     */
    public function rowsQuery(QuestionPackage $package, int $teacherId, array $filters): Builder
    {
        $query = AssignmentStudent::query()
            ->join('assignments', 'assignments.id', '=', 'assignment_students.assignment_id')
            ->join('users', 'users.id', '=', 'assignment_students.student_id')
            ->leftJoin('exam_attempts', 'exam_attempts.assignment_student_id', '=', 'assignment_students.id')
            ->where('assignment_students.question_package_id', $package->id)
            ->where('assignments.teacher_id', $teacherId)
            ->select(
                'assignment_students.id',
                'assignment_students.student_id',
                'assignment_students.status',
                'users.name as student_name',
                'users.username as student_username',
                'users.profile_photo as student_photo',
                'exam_attempts.id as attempt_id',
                'exam_attempts.correct_count',
                'exam_attempts.wrong_count',
                'exam_attempts.essay_count',
                'exam_attempts.unanswered_count',
                'exam_attempts.total_score',
                'exam_attempts.max_score',
                'exam_attempts.percentage',
                'exam_attempts.passed',
                'exam_attempts.graded_at',
                'exam_attempts.submitted_at',
                'exam_attempts.submit_reason',
                DB::raw('TIMESTAMPDIFF(SECOND, exam_attempts.started_at, exam_attempts.submitted_at) as duration_seconds')
            );

        if ($filters['search'] !== '') {
            $like = '%'.addcslashes(mb_substr($filters['search'], 0, 100), '\\%_').'%';
            $query->where(fn ($q) => $q->where('users.name', 'like', $like)->orWhere('users.username', 'like', $like));
        }

        if ($filters['status'] !== null) {
            $query->where('assignment_students.status', $filters['status']);
        }

        if ($filters['student_id'] !== null) {
            $query->where('assignment_students.student_id', $filters['student_id']);
        }

        $direction = $filters['dir'] === 'desc' ? 'desc' : 'asc';

        match ($filters['sort']) {
            'name' => $query->orderBy('users.name', $direction),
            'status' => $query->orderBy('assignment_students.status', $direction),
            'percentage' => $query->orderByRaw('exam_attempts.percentage IS NULL')
                ->orderBy('exam_attempts.percentage', $direction),
            default => $query->orderByRaw('exam_attempts.graded_at IS NULL')
                ->orderByDesc('exam_attempts.total_score')
                ->orderByRaw('TIMESTAMPDIFF(SECOND, exam_attempts.started_at, exam_attempts.submitted_at) ASC')
                ->orderBy('exam_attempts.submitted_at'),
        };

        return $query->orderBy('users.name')->orderBy('assignment_students.id');
    }

    /** @param  array<int, int>  $ranks */
    public function presentRow(AssignmentStudent $row, array $ranks): array
    {
        $a = $row->getAttributes();
        $attemptId = isset($a['attempt_id']) ? (int) $a['attempt_id'] : null;
        $graded = ! empty($a['graded_at']);
        $submitted = ! empty($a['submit_reason']) || ! empty($a['submitted_at']);

        return [
            'id' => $row->id,
            'student_id' => (int) $row->student_id,
            'name' => $a['student_name'] ?? null,
            'username' => $a['student_username'] ?? null,
            'profile_photo_url' => ! empty($a['student_photo']) ? Storage::disk('public')->url($a['student_photo']) : null,
            'status' => $row->status->value,
            'status_label' => $row->status->label(),
            'attempt_id' => $attemptId,
            'rank' => $attemptId !== null && isset($ranks[$attemptId]) ? $ranks[$attemptId] + 1 : null,
            'graded' => $graded,
            'correct_count' => $graded ? (int) $a['correct_count'] : null,
            'wrong_count' => $graded ? (int) $a['wrong_count'] : null,
            'essay_count' => $graded ? (int) $a['essay_count'] : null,
            'unanswered_count' => $graded ? (int) $a['unanswered_count'] : null,
            'total_score' => $graded ? round((float) $a['total_score'], 2) : null,
            'max_score' => $graded ? round((float) $a['max_score'], 2) : null,
            'percentage' => $graded ? round((float) $a['percentage'], 2) : null,
            'passed' => $graded ? (bool) $a['passed'] : null,
            'duration_seconds' => $submitted && isset($a['duration_seconds']) ? (int) $a['duration_seconds'] : null,
            'submitted_at' => ! empty($a['submitted_at']) ? CarbonImmutable::parse($a['submitted_at'], 'UTC')->toIso8601String() : null,
            'submit_reason' => $a['submit_reason'] ?? null,
        ];
    }

    /** Ringkasan dan statistik nilai sebuah paket. */
    public function packageSummary(QuestionPackage $package, int $teacherId): array
    {
        $statusCounts = DB::table('assignment_students')
            ->join('assignments', 'assignments.id', '=', 'assignment_students.assignment_id')
            ->where('assignment_students.question_package_id', $package->id)
            ->where('assignments.teacher_id', $teacherId)
            ->selectRaw('assignment_students.status as status, COUNT(*) as total')
            ->groupBy('assignment_students.status')
            ->pluck('total', 'status');

        $attempts = ExamAttempt::query()
            ->where('question_package_id', $package->id)
            ->whereNotNull('graded_at')
            ->get(['percentage', 'passed']);

        $percentages = $attempts->map(fn ($attempt) => (float) $attempt->percentage);
        $graded = $attempts->count();
        $passed = $attempts->where('passed', true)->count();

        $labels = ['0-20', '21-40', '41-60', '61-80', '81-100'];
        $distribution = array_map(fn (string $label) => ['label' => $label, 'total' => 0], $labels);

        foreach ($percentages as $value) {
            $distribution[min(4, max(0, (int) ceil($value / 20) - 1))]['total']++;
        }

        $students = DB::table('assignment_students')
            ->join('users', 'users.id', '=', 'assignment_students.student_id')
            ->where('assignment_students.question_package_id', $package->id)
            ->orderBy('users.name')
            ->limit(1000)
            ->get(['users.id', 'users.name', 'users.username']);

        $count = fn (string $key) => (int) ($statusCounts[$key] ?? 0);

        return [
            'package' => [
                'id' => $package->id,
                'title' => $package->title,
                'category' => $package->category?->name,
                'passing_score' => $package->passing_score,
                'duration_minutes' => $package->duration_minutes,
                'is_active' => (bool) $package->is_active,
                'questions_count' => $package->questions()->count(),
            ],
            'counts' => [
                'total' => array_sum(array_map('intval', $statusCounts->all())),
                'assigned' => $count('assigned'),
                'in_progress' => $count('in_progress'),
                'completed' => $count('completed'),
                'expired' => $count('expired'),
            ],
            'scores' => [
                'graded' => $graded,
                'average' => $graded ? round($percentages->avg(), 1) : null,
                'highest' => $graded ? round($percentages->max(), 1) : null,
                'lowest' => $graded ? round($percentages->min(), 1) : null,
                'passed' => $passed,
                'pass_rate' => $graded ? round($passed / $graded * 100, 1) : null,
            ],
            'distribution' => $distribution,
            'students' => $students,
        ];
    }

    /** Detail jawaban satu attempt untuk teacher (memuat kunci jawaban). */
    public function detail(ExamAttempt $attempt): array
    {
        if ($attempt->submitted_at === null) {
            throw new ExamException('in_progress', 'Ujian ini belum dikumpulkan sehingga belum dapat diperiksa.');
        }

        if ($attempt->graded_at === null) {
            $this->grader->grade($attempt);
            $attempt->refresh();
        }

        $attempt->loadMissing(['student:id,name,username,profile_photo', 'package']);

        $questions = Question::query()
            ->where('question_package_id', $attempt->question_package_id)
            ->whereIn('id', $attempt->question_order)
            ->with(['options' => fn ($q) => $q->ordered()])
            ->get()
            ->keyBy('id');

        $answers = StudentAnswer::query()->where('exam_attempt_id', $attempt->id)->get()->keyBy('question_id');

        $items = [];

        foreach ($attempt->question_order as $index => $questionId) {
            $question = $questions->get($questionId);

            if (! $question) {
                continue;
            }

            $answer = $answers->get($questionId);
            $isEssay = $question->type === QuestionType::Essay;

            $options = [];

            if (! $isEssay) {
                // Urutan pilihan sama dengan yang dilihat student.
                $order = $attempt->option_order[$question->id] ?? $question->options->pluck('id')->all();

                foreach ($order as $optionId) {
                    $option = $question->options->firstWhere('id', $optionId);

                    if ($option) {
                        $options[] = ['id' => $option->id, 'body' => $option->body, 'is_correct' => (bool) $option->is_correct];
                    }
                }
            }

            $items[] = [
                'id' => $question->id,
                'number' => $index + 1,
                'type' => $question->type->value,
                'body' => $question->body,
                'image_url' => $question->image_path ? Storage::disk('public')->url($question->image_path) : null,
                'weight' => (float) $question->weight,
                'explanation' => $question->explanation,
                'options' => $options,
                'selected_option_id' => $answer?->question_option_id,
                'answer_text' => $answer?->answer_text,
                'answered' => $isEssay ? filled($answer?->answer_text) : ($answer?->question_option_id !== null),
                'reference_answer' => $isEssay ? $question->reference_answer : null,
                'similarity_threshold' => $isEssay ? $question->similarity_threshold : null,
                'similarity' => $answer?->similarity,
                'is_correct' => $answer?->is_correct,
                'score' => $answer?->score !== null ? round((float) $answer->score, 2) : null,
                'review_status' => $answer?->review_status,
            ];
        }

        $ranks = $this->rankMap($attempt->question_package_id);

        return [
            'attempt' => [
                'id' => $attempt->id,
                'student' => [
                    'id' => $attempt->student?->id,
                    'name' => $attempt->student?->name,
                    'username' => $attempt->student?->username,
                    'profile_photo_url' => $attempt->student?->profile_photo_url,
                ],
                'package' => [
                    'id' => $attempt->package?->id,
                    'title' => $attempt->package?->title,
                    'passing_score' => $attempt->package?->passing_score,
                ],
                'started_at' => $attempt->started_at?->toIso8601String(),
                'submitted_at' => $attempt->submitted_at?->toIso8601String(),
                'submit_reason' => $attempt->submit_reason,
                'duration_seconds' => $attempt->started_at && $attempt->submitted_at
                    ? $attempt->started_at->diffInSeconds($attempt->submitted_at, true)
                    : null,
                'total_questions' => count($items),
                'correct_count' => $attempt->correct_count,
                'wrong_count' => $attempt->wrong_count,
                'essay_count' => $attempt->essay_count,
                'unanswered_count' => $attempt->unanswered_count,
                'total_score' => $attempt->total_score,
                'max_score' => $attempt->max_score,
                'percentage' => $attempt->percentage,
                'passed' => $attempt->passed,
                'rank' => isset($ranks[$attempt->id]) ? $ranks[$attempt->id] + 1 : null,
                'ranked_total' => count($ranks),
            ],
            'questions' => $items,
        ];
    }
}
