<?php

namespace App\Http\Requests\Teacher;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class QuestionPackageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isTeacher() ?? false;
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'min:3', 'max:150'],
            'description' => ['nullable', 'string', 'max:2000'],
            // Kategori harus milik teacher yang login.
            'category_id' => [
                'nullable',
                'integer',
                Rule::exists('question_categories', 'id')->where('teacher_id', $this->user()->id),
            ],
            'duration_minutes' => ['required', 'integer', 'min:1', 'max:600'],
            'passing_score' => ['required', 'integer', 'min:0', 'max:100'],
            'start_at' => ['nullable', 'date'],
            'end_at' => filled($this->input('start_at'))
                ? ['nullable', 'date', 'after:start_at']
                : ['nullable', 'date'],
            'shuffle_questions' => ['sometimes', 'boolean'],
            'shuffle_options' => ['sometimes', 'boolean'],
            'show_answer_review' => ['sometimes', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'end_at.after' => 'Waktu berakhir harus setelah waktu mulai.',
            'category_id.exists' => 'Kategori tidak valid.',
        ];
    }

    public function attributes(): array
    {
        return [
            'duration_minutes' => 'durasi',
            'passing_score' => 'nilai minimum kelulusan',
            'start_at' => 'waktu mulai',
            'end_at' => 'waktu berakhir',
            'category_id' => 'kategori',
        ];
    }
}
