<?php

namespace App\Http\Requests\Teacher;

use Illuminate\Foundation\Http\FormRequest;

class ReviewAnswerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isTeacher() ?? false;
    }

    public function rules(): array
    {
        return [
            'is_correct' => ['required', 'boolean'],
        ];
    }

    public function attributes(): array
    {
        return ['is_correct' => 'penilaian'];
    }
}
