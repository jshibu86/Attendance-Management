<?php

namespace App\cms\department\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DepartmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('departments.manage');
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120', Rule::unique('departments', 'name')->ignore(optional($this->route('department'))->id)],
            'status' => ['required', Rule::in(['active', 'inactive'])],
            'shift_id' => ['nullable', 'exists:shifts,id'],
        ];
    }
}
