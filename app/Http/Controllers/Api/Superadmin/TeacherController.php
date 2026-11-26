<?php

namespace App\Http\Controllers\Api\Superadmin;

use App\Enums\UserRole;
use App\Http\Requests\Superadmin\StoreAccountRequest;
use App\Http\Requests\Superadmin\UpdateAccountRequest;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;

class TeacherController extends ManagedAccountController
{
    protected function role(): UserRole
    {
        return UserRole::Teacher;
    }

    protected function decorateQuery(Builder $query): void
    {
        $query->withCount('students');
    }

    public function store(StoreAccountRequest $request): JsonResponse
    {
        return $this->storeAccount($request->validated());
    }

    public function update(UpdateAccountRequest $request, int $id): JsonResponse
    {
        return $this->updateAccount($id, $request->validated());
    }

    /** Daftar teacher aktif ringkas (untuk pilihan di form student). */
    public function options(): JsonResponse
    {
        $teachers = User::query()
            ->teachers()
            ->where('is_active', true)
            ->orderBy('name')
            ->limit(300)
            ->get(['id', 'name', 'username']);

        return response()->json(['data' => $teachers]);
    }
}
