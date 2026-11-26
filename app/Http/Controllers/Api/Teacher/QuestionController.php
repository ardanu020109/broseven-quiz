<?php

namespace App\Http\Controllers\Api\Teacher;

use App\Http\Controllers\Controller;
use App\Http\Requests\Teacher\QuestionRequest;
use App\Http\Requests\Teacher\ReorderQuestionsRequest;
use App\Http\Resources\QuestionResource;
use App\Models\QuestionPackage;
use App\Services\QuestionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class QuestionController extends Controller
{
    public function __construct(private readonly QuestionService $questions)
    {
    }

    /** Paket harus milik teacher yang login (selain itu 404). */
    private function package(Request $request, int $id): QuestionPackage
    {
        $package = QuestionPackage::query()->ownedBy($request->user())->findOrFail($id);
        Gate::authorize('manage', $package);

        return $package;
    }

    public function index(Request $request, int $package): AnonymousResourceCollection
    {
        $questions = $this->package($request, $package)
            ->questions()
            ->with(['options' => fn ($q) => $q->ordered()])
            ->ordered()
            ->get();

        return QuestionResource::collection($questions);
    }

    public function store(QuestionRequest $request, int $package): JsonResponse
    {
        $question = $this->questions->create(
            $this->package($request, $package),
            $request->validated(),
            $request->file('image')
        );

        return QuestionResource::make($question)->response()->setStatusCode(201);
    }

    public function update(QuestionRequest $request, int $package, int $question): QuestionResource
    {
        $model = $this->package($request, $package)->questions()->findOrFail($question);

        return QuestionResource::make($this->questions->update(
            $model,
            $request->validated(),
            $request->file('image'),
            $request->boolean('remove_image')
        ));
    }

    public function destroy(Request $request, int $package, int $question): JsonResponse
    {
        $this->questions->delete($this->package($request, $package)->questions()->findOrFail($question));

        return response()->json(['message' => 'Soal berhasil dihapus.']);
    }

    public function reorder(ReorderQuestionsRequest $request, int $package): JsonResponse
    {
        $this->questions->reorder($this->package($request, $package), $request->validated('ids'));

        return response()->json(['message' => 'Urutan soal diperbarui.']);
    }
}
