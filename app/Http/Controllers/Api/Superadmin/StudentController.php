<?php

namespace App\Http\Controllers\Api\Superadmin;

use App\Enums\UserRole;
use App\Http\Requests\Superadmin\AssignTeacherRequest;
use App\Http\Requests\Superadmin\ImportAccountsRequest;
use App\Http\Requests\Superadmin\StoreStudentRequest;
use App\Http\Requests\Superadmin\UpdateStudentRequest;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class StudentController extends ManagedAccountController
{
    protected function role(): UserRole
    {
        return UserRole::Student;
    }

    protected function decorateQuery(Builder $query): void
    {
        $query->with('teacher:id,name,username');
    }

    protected function applyFilters(Builder $query, Request $request): void
    {
        $teacher = $request->query('teacher_id');

        if ($teacher === 'none') {
            $query->whereNull('teacher_id');
        } elseif (is_string($teacher) && ctype_digit($teacher)) {
            $query->where('teacher_id', (int) $teacher);
        }
    }

    protected function importTeacherId(ImportAccountsRequest $request): ?int
    {
        return $request->filled('teacher_id') ? $request->integer('teacher_id') : null;
    }

    public function store(StoreStudentRequest $request): JsonResponse
    {
        return $this->storeAccount($request->validated());
    }

    public function update(UpdateStudentRequest $request, int $id): JsonResponse
    {
        return $this->updateAccount($id, $request->validated());
    }

    /** Tetapkan atau lepas kepemilikan teacher untuk beberapa student. */
    public function assignTeacher(AssignTeacherRequest $request): JsonResponse
    {
        $teacherId = $request->filled('teacher_id') ? $request->integer('teacher_id') : null;

        $this->accounts->assignTeacher($request->validated('ids'), $teacherId);

        return response()->json([
            'message' => $teacherId
                ? 'Teacher berhasil ditetapkan untuk student terpilih.'
                : 'Kepemilikan teacher berhasil dilepas dari student terpilih.',
        ]);
    }
}
