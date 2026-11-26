<?php

namespace App\Http\Requests\Teacher;

use App\Http\Requests\Superadmin\StoreAccountRequest;

class StoreStudentRequest extends StoreAccountRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isTeacher() ?? false;
    }
}
