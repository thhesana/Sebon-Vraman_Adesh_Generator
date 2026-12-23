<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** Add a login user (Users table). Only super admins reach this (route middleware can:superadmin). */
class StoreUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isSuperadmin();
    }

    /** @return array<string, array<int, string>> */
    public function rules(): array
    {
        return [
            'username' => ['required', 'string', 'max:50', 'regex:/^\S+$/', 'unique:Users,username'],
            'password' => ['required', 'string', 'min:6', 'max:100', 'confirmed'],
            'active' => ['required', 'in:Y,N'],
            'IsSuperadmin' => ['nullable', 'boolean'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'username' => trim((string) $this->input('username')),
            'IsSuperadmin' => $this->boolean('IsSuperadmin'),
        ]);
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'username.unique' => 'This username already exists.',
            'username.regex' => 'The username cannot contain spaces.',
            'password.confirmed' => 'Password and confirmation do not match.',
        ];
    }
}
