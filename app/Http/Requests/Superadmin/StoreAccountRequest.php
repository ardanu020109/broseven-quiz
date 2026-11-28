<?php

namespace App\Http\Requests\Superadmin;

use App\Http\Requests\Concerns\NormalizesAccountInput;
use App\Services\UsernameGenerator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

class StoreAccountRequest extends FormRequest
{
    use NormalizesAccountInput;

    public function authorize(): bool
    {
        return $this->user()?->isSuperadmin() ?? false;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:2', 'max:100'],
            'username' => ['nullable', 'string', 'regex:'.UsernameGenerator::PATTERN, 'unique:users,username'],
            'email' => ['nullable', 'email:rfc', 'max:120', 'unique:users,email'],
            'password' => ['nullable', 'string', 'max:100', Password::defaults()],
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
