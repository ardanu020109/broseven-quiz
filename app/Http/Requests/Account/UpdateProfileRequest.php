<?php

namespace App\Http\Requests\Account;

use App\Http\Requests\Concerns\NormalizesAccountInput;
use App\Services\UsernameGenerator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateProfileRequest extends FormRequest
{
    use NormalizesAccountInput;

    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        $id = $this->user()->id;

        return [
            'name' => ['required', 'string', 'min:2', 'max:100'],
            'username' => [
                'required',
                'string',
                'regex:'.UsernameGenerator::PATTERN,
                Rule::unique('users', 'username')->ignore($id),
            ],
            'email' => ['nullable', 'email:rfc', 'max:120', Rule::unique('users', 'email')->ignore($id)],
        ];
    }

    public function messages(): array
    {
        return [
            'username.regex' => 'Username hanya boleh huruf kecil, angka, titik, garis bawah, dan strip (3-50 karakter).',
            'username.unique' => 'Username sudah digunakan.',
            'email.unique' => 'Email sudah digunakan.',
        ];
    }
}
