<?php

namespace App\Http\Requests\Teacher;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AddAssignmentStudentsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isTeacher() ?? false;
    }

    public function rules(): array
    {
        $teacherId = $this->user()->id;

        return [
            'student_ids' => ['required', 'array', 'min:1', 'max:300'],
            'student_ids.*' => [
                'integer',
                'distinct',
                Rule::exists('users', 'id')->where(
                    fn ($q) => $q->where('role', 'student')->where('teacher_id', $teacherId)
                        ->where('is_active', true)->whereNull('deleted_at')
                ),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'student_ids.required' => 'Pilih minimal 1 student.',
            'student_ids.min' => 'Pilih minimal 1 student.',
            'student_ids.*.exists' => 'Ada student yang tidak valid, nonaktif, atau bukan milik Anda.',
        ];
    }

    public function attributes(): array
    {
        return ['student_ids' => 'student'];
    }
}
