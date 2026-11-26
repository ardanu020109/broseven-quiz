<?php

namespace App\Http\Requests\Concerns;

use Illuminate\Support\Str;

trait NormalizesAccountInput
{
    protected function prepareForValidation(): void
    {
        $name = $this->input('name');

        $this->merge([
            'name' => is_string($name) ? trim($name) : $name,
            'username' => filled($this->input('username')) ? Str::lower(trim((string) $this->input('username'))) : null,
            'email' => filled($this->input('email')) ? Str::lower(trim((string) $this->input('email'))) : null,
        ]);
    }
}
