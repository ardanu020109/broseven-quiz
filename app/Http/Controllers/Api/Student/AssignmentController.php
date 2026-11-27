<?php

namespace App\Http\Controllers\Api\Student;

use App\Enums\AssignmentStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\ArrayResource;
use App\Models\Assignment;
use App\Services\AssignmentStatusService;
use App\Services\ExamService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * Daftar assignment milik student yang login. Baris milik student lain => 404.
 */
class AssignmentController extends Controller
{
    private const PER_PAGE = [6, 12, 24];

    public function __construct(
        private readonly ExamService $exams,
        private readonly AssignmentStatusService $statuses,
    ) {
    }

    public function index(Request $request): AnonymousResourceCollection
    {
        $student = $request->user();

        $this->exams->finalizeExpired($student->id);
        $this->statuses->syncExpiredForStudent($student->id);

        $query = $this->exams->listQuery($student);

        $search = $request->query('search');
        if (is_string($search) && trim($search) !== '') {
            $like = '%'.addcslashes(mb_substr(trim($search), 0, 100), '\\%_').'%';
            $query->whereHas('assignment.package', fn ($q) => $q->where('title', 'like', $like));
        }

        $status = $request->query('status');
        if (is_string($status) && AssignmentStatus::tryFrom($status)) {
            $query->where('assignment_students.status', $status);
        }

        $perPage = (int) $request->query('per_page', 6);
        $perPage = in_array($perPage, self::PER_PAGE, true) ? $perPage : 6;

        $paginator = $query
            ->orderByRaw("FIELD(assignment_students.status, 'in_progress', 'assigned', 'expired', 'completed')")
            ->orderBy(
                Assignment::query()->select('deadline_at')->whereColumn('assignments.id', 'assignment_students.assignment_id')
            )
            ->orderByDesc('assignment_students.id')
            ->paginate($perPage);

        return ArrayResource::collection($paginator->through(fn ($row) => $this->exams->describe($row)));
    }

    public function start(Request $request, int $id): JsonResponse
    {
        $attempt = $this->exams->start($request->user(), $id);

        return response()->json([
            'message' => 'Ujian dimulai. Selamat mengerjakan!',
            'data' => [
                'id' => $attempt->assignment_student_id,
                'expires_at' => $attempt->expires_at->toIso8601String(),
            ],
        ], $attempt->wasRecentlyCreated ? 201 : 200);
    }
}
