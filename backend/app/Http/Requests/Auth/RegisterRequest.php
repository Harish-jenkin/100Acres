<?php

namespace App\Http\Requests\Auth;

use App\Enums\Role;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Enum;
use Illuminate\Validation\Rules\Password as PasswordRule;

class RegisterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:120', 'unique:users,email'],
            'mobile' => ['required', 'string', 'regex:/^[6-9][0-9]{9}$/', 'unique:users,mobile'],
            'password' => ['required', PasswordRule::min(8)],
            'role' => ['required', new Enum(Role::class), 'not_in:admin'],
            'organization_name' => ['required_if:role,agent', 'nullable', 'string', 'max:150'],
            'organization_type' => ['nullable', 'in:agent,builder'],
            'rera_id' => ['nullable', 'string', 'max:50'],
            'city_id' => ['nullable', 'integer', 'exists:cities,id'],
            'terms' => ['accepted'],
        ];
    }
}
