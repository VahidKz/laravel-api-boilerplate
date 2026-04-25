<?php

namespace App\Http\Requests\Auth;

use App\Http\Requests\ApiFormRequest;
use Illuminate\Validation\Rules\Password;

class RegisterRequest extends ApiFormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'string', 'email', 'max:180', 'unique:users,email'],
            'password' => [
                'required',
                'string',
                'confirmed',
                Password::min(12)->letters()->mixedCase()->numbers()->symbols(),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'A full name is required to create a user account.',
            'email.required' => 'An email address is required to create a user account.',
            'email.email' => 'The email address must be a valid email format.',
            'email.unique' => 'A user with this email address already exists.',
            'password.required' => 'A password is required to create a user account.',
            'password.confirmed' => 'The password confirmation does not match.',
        ];
    }
}

