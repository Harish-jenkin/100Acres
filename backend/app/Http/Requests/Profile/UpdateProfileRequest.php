<?php

namespace App\Http\Requests\Profile;

use Illuminate\Foundation\Http\FormRequest;

class UpdateProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $userId = $this->user()->id;

        return [
            'name' => ['sometimes', 'string', 'max:120'],
            'mobile' => ['sometimes', 'string', 'regex:/^[6-9][0-9]{9}$/', "unique:users,mobile,{$userId}"],
            'avatar' => ['nullable', 'string', 'max:255'],
            'about' => ['nullable', 'string', 'max:2000'],
            'organization_name' => ['nullable', 'string', 'max:150'],
            'organization_type' => ['nullable', 'in:agent,builder'],
            'rera_id' => ['nullable', 'string', 'max:50'],
            'city_id' => ['nullable', 'integer', 'exists:cities,id'],
            'contact_display_name' => ['nullable', 'string', 'max:120'],
            'show_contact_publicly' => ['sometimes', 'boolean'],
        ];
    }
}
