<?php

namespace App\Http\Controllers\Api\Student;

use App\Http\Controllers\Controller;
use App\Http\Resources\ArrayResource;
use App\Services\StudentResultService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * Hasil ujian milik student yang login. Hasil student lain => 404.
 */
class ResultController extends Controller
{
    private const PER_PAGE = [10, 25, 50];

    public function __construct(private readonly StudentResultService $results)
    {
    }

    public function index(Request $request): AnonymousResourceCollection
    {
        $student = $request->user();

        $this->results->prepare($student);

        $search = $request->query('search');
        $result = $request->query('result');

        $filters = [
            'search' => is_string($search) ? trim($search) : '',
            'result' => is_string($result) && in_array($result, ['passed', 'failed', 'pending'], true) ? $result : null,
            'sort' => $request->query('sort') === 'percentage' ? 'percentage' : 'submitted_at',
            'dir' => $request->query('dir') === 'asc' ? 'asc' : 'desc',
        ];

        $perPage = (int) $request->query('per_page', 10);
        $perPage = in_array($perPage, self::PER_PAGE, true) ? $perPage : 10;

        $paginator = $this->results->listQuery($student, $filters)->paginate($perPage);

        return ArrayResource::collection($paginator->through(fn ($attempt) => $this->results->present($attempt)))
            ->additional(['summary' => $this->results->summary($student)]);
    }

    public function show(Request $request, int $attempt): JsonResponse
    {
        $student = $request->user();

        $this->results->prepare($student);

        return response()->json(['data' => $this->results->detail($student, $attempt)]);
    }
}
