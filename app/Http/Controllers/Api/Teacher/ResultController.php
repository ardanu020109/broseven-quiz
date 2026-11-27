<?php

namespace App\Http\Controllers\Api\Teacher;

use App\Enums\AssignmentStatus;
use App\Exports\ResultsExport;
use App\Http\Controllers\Controller;
use App\Http\Requests\Teacher\ReviewAnswerRequest;
use App\Http\Resources\ArrayResource;
use App\Models\ExamAttempt;
use App\Models\QuestionPackage;
use App\Models\User;
use App\Services\ExamGradingService;
use App\Services\ExamResultService;
use App\Services\ExamService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Pemeriksaan dan ranking. Semua data dikunci ke teacher yang login:
 * paket atau hasil milik teacher lain => 404.
 */
class ResultController extends Controller
{
    private const SORTS = ['rank', 'name', 'percentage', 'status'];

    private const PER_PAGE = [10, 25, 50, 100];

    private const PACKAGE_PER_PAGE = [6, 12, 24];

    public function __construct(
        private readonly ExamResultService $results,
        private readonly ExamGradingService $grader,
        private readonly ExamService $exams,
    ) {
    }

    private function ownPackage(Request $request, int $id): QuestionPackage
    {
        $package = QuestionPackage::query()->ownedBy($request->user())->findOrFail($id);
        Gate::authorize('manage', $package);

        return $package;
    }

    private function ownAttempt(Request $request, int $id): ExamAttempt
    {
        $attempt = ExamAttempt::query()->where('teacher_id', $request->user()->id)->findOrFail($id);
        Gate::authorize('manage', $attempt);

        return $attempt;
    }

    /** Kumpulkan ujian yang waktunya habis dan periksa attempt yang belum dinilai. */
    private function prepare(User $teacher, ?int $packageId = null): void
    {
        $this->exams->finalizeExpired(null, $teacher->id);
        $this->grader->gradePending($packageId, $teacher->id, 200);
    }

    /** @return array{search: string, status: ?string, student_id: ?int, sort: string, dir: string} */
    private function filters(Request $request): array
    {
        $search = $request->query('search');
        $status = $request->query('status');
        $student = $request->query('student_id');
        $sort = $request->query('sort');

        return [
            'search' => is_string($search) ? trim($search) : '',
            'status' => is_string($status) && AssignmentStatus::tryFrom($status) ? $status : null,
            'student_id' => is_string($student) && ctype_digit($student) ? (int) $student : null,
            'sort' => is_string($sort) && in_array($sort, self::SORTS, true) ? $sort : 'rank',
            'dir' => $request->query('dir') === 'desc' ? 'desc' : 'asc',
        ];
    }

    // ------------------------------------------------------------------
    // Daftar paket
    // ------------------------------------------------------------------

    public function packages(Request $request): AnonymousResourceCollection
    {
        $teacher = $request->user();
        $this->prepare($teacher);

        $query = QuestionPackage::query()
            ->ownedBy($teacher)
            ->with('category:id,name')
            ->withCount([
                'questions',
                'assignmentStudents as students_total',
                'assignmentStudents as completed_total' => fn ($q) => $q->where('status', AssignmentStatus::Completed->value),
            ])
            ->withAvg(['attempts as average_percentage' => fn ($q) => $q->whereNotNull('graded_at')], 'percentage')
            ->withMax(['attempts as highest_percentage' => fn ($q) => $q->whereNotNull('graded_at')], 'percentage');

        $search = $request->query('search');
        if (is_string($search) && trim($search) !== '') {
            $query->where('title', 'like', '%'.addcslashes(mb_substr(trim($search), 0, 100), '\\%_').'%');
        }

        $perPage = (int) $request->query('per_page', 6);
        $perPage = in_array($perPage, self::PACKAGE_PER_PAGE, true) ? $perPage : 6;

        $paginator = $query->orderByDesc('created_at')->orderByDesc('id')->paginate($perPage);

        return ArrayResource::collection($paginator->through(fn (QuestionPackage $p) => [
            'id' => $p->id,
            'title' => $p->title,
            'category' => $p->category?->name,
            'is_active' => (bool) $p->is_active,
            'passing_score' => $p->passing_score,
            'questions_count' => (int) $p->questions_count,
            'students_total' => (int) $p->students_total,
            'completed_total' => (int) $p->completed_total,
            'average_percentage' => $p->average_percentage !== null ? round((float) $p->average_percentage, 1) : null,
            'highest_percentage' => $p->highest_percentage !== null ? round((float) $p->highest_percentage, 1) : null,
        ]));
    }

    // ------------------------------------------------------------------
    // Hasil satu paket
    // ------------------------------------------------------------------

    public function package(Request $request, int $package): JsonResponse
    {
        $teacher = $request->user();
        $model = $this->ownPackage($request, $package);

        $this->prepare($teacher, $model->id);

        return response()->json(['data' => $this->results->packageSummary($model, $teacher->id)]);
    }

    public function rows(Request $request, int $package): AnonymousResourceCollection
    {
        $teacher = $request->user();
        $model = $this->ownPackage($request, $package);

        $this->prepare($teacher, $model->id);

        $perPage = (int) $request->query('per_page', 10);
        $perPage = in_array($perPage, self::PER_PAGE, true) ? $perPage : 10;

        $ranks = $this->results->rankMap($model->id);

        $paginator = $this->results
            ->rowsQuery($model, $teacher->id, $this->filters($request))
            ->paginate($perPage);

        return ArrayResource::collection(
            $paginator->through(fn ($row) => $this->results->presentRow($row, $ranks))
        );
    }

    public function export(Request $request, int $package): BinaryFileResponse
    {
        $teacher = $request->user();
        $model = $this->ownPackage($request, $package);

        $this->prepare($teacher, $model->id);

        $ranks = $this->results->rankMap($model->id);

        $rows = $this->results
            ->rowsQuery($model, $teacher->id, $this->filters($request))
            ->limit(5000)
            ->get()
            ->map(fn ($row) => $this->results->presentRow($row, $ranks))
            ->all();

        $name = Str::slug($model->title) ?: 'paket';

        return Excel::download(new ResultsExport($rows), "hasil-{$name}-".now()->format('Ymd-His').'.xlsx');
    }

    // ------------------------------------------------------------------
    // Detail jawaban dan pemeriksaan manual
    // ------------------------------------------------------------------

    public function attempt(Request $request, int $attempt): JsonResponse
    {
        return response()->json(['data' => $this->results->detail($this->ownAttempt($request, $attempt))]);
    }

    public function review(ReviewAnswerRequest $request, int $attempt, int $question): JsonResponse
    {
        $model = $this->ownAttempt($request, $attempt);
        $correct = $request->boolean('is_correct');

        $this->grader->review($model, $question, $correct);

        return response()->json([
            'message' => $correct ? 'Jawaban ditandai benar.' : 'Jawaban ditandai salah.',
            'data' => $this->results->detail($model->refresh()),
        ]);
    }

    public function resetReview(Request $request, int $attempt, int $question): JsonResponse
    {
        $model = $this->ownAttempt($request, $attempt);

        $this->grader->review($model, $question, null);

        return response()->json([
            'message' => 'Penilaian dikembalikan ke otomatis.',
            'data' => $this->results->detail($model->refresh()),
        ]);
    }
}
