<?php

namespace App\Http\Requests\Teacher;

use App\Http\Requests\Superadmin\ImportAccountsRequest;

class ImportStudentsRequest extends ImportAccountsRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isTeacher() ?? false;
    }

    public function rules(): array
    {
        return [
            'file' => ['required', 'file', 'mimes:xlsx,xls,csv', 'max:2048'],
        ];
    }
}
