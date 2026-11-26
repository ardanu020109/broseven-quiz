<?php

namespace App\Http\Controllers\Api\Teacher;

use App\Http\Controllers\Controller;
use App\Http\Requests\Teacher\QuestionCategoryRequest;
use App\Models\QuestionCategory;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class QuestionCategoryController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $categories = QuestionCategory::query()
            ->where('teacher_id', $request->user()->id)
            ->withCount('packages')
            ->orderBy('name')
            ->get()
            ->map(fn (QuestionCategory $c) => [
                'id' => $c->id,
                'name' => $c->name,
                'packages_count' => $c->packages_count,
            ]);

        return response()->json(['data' => $categories]);
    }

    public function store(QuestionCategoryRequest $request): JsonResponse
    {
        $category = QuestionCategory::create([
            'teacher_id' => $request->user()->id,
            'name' => trim($request->validated('name')),
        ]);

        return response()->json([
            'message' => 'Kategori berhasil ditambahkan.',
            'data' => ['id' => $category->id, 'name' => $category->name, 'packages_count' => 0],
        ], 201);
    }

    public function destroy(Request $request, int $category): JsonResponse
    {
        QuestionCategory::query()
            ->where('teacher_id', $request->user()->id)
            ->findOrFail($category)
            ->delete();

        return response()->json(['message' => 'Kategori dihapus. Paket yang memakainya menjadi tanpa kategori.']);
    }
}
