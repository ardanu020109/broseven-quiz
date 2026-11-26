<?php

namespace App\Http\Requests\Teacher;

use App\Models\QuestionPackage;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Throwable;

class StoreAssignmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isTeacher() ?? false;
    }

    public function rules(): array
    {
        $teacherId = $this->user()->id;

        return [
            // Paket harus milik teacher yang login, aktif, dan belum dihapus.
            'question_package_id' => [
                'required',
                'integer',
                Rule::exists('question_packages', 'id')->where(
                    fn ($q) => $q->where('teacher_id', $teacherId)->where('is_active', true)->whereNull('deleted_at')
                ),
            ],
            'student_ids' => ['required', 'array', 'min:1', 'max:300'],
            // Student harus milik teacher yang login dan aktif.
            'student_ids.*' => [
                'integer',
                'distinct',
                Rule::exists('users', 'id')->where(
                    fn ($q) => $q->where('role', 'student')->where('teacher_id', $teacherId)
                        ->where('is_active', true)->whereNull('deleted_at')
                ),
            ],
            'start_at' => ['nullable', 'date'],
            'deadline_at' => filled($this->input('start_at'))
                ? ['required', 'date', 'after:start_at', 'after:now']
                : ['required', 'date', 'after:now'],
            'duration_minutes' => ['required', 'integer', 'min:1', 'max:600'],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            if ($validator->errors()->has('question_package_id')) {
                return;
            }

            $package = QuestionPackage::query()->ownedBy($this->user())->find($this->input('question_package_id'));

            if (! $package) {
                return;
            }

            if (! $package->questions()->exists()) {
                $validator->errors()->add('question_package_id', 'Paket soal belum memiliki soal.');
            }

            if ($package->end_at && ! $validator->errors()->has('deadline_at')) {
                try {
                    if (CarbonImmutable::parse($this->input('deadline_at'))->gt($package->end_at)) {
                        $validator->errors()->add('deadline_at', 'Deadline melewati batas waktu paket soal ('.$package->end_at->timezone(config('broseven.display_timezone'))->format('d/m/Y H:i').' WITA).');
                    }
                } catch (Throwable $e) {
                    // format tanggal sudah dicek oleh aturan "date"
                }
            }
        });
    }

    public function messages(): array
    {
        return [
            'question_package_id.exists' => 'Paket soal tidak valid atau belum aktif.',
            'student_ids.required' => 'Pilih minimal 1 student.',
            'student_ids.min' => 'Pilih minimal 1 student.',
            'student_ids.*.exists' => 'Ada student yang tidak valid, nonaktif, atau bukan milik Anda.',
            'deadline_at.after' => 'Deadline harus berada di masa depan dan setelah waktu mulai.',
        ];
    }

    public function attributes(): array
    {
        return [
            'question_package_id' => 'paket soal',
            'student_ids' => 'student',
            'start_at' => 'waktu mulai',
            'deadline_at' => 'deadline',
            'duration_minutes' => 'durasi',
        ];
    }
}
