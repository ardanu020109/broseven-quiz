<?php

namespace App\Http\Controllers\Api\Superadmin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Superadmin\ReorderRequest;
use App\Http\Requests\Superadmin\WorkProcedureRequest;
use App\Http\Resources\WorkProcedureResource;
use App\Models\WorkProcedure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;

class WorkProcedureController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        return WorkProcedureResource::collection(WorkProcedure::query()->ordered()->get());
    }

    public function store(WorkProcedureRequest $request): JsonResponse
    {
        $data = $request->validated();

        $procedure = WorkProcedure::create([
            'title' => $data['title'],
            'description' => $data['description'],
            'icon' => $data['icon'] ?? null,
            'is_active' => $data['is_active'] ?? true,
            'sort_order' => ((int) WorkProcedure::query()->max('sort_order')) + 1,
        ]);

        return (new WorkProcedureResource($procedure))->response()->setStatusCode(201);
    }

    public function update(WorkProcedureRequest $request, WorkProcedure $workProcedure): WorkProcedureResource
    {
        $workProcedure->update($request->validated());

        return new WorkProcedureResource($workProcedure->refresh());
    }

    public function destroy(WorkProcedure $workProcedure): JsonResponse
    {
        $workProcedure->delete();

        return response()->json(['message' => 'Prosedur kerja berhasil dihapus.']);
    }

    public function reorder(ReorderRequest $request): JsonResponse
    {
        DB::transaction(function () use ($request) {
            foreach ($request->validated('ids') as $index => $id) {
                WorkProcedure::query()->whereKey($id)->update(['sort_order' => $index + 1]);
            }
        });

        return response()->json(['message' => 'Urutan prosedur kerja diperbarui.']);
    }
}
