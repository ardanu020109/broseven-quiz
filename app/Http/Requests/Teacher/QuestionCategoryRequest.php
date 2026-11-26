<?php

namespace App\Http\Requests\Teacher;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class QuestionCategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isTeacher() ?? false;
    }

    public function rules(): array
    {
        return [
            'name' => [
                'required',
                'string',
                'min:2',
                'max:80',
                Rule::unique('question_categories', 'name')->where('teacher_id', $this->user()->id),
            ],
        ];
    }

    public function messages(): array
    {
        return ['name.unique' => 'Kategori dengan nama tersebut sudah ada.'];
    }
}
