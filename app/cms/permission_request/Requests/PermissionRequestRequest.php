<?php

namespace App\cms\permission_request\Requests;

use Illuminate\Foundation\Http\FormRequest;

class PermissionRequestRequest extends FormRequest
{
    public function authorize(): bool { return $this->user()?->can('permission.request') || $this->user()?->can('permission.manage'); }
    public function rules(): array
    {
        return [
            'employee_id' => ['required','exists:employees,id'],
            'date' => ['required','date'],
            'from_time' => ['required','date_format:H:i'],
            'to_time' => ['required','date_format:H:i','after:from_time'],
            'reason' => ['required','max:1000'],
        ];
    }
}