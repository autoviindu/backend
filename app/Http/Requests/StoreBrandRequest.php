<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreBrandRequest extends FormRequest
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
     */
    public function rules(): array
    {
        $brandId = $this->route('brand') ? $this->route('brand')->id : null;
        
        return [
            'name' => 'required|string|max:100|unique:brands,name,' . $brandId,
            'description' => 'nullable|string|max:1000',
            'country_of_origin' => 'nullable|string|max:100',
            'logo' => 'nullable|file|mimes:jpeg,png,jpg,gif,svg,webp|max:2048',
            'logo_base64' => 'nullable|string',
            'logo_filename' => 'nullable|string|max:255',
            'is_active' => 'boolean'
        ];
    }

    /**
     * Get custom error messages for validator errors.
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Brand name is required.',
            'name.unique' => 'This brand name already exists.',
            'name.max' => 'Brand name cannot exceed 100 characters.',
            'description.max' => 'Description cannot exceed 1000 characters.',
            'country_of_origin.max' => 'Country of origin cannot exceed 100 characters.',
            'logo.image' => 'Logo must be an image file.',
            'logo.mimes' => 'Logo must be JPEG, PNG, JPG, GIF, SVG, or WebP.',
            'logo.max' => 'Logo file size cannot exceed 2MB.',
            'logo_filename.max' => 'Logo filename cannot exceed 255 characters.',
        ];
    }

    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'is_active' => $this->boolean('is_active', true), // Default to true
        ]);
    }
}