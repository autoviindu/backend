<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;


class LoginUserRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
        {
            return [
            'identity' => ['required', 'string', 'max:191'],
            'password' => ['required', 'string', 'min:8', 'max:64'],
        ];
        }

protected function prepareForValidation()
    {
        $this->merge([
            'identity' => strip_tags(trim($this->input('identity'))),
            'password' => trim($this->input('password')),
        ]);
    }

    public function messages()
    {
        return [
            'identity.required' => 'Please enter your username or email.',
            'password.required' => 'Please enter your password.',
        ];
    }



}
