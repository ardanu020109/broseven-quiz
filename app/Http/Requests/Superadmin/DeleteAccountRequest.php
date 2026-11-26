<?php

namespace App\Http\Requests\Superadmin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DeleteAccountRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isSuperadmin() ?? false;
    }

    public function rules(): array
    {
        return [
            'confirm_username' => ['required', 'string', 'max:100'],
            'students_action' => ['nullable', Rule::in(['unassign', 'transfer'])],
            'transfer_to_teacher_id' => [
                'nullable',
                'required_if:students_action,transfer',
                'integer',
                Rule::notIn([(int) $this->route('id')]),
                Rule::exists('users', 'id')->where(
                    fn ($query) => $query->where('role', 'teacher')->where('is_active', true)->whereNull('deleted_at')
                ),
            ],
        ];
    }
}
