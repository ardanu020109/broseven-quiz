<?php

namespace App\Http\Controllers\Api\Superadmin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Superadmin\FaqRequest;
use App\Http\Requests\Superadmin\ReorderRequest;
use App\Http\Resources\FaqResource;
use App\Models\Faq;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;

class FaqController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        return FaqResource::collection(Faq::query()->ordered()->get());
    }

    public function store(FaqRequest $request): JsonResponse
    {
        $data = $request->validated();

        $faq = Faq::create([
            'question' => $data['question'],
            'answer' => $data['answer'],
            'is_active' => $data['is_active'] ?? true,
            'sort_order' => ((int) Faq::query()->max('sort_order')) + 1,
        ]);

        return (new FaqResource($faq))->response()->setStatusCode(201);
    }

    public function update(FaqRequest $request, Faq $faq): FaqResource
    {
        $faq->update($request->validated());

        return new FaqResource($faq->refresh());
    }

    public function destroy(Faq $faq): JsonResponse
    {
        $faq->delete();

        return response()->json(['message' => 'FAQ berhasil dihapus.']);
    }

    public function reorder(ReorderRequest $request): JsonResponse
    {
        DB::transaction(function () use ($request) {
            foreach ($request->validated('ids') as $index => $id) {
                Faq::query()->whereKey($id)->update(['sort_order' => $index + 1]);
            }
        });

        return response()->json(['message' => 'Urutan FAQ diperbarui.']);
    }
}
