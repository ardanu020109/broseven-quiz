<?php

namespace App\Http\Requests\Teacher;

use App\Http\Requests\Superadmin\UpdateAccountRequest;

class UpdateStudentRequest extends UpdateAccountRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isTeacher() ?? false;
    }
}
