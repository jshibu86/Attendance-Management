<?php

namespace App\cms\leave\Requests;

use Illuminate\Foundation\Http\FormRequest;

class LeaveTypeRequest extends FormRequest
{
    public function authorize(): bool { return $this->user()?->can('leave.manage'); }
    public function rules(): array
    {
        return ['name' => ['required','max:100'], 'days_allowed_per_year' => ['required','integer','min:0'], 'is_paid' => ['nullable','boolean']];
    }
}