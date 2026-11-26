<?php

namespace App\Http\Requests\Teacher;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class QuestionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isTeacher() ?? false;
    }

    public function rules(): array
    {
        $isChoice = $this->input('type') === 'multiple_choice';

        return [
            'type' => ['required', Rule::in(['multiple_choice', 'essay'])],
            'body' => ['required', 'string', 'min:3', 'max:5000'],
            'explanation' => ['nullable', 'string', 'max:3000'],
            'weight' => ['required', 'numeric', 'min:0.01', 'max:1000'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048', 'dimensions:max_width=4000,max_height=4000'],
            'remove_image' => ['sometimes', 'boolean'],

            'options' => $isChoice ? ['required', 'array', 'min:2', 'max:8'] : ['nullable', 'array'],
            'options.*.id' => ['nullable', 'integer'],
            'options.*.body' => $isChoice ? ['required', 'string', 'max:1000'] : ['nullable'],
            'options.*.is_correct' => ['sometimes', 'boolean'],

            'reference_answer' => $isChoice ? ['nullable', 'string', 'max:5000'] : ['required', 'string', 'min:2', 'max:5000'],
            'similarity_threshold' => ['nullable', 'integer', 'min:1', 'max:100'],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            if ($this->input('type') !== 'multiple_choice') {
                return;
            }

            $options = collect((array) $this->input('options', []));

            $correct = $options->filter(
                fn ($option) => filter_var($option['is_correct'] ?? false, FILTER_VALIDATE_BOOLEAN)
            )->count();

            if ($correct !== 1) {
                $validator->errors()->add('options', 'Pilih tepat satu jawaban yang benar.');
            }

            $bodies = $options
                ->map(fn ($option) => mb_strtolower(trim((string) ($option['body'] ?? ''))))
                ->filter();

            if ($bodies->count() !== $bodies->unique()->count()) {
                $validator->errors()->add('options', 'Pilihan jawaban tidak boleh sama.');
            }
        });
    }

    public function messages(): array
    {
        return [
            'image.mimes' => 'Gambar harus berformat JPG, PNG, atau WebP.',
            'image.max' => 'Ukuran gambar maksimal 2 MB.',
            'options.*.body.required' => 'Teks pilihan jawaban wajib diisi.',
            'options.min' => 'Minimal 2 pilihan jawaban.',
            'reference_answer.required' => 'Jawaban referensi essay wajib diisi.',
        ];
    }

    public function attributes(): array
    {
        return [
            'body' => 'pertanyaan',
            'weight' => 'bobot',
            'explanation' => 'pembahasan',
            'reference_answer' => 'jawaban referensi',
            'similarity_threshold' => 'kemiripan minimum',
        ];
    }
}
