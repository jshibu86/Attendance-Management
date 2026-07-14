<?php

namespace App\cms\employee\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class EmployeeRequest extends FormRequest
{
    public function authorize(): bool { return $this->user()?->can('employees.create') || $this->user()?->can('employees.edit'); }

    public function rules(): array
    {
        $employee = $this->route('employee');
        $userId = optional($employee)->user_id;
        return [
            'name' => ['required','string','max:255'],
            'email' => ['required','email','max:255', Rule::unique('users', 'email')->ignore($userId)],
            'password' => [$employee ? 'nullable' : 'required', 'string', 'min:8'],
            'employee_code' => ['required','max:50', Rule::unique('employees','employee_code')->ignore(optional($employee)->id)],
            'department_id' => ['required','exists:departments,id'],
            'designation_id' => ['required','exists:designations,id'],
            'shift_id' => ['nullable','exists:shifts,id'],
            'phone' => ['nullable','max:30'],
            'joining_date' => ['required','date'],
            'status' => ['required', Rule::in(['active','inactive','terminated'])],
            'roles' => ['array'],
        ];
    }
}