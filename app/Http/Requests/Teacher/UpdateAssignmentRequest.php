<?php

namespace App\Http\Requests\Teacher;

use App\Models\Assignment;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;
use Throwable;

class UpdateAssignmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isTeacher() ?? false;
    }

    public function rules(): array
    {
        return [
            'start_at' => ['required', 'date'],
            'deadline_at' => ['required', 'date', 'after:start_at', 'after:now'],
            'duration_minutes' => ['required', 'integer', 'min:1', 'max:600'],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            if ($validator->errors()->has('deadline_at')) {
                return;
            }

            $package = Assignment::query()
                ->ownedBy($this->user())
                ->with('package')
                ->find($this->route('id'))
                ?->package;

            if ($package?->end_at) {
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
            'deadline_at.after' => 'Deadline harus berada di masa depan dan setelah waktu mulai.',
        ];
    }

    public function attributes(): array
    {
        return [
            'start_at' => 'waktu mulai',
            'deadline_at' => 'deadline',
            'duration_minutes' => 'durasi',
        ];
    }
}
