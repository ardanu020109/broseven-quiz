<?php

namespace App\Http\Requests\Superadmin;

use Illuminate\Foundation\Http\FormRequest;

class WorkProcedureRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isSuperadmin() ?? false;
    }

    public function rules(): array
    {
        $required = $this->isMethod('POST') ? ['required'] : ['sometimes', 'required'];

        return [
            'title' => [...$required, 'string', 'max:120'],
            'description' => [...$required, 'string', 'max:500'],
            'icon' => ['sometimes', 'nullable', 'string', 'regex:/^[a-z0-9-]{1,50}$/'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'icon.regex' => 'Nama ikon hanya boleh huruf kecil, angka, dan tanda -.',
        ];
    }
}
