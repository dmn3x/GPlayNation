<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ProfileUpdateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        if ($this->input('_profile_section') === 'password') {
            return [
                'password' => ['required', 'string', 'confirmed', 'min:8', 'max:255'],
                'current_password' => ['required', 'string', 'max:255', 'current_password'],
            ];
        }

        return [
            'name' => ['required', 'string', 'max:100'],
            'avatar' => ['nullable', 'image', 'max:2048'],
            'password' => ['nullable', 'string', 'required_with:password_confirmation', 'confirmed', 'min:8', 'max:255'],
            'current_password' => ['exclude_without:password', 'required', 'string', 'max:255', 'current_password'],
        ];
    }

    protected function getRedirectUrl(): string
    {
        $fragment = $this->input('_profile_section') === 'password'
            ? '#change-password'
            : '#settings';

        return route('profile.show').$fragment;
    }
}
