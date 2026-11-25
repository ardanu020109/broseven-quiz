<?php

namespace App\Http\Requests\Superadmin;

use Illuminate\Foundation\Http\FormRequest;

class FaqRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isSuperadmin() ?? false;
    }

    public function rules(): array
    {
        $required = $this->isMethod('POST') ? ['required'] : ['sometimes', 'required'];

        return [
            'question' => [...$required, 'string', 'max:255'],
            'answer' => [...$required, 'string', 'max:2000'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}
