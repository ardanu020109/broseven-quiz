<?php

namespace App\Http\Requests\Teacher;

use App\Http\Requests\Superadmin\SetStatusRequest as BaseRequest;

class SetStatusRequest extends BaseRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isTeacher() ?? false;
    }
}
