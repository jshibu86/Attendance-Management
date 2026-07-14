<?php

namespace App\cms\role_permission\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RoleRequest extends FormRequest
{
    public function authorize(): bool { return $this->user()?->can('roles.manage'); }
    public function rules(): array { return ['name' => ['required','max:100'], 'permissions' => ['array']]; }
}