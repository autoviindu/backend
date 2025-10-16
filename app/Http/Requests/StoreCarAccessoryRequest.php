<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreCarAccessoryRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return auth()->check() && (auth()->user()->hasRole('admin') || auth()->user()->hasRole('superadmin'));
    }

    /**
     * Get the validation rules that apply to the request.
     */
    public function rules(): array
    {
        return [
            'accessory_id' => 'required|exists:accessories,id',
            'description' => 'nullable|string|max:1000',
            'image' => 'nullable|image|mimes:jpeg,png,jpg,gif,webp|max:5120', // 5MB
        ];
    }

    /**
     * Get custom error messages for validator errors.
     */
    public function messages(): array
    {
        return [
            'accessory_id.required' => 'Accessory selection is required.',
            'accessory_id.exists' => 'Selected accessory does not exist.',
            'description.max' => 'Description cannot exceed 1000 characters.',
            'image.image' => 'Image must be an image file.',
            'image.mimes' => 'Image must be JPEG, PNG, JPG, GIF, or WebP.',
            'image.max' => 'Image size cannot exceed 5MB.',
        ];
    }
}