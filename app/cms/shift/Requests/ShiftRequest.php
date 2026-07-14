<?php

namespace App\cms\shift\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ShiftRequest extends FormRequest
{
    public function authorize(): bool { return $this->user()?->can('shifts.manage'); }
    public function rules(): array
    {
        return [
            'name' => ['required','max:100'],
            'start_time' => ['required','date_format:H:i'],
            'end_time' => ['required','date_format:H:i'],
            'grace_minutes' => ['required','integer','min:0','max:120'],
            'working_days' => ['required','array'],
        ];
    }
}