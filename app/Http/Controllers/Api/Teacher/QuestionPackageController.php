<?php

namespace App\Http\Controllers\Api\Teacher;

use App\Http\Controllers\Controller;
use App\Http\Requests\Teacher\QuestionPackageRequest;
use App\Http\Requests\Teacher\SetStatusRequest;
use App\Http\Resources\QuestionPackageResource;
use App\Models\QuestionPackage;
use App\Models\User;
use App\Services\QuestionPackageService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class QuestionPackageController extends Controller
{
    private const SORTABLE = ['created_at', 'updated_at', 'title', 'duration_minutes'];

    private const PER_PAGE = [6, 12, 24, 48];

    public function __construct(private readonly QuestionPackageService $packages)
    {
    }

    private function baseQuery(User $teacher): Builder
    {
        return QuestionPackage::query()
            ->ownedBy($teacher)
            ->with('category:id,name')
            ->withCount([
                'questions',
                'questions as multiple_choice_count' => fn ($q) => $q->where('type', 'multiple_choice'),
                'questions as essay_count' => fn ($q) => $q->where('type', 'essay'),
                'attempts',
            ])
            ->withSum('questions as total_weight', 'weight');
    }

    private function find(Request $request, int $id): QuestionPackage
    {
        $package = $this->baseQuery($request->user())->findOrFail($id);
        Gate::authorize('manage', $package);

        return $package;
    }

    public function index(Request $request): AnonymousResourceCollection
    {
        $query = $this->baseQuery($request->user());

        $search = $request->query('search');
        if (is_string($search) && trim($search) !== '') {
            $query->where('title', 'like', '%'.addcslashes(mb_substr(trim($search), 0, 100), '\\%_').'%');
        }

        $category = $request->query('category_id');
        if ($category === 'none') {
            $query->whereNull('category_id');
        } elseif (is_string($category) && ctype_digit($category)) {
            $query->where('category_id', (int) $category);
        }

        match ($request->query('status')) {
            'active' => $query->where('is_active', true),
            'inactive' => $query->where('is_active', false),
            default => null,
        };

        $sort = in_array($request->query('sort'), self::SORTABLE, true) ? $request->query('sort') : 'created_at';
        $direction = $request->query('dir') === 'asc' ? 'asc' : 'desc';

        $perPage = (int) $request->query('per_page', 6);
        $perPage = in_array($perPage, self::PER_PAGE, true) ? $perPage : 6;

        return QuestionPackageResource::collection(
            $query->orderBy($sort, $direction)->orderBy('id', $direction)->paginate($perPage)
        );
    }

    public function show(Request $request, int $package): JsonResponse
    {
        return response()->json([
            'data' => QuestionPackageResource::make($this->find($request, $package))->resolve(),
        ]);
    }

    public function store(QuestionPackageRequest $request): JsonResponse
    {
        $teacher = $request->user();
        $created = $this->packages->create($teacher, $request->validated());

        return response()->json([
            'message' => 'Paket soal berhasil dibuat. Tambahkan soal lalu aktifkan paket.',
            'data' => QuestionPackageResource::make($this->baseQuery($teacher)->findOrFail($created->id))->resolve(),
        ], 201);
    }

    public function update(QuestionPackageRequest $request, int $package): JsonResponse
    {
        $this->packages->update($this->find($request, $package), $request->validated());

        return response()->json([
            'message' => 'Paket soal berhasil diperbarui.',
            'data' => QuestionPackageResource::make($this->find($request, $package))->resolve(),
        ]);
    }

    public function status(SetStatusRequest $request, int $package): JsonResponse
    {
        $active = $request->boolean('is_active');

        $this->packages->setActive($this->find($request, $package), $active);

        return response()->json([
            'message' => $active ? 'Paket soal diaktifkan.' : 'Paket soal dinonaktifkan.',
            'data' => QuestionPackageResource::make($this->find($request, $package))->resolve(),
        ]);
    }

    public function destroy(Request $request, int $package): JsonResponse
    {
        $this->packages->delete($this->find($request, $package));

        return response()->json(['message' => 'Paket soal berhasil dihapus.']);
    }
}
