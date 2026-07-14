<?php

namespace App\cms\designation\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DesignationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('designations.manage');
    }

    public function rules(): array
    {
        return [
            'department_id' => ['required', 'exists:departments,id'],
            'title' => [
                'required',
                'string',
                'max:120',
                Rule::unique('designations', 'title')
                    ->where(fn ($query) => $query->where('department_id', $this->input('department_id')))
                    ->ignore(optional($this->route('designation'))->id),
            ],
        ];
    }
}
