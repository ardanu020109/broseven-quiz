<?php

namespace App\Http\Requests\Superadmin;

use Illuminate\Validation\Rule;

class UpdateStudentRequest extends UpdateAccountRequest
{
    public function rules(): array
    {
        return array_merge(parent::rules(), [
            'teacher_id' => [
                'nullable',
                'integer',
                Rule::exists('users', 'id')->where(
                    fn ($query) => $query->where('role', 'teacher')->where('is_active', true)->whereNull('deleted_at')
                ),
            ],
        ]);
    }
}
