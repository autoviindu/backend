<?php

namespace App\Http\Requests;
use Illuminate\Validation\Rules\Password;
use Illuminate\Foundation\Http\FormRequest;


class RegisterUserRequest extends FormRequest
{

    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    public function rules(): array
    {
       return [
            'name' => 'required|string|max:255',
            'email' => [
                'required',
                'string',
                'email',
                'max:255',
                'unique:users,email'
            ],
            'username' => [
                'required',
                'string',
                'alpha_dash',
                'max:255',
                'unique:users,username'
            ],
            'password' => ['required', Password::min(10)->mixedCase()->numbers()->symbols(), 'confirmed'],
            'password_confirmation' => ['required', 'same:password'],
        ];
    }

public function messages(): array
{
    return array_merge(
        $this->nameMessages(),
        $this->emailMessages(),
        $this->usernameMessages(),
    );
}

private function nameMessages(): array
{
    return [
        'name.required' => 'Full name is required.',
        'name.string' => 'Full name must be a string.',
        'name.max' => 'Full name cannot exceed 255 characters.',
    ];
}
private function emailMessages(): array
{
    return [
        'email.required' => 'Email is required.',
        'email.email' => 'Email must be valid.',
        'email.max' => 'Email cannot exceed 255 characters.',
        'email.unique' => 'This email is already registered.',
    ];
}

private function usernameMessages(): array
{
    return [
        'username.required' => 'Username is required.',
        'username.alpha_dash' => 'Username may only contain letters, numbers, dashes and underscores.',
        'username.max' => 'Username cannot exceed 255 characters.',
        'username.unique' => 'This username is already taken.',
    ];
}
    
}
