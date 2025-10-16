<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateAccessoryRequest extends FormRequest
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
        $accessoryId = $this->route('accessory');

        return [
            'category_id' => 'sometimes|required|exists:accessory_categories,id',
            'name' => [
                'sometimes',
                'required',
                'string',
                'max:150',
                Rule::unique('accessories')->ignore($accessoryId)
            ],
        ];
    }

    /**
     * Get custom error messages for validator errors.
     */
    public function messages(): array
    {
        return [
            'category_id.required' => 'Category selection is required.',
            'category_id.exists' => 'Selected category does not exist.',
            'name.required' => 'Accessory name is required.',
            'name.unique' => 'An accessory with this name already exists.',
            'name.max' => 'Accessory name cannot exceed 150 characters.',
        ];
    }
}