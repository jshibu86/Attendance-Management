<?php

namespace App\cms\attendance\Requests;

use Illuminate\Foundation\Http\FormRequest;

class AttendanceRequest extends FormRequest
{
    public function authorize(): bool { return $this->user()?->can('attendance.mark'); }
    public function rules(): array
    {
        return [
            'date' => ['required','date'],
            'attendance' => ['required','array'],
            'attendance.*.check_in' => ['nullable','date_format:H:i'],
            'attendance.*.check_out' => ['nullable','date_format:H:i'],
            'attendance.*.remarks' => ['nullable','max:500'],
        ];
    }
}