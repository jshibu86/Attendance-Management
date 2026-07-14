<?php

namespace App\cms\leave\Requests;

use Illuminate\Foundation\Http\FormRequest;

class LeaveRequestRequest extends FormRequest
{
    public function authorize(): bool { return $this->user()?->can('leave.request') || $this->user()?->can('leave.manage'); }
    public function rules(): array
    {
        return [
            'employee_id' => ['required','exists:employees,id'],
            'leave_type_id' => ['required','exists:leave_types,id'],
            'from_date' => ['required','date'],
            'to_date' => ['required','date','after_or_equal:from_date'],
            'reason' => ['required','max:1000'],
            'document' => ['nullable','file','max:4096'],
        ];
    }
}