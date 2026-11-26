<?php

namespace App\Http\Controllers\Api\Teacher;

use App\Enums\AssignmentStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Teacher\AddAssignmentStudentsRequest;
use App\Http\Requests\Teacher\StoreAssignmentRequest;
use App\Http\Requests\Teacher\UpdateAssignmentRequest;
use App\Http\Resources\AssignmentResource;
use App\Http\Resources\AssignmentStudentResource;
use App\Models\Assignment;
use App\Models\AssignmentStudent;
use App\Models\QuestionPackage;
use App\Models\User;
use App\Services\AssignmentService;
use App\Services\AssignmentStatusService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

/**
 * Semua query dikunci ke teacher yang login. Assignment milik teacher lain => 404.
 */
class AssignmentController extends Controller
{
    private const SORTABLE = ['created_at', 'start_at', 'deadline_at'];

    private const STUDENT_SORT = ['name', 'status', 'created_at'];

    private const PER_PAGE = [10, 25, 50, 100];

    public function __construct(
        private readonly AssignmentService $assignments,
        private readonly AssignmentStatusService $statuses,
    ) {
    }

    private function baseQuery(User $teacher): Builder
    {
        return Assignment::query()
            ->ownedBy($teacher)
            ->with('package:id,title,is_active')
            ->withCount([
                'students as students_total',
                'students as assigned_count' => fn ($q) => $q->where('status', AssignmentStatus::Assigned->value),
                'students as in_progress_count' => fn ($q) => $q->where('status', AssignmentStatus::InProgress->value),
                'students as completed_count' => fn ($q) => $q->where('status', AssignmentStatus::Completed->value),
                'students as expired_count' => fn ($q) => $q->where('status', AssignmentStatus::Expired->value),
            ]);
    }

    private function find(Request $request, int $id): Assignment
    {
        $assignment = $this->baseQuery($request->user())->findOrFail($id);
        Gate::authorize('manage', $assignment);

        return $assignment;
    }

    private function perPage(Request $request): int
    {
        $perPage = (int) $request->query('per_page', 10);

        return in_array($perPage, self::PER_PAGE, true) ? $perPage : 10;
    }

    // ------------------------------------------------------------------
    // Pilihan untuk form
    // ------------------------------------------------------------------

    /** Paket aktif milik teacher yang punya minimal 1 soal. */
    public function packageOptions(Request $request): JsonResponse
    {
        $packages = QuestionPackage::query()
            ->ownedBy($request->user())
            ->where('is_active', true)
            ->withCount('questions')
            ->having('questions_count', '>', 0)
            ->orderBy('title')
            ->get()
            ->map(fn (QuestionPackage $p) => [
                'id' => $p->id,
                'name' => $p->title,
                'duration_minutes' => $p->duration_minutes,
                'questions_count' => (int) $p->questions_count,
                'start_at' => $p->start_at?->toIso8601String(),
                'end_at' => $p->end_at?->toIso8601String(),
            ]);

        return response()->json(['data' => $packages]);
    }

    /** Student aktif milik teacher. "assigned" = sudah memiliki paket yang dipilih. */
    public function studentOptions(Request $request): JsonResponse
    {
        $teacher = $request->user();
        $packageId = (int) $request->query('question_package_id');

        $assigned = [];

        if ($packageId && QuestionPackage::query()->ownedBy($teacher)->whereKey($packageId)->exists()) {
            $assigned = AssignmentStudent::query()
                ->where('question_package_id', $packageId)
                ->pluck('student_id')
                ->flip()
                ->all();
        }

        $students = User::query()
            ->students()
            ->where('teacher_id', $teacher->id)
            ->where('is_active', true)
            ->orderBy('name')
            ->limit(1000)
            ->get(['id', 'name', 'username'])
            ->map(fn (User $student) => [
                'id' => $student->id,
                'name' => $student->name,
                'username' => $student->username,
                'assigned' => isset($assigned[$student->id]),
            ]);

        return response()->json(['data' => $students]);
    }

    // ------------------------------------------------------------------
    // Assignment
    // ------------------------------------------------------------------

    public function index(Request $request): AnonymousResourceCollection
    {
        $teacher = $request->user();
        $this->statuses->syncExpired($teacher->id);

        $query = $this->baseQuery($teacher);

        $search = $request->query('search');
        if (is_string($search) && trim($search) !== '') {
            $like = '%'.addcslashes(mb_substr(trim($search), 0, 100), '\\%_').'%';
            $query->whereHas('package', fn ($q) => $q->where('title', 'like', $like));
        }

        match ($request->query('phase')) {
            'upcoming' => $query->where('assignments.start_at', '>', now()),
            'running' => $query->where('assignments.start_at', '<=', now())->where('assignments.deadline_at', '>=', now()),
            'ended' => $query->where('assignments.deadline_at', '<', now()),
            default => null,
        };

        $sort = in_array($request->query('sort'), self::SORTABLE, true) ? $request->query('sort') : 'created_at';
        $direction = $request->query('dir') === 'asc' ? 'asc' : 'desc';

        return AssignmentResource::collection(
            $query->orderBy("assignments.{$sort}", $direction)
                ->orderBy('assignments.id', $direction)
                ->paginate($this->perPage($request))
        );
    }

    public function show(Request $request, int $id): JsonResponse
    {
        $this->statuses->syncExpired($request->user()->id);

        return response()->json([
            'data' => AssignmentResource::make($this->find($request, $id))->resolve(),
        ]);
    }

    public function store(StoreAssignmentRequest $request): JsonResponse
    {
        $teacher = $request->user();
        $package = QuestionPackage::query()->ownedBy($teacher)->findOrFail($request->integer('question_package_id'));

        $result = $this->assignments->create($teacher, $package, $request->validated());

        return response()->json([
            'message' => $this->summary($result['added'], $result['skipped']),
            'data' => AssignmentResource::make($this->baseQuery($teacher)->findOrFail($result['assignment']->id))->resolve(),
            'skipped' => $result['skipped'],
        ], 201);
    }

    public function update(UpdateAssignmentRequest $request, int $id): JsonResponse
    {
        $this->assignments->update($this->find($request, $id), $request->validated());

        return response()->json([
            'message' => 'Jadwal assignment berhasil diperbarui.',
            'data' => AssignmentResource::make($this->find($request, $id))->resolve(),
        ]);
    }

    public function destroy(Request $request, int $id): JsonResponse
    {
        $this->assignments->delete($this->find($request, $id));

        return response()->json(['message' => 'Assignment berhasil dihapus.']);
    }

    // ------------------------------------------------------------------
    // Student dalam assignment
    // ------------------------------------------------------------------

    public function students(Request $request, int $id): AnonymousResourceCollection
    {
        $assignment = $this->find($request, $id);
        $this->statuses->syncExpired($request->user()->id);

        $query = AssignmentStudent::query()
            ->where('assignment_students.assignment_id', $assignment->id)
            ->join('users', 'users.id', '=', 'assignment_students.student_id')
            ->select(
                'assignment_students.*',
                'users.name as student_name',
                'users.username as student_username',
                'users.profile_photo as student_photo',
                'users.is_active as student_active'
            );

        $search = $request->query('search');
        if (is_string($search) && trim($search) !== '') {
            $like = '%'.addcslashes(mb_substr(trim($search), 0, 100), '\\%_').'%';
            $query->where(fn ($q) => $q->where('users.name', 'like', $like)->orWhere('users.username', 'like', $like));
        }

        $status = $request->query('status');
        if (is_string($status) && AssignmentStatus::tryFrom($status)) {
            $query->where('assignment_students.status', $status);
        }

        $sort = in_array($request->query('sort'), self::STUDENT_SORT, true) ? $request->query('sort') : 'name';
        $column = match ($sort) {
            'name' => 'users.name',
            'status' => 'assignment_students.status',
            default => 'assignment_students.created_at',
        };
        $direction = $request->query('dir') === 'desc' ? 'desc' : 'asc';

        return AssignmentStudentResource::collection(
            $query->orderBy($column, $direction)
                ->orderBy('assignment_students.id')
                ->paginate($this->perPage($request))
        );
    }

    public function addStudents(AddAssignmentStudentsRequest $request, int $id): JsonResponse
    {
        $result = $this->assignments->addStudents($this->find($request, $id), $request->validated('student_ids'));

        return response()->json([
            'message' => $this->summary($result['added'], $result['skipped']),
            'skipped' => $result['skipped'],
        ]);
    }

    public function cancelStudent(Request $request, int $id, int $row): JsonResponse
    {
        $assignment = $this->find($request, $id);
        $item = $assignment->students()->findOrFail($row);

        $assignmentDeleted = $this->assignments->cancelStudent($assignment, $item);

        return response()->json([
            'message' => $assignmentDeleted
                ? 'Assignment dibatalkan. Assignment dihapus karena tidak ada student tersisa.'
                : 'Assignment untuk student tersebut berhasil dibatalkan.',
            'assignment_deleted' => $assignmentDeleted,
        ]);
    }

    private function summary(int $added, array $skipped): string
    {
        $message = "Assignment berhasil diberikan kepada {$added} student.";

        if ($skipped !== []) {
            $message .= ' '.count($skipped).' student dilewati karena sudah memiliki paket soal ini.';
        }

        return $message;
    }
}
