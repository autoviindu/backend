<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateCarRequest extends FormRequest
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
            'model' => 'sometimes|required|string|max:191',
            'brand_id' => 'sometimes|required|exists:brands,id',
            'manufacture_year' => 'sometimes|required|integer|min:1900|max:' . (date('Y') + 5),
            'manufacture_company' => 'sometimes|required|string|max:191',
            'warranty_period' => 'sometimes|nullable|string|max:100',
            'payment_mode' => 'sometimes|nullable|string|max:100',
            'descriptions' => 'sometimes|nullable|string',
            'is_upcoming' => 'sometimes|boolean',
            'launch_date' => 'sometimes|nullable|date',
            'is_featured' => 'sometimes|boolean',
            'status' => 'sometimes|required|in:published,editing,draft',
            'popularity_score' => 'sometimes|integer|min:0|max:100000',
            'body_type_id' => 'sometimes|required|exists:body_types,id',
            'car_type' => 'sometimes|required|in:ICE,Electric,Hybrid',
            'variants' => 'sometimes|json',
            'powertrains' => 'sometimes|nullable|json',
            'brochure' => 'sometimes|nullable|file|mimes:pdf,doc,docx|max:10240', // 10MB
            'cover_image' => 'sometimes|nullable|image|mimes:jpeg,png,jpg,gif,webp|max:5120', // 5MB
            'image_metadata' => 'sometimes|nullable|json',
            'existing_images' => 'sometimes|nullable|json',
            'car_contents' => 'sometimes|nullable|json',
            'car_images.*' => 'sometimes|nullable|image|mimes:jpeg,png,jpg,gif,webp|max:5120',
            'content_images.*.*' => 'sometimes|nullable|image|mimes:jpeg,png,jpg,gif,webp|max:5120',
            'variant_color_images.*.*' => 'sometimes|nullable|image|mimes:jpeg,png,jpg,gif,webp|max:5120',
        ];
    }

    /**
     * Get custom error messages for validator errors.
     */
    public function messages(): array
    {
        return [
            'model.required' => 'Car model is required.',
            'brand_id.required' => 'Brand selection is required.',
            'brand_id.exists' => 'Selected brand does not exist.',
            'manufacture_year.required' => 'Manufacture year is required.',
            'manufacture_year.integer' => 'Manufacture year must be a valid year.',
            'manufacture_year.min' => 'Manufacture year cannot be before 1900.',
            'manufacture_year.max' => 'Manufacture year cannot be more than 5 years in the future.',
            'body_type_id.required' => 'Body type selection is required.',
            'body_type_id.exists' => 'Selected body type does not exist.',
            'car_type.required' => 'Car type is required.',
            'car_type.in' => 'Car type must be ICE, Electric, or Hybrid.',
            'variants.json' => 'Variants data must be valid JSON.',
            'status.required' => 'Car status is required.',
            'status.in' => 'Status must be either published, editing, or draft.',
            'brochure.mimes' => 'Brochure must be a PDF, DOC, or DOCX file.',
            'brochure.max' => 'Brochure file size cannot exceed 10MB.',
            'cover_image.image' => 'Cover image must be an image file.',
            'cover_image.mimes' => 'Cover image must be JPEG, PNG, JPG, GIF, or WebP.',
            'cover_image.max' => 'Cover image size cannot exceed 5MB.',
            'car_images.*.image' => 'All car images must be image files.',
            'car_images.*.mimes' => 'Car images must be JPEG, PNG, JPG, GIF, or WebP.',
            'car_images.*.max' => 'Car image size cannot exceed 5MB.',
        ];
    }

    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation(): void
    {
        // Convert string booleans to actual booleans
        $this->merge([
            'is_upcoming' => $this->boolean('is_upcoming'),
            'is_featured' => $this->boolean('is_featured'),
        ]);
    }

    /**
     * Configure the validator instance.
     */
    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            // Validate variants JSON structure if present
            if ($this->has('variants')) {
                try {
                    $variants = json_decode($this->input('variants'), true);
                    if (!is_array($variants)) {
                        $validator->errors()->add('variants', 'Invalid variants data format.');
                        return;
                    }

                    foreach ($variants as $index => $variant) {
                        // Only validate if variant has data
                        if (!empty($variant)) {
                            if (isset($variant['variant_name']) && empty($variant['variant_name'])) {
                                $validator->errors()->add("variants.{$index}.variant_name", 'Variant name cannot be empty.');
                            }
                            
                            // Validate fuel_type and powertrain_name instead of powertrain_id
                            if (isset($variant['fuel_type']) && empty($variant['fuel_type'])) {
                                $validator->errors()->add("variants.{$index}.fuel_type", 'Fuel type is required for each variant.');
                            }
                            if (isset($variant['powertrain_name']) && empty($variant['powertrain_name'])) {
                                $validator->errors()->add("variants.{$index}.powertrain_name", 'Transmission type is required for each variant.');
                            }
                            
                            if (isset($variant['price']) && (!is_numeric($variant['price']) || $variant['price'] < 0)) {
                                $validator->errors()->add("variants.{$index}.price", 'Valid price is required for each variant.');
                            }
                            
                            // Validate color images if present
                            if (isset($variant['color_images']) && is_array($variant['color_images'])) {
                                foreach ($variant['color_images'] as $colorIndex => $colorImage) {
                                    // Validate color data if provided
                                    if (isset($colorImage['color_code']) && !preg_match('/^#([A-Fa-f0-9]{6}|[A-Fa-f0-9]{3})$/', $colorImage['color_code'])) {
                                        $validator->errors()->add("variants.{$index}.color_images.{$colorIndex}.color_code", 'Color code must be a valid hex color code.');
                                    }
                                }
                            }
                        }
                    }
                } catch (\Exception $e) {
                    $validator->errors()->add('variants', 'Invalid variants data format.');
                }
            }

            // Validate launch date based on is_upcoming value
            if ($this->has('is_upcoming')) {
                if ($this->boolean('is_upcoming')) {
                    // For upcoming cars, launch date is required and must be today or in the future
                    if (!$this->has('launch_date')) {
                        $validator->errors()->add('launch_date', 'Launch date is required for upcoming cars.');
                    } elseif ($this->has('launch_date') && $this->date('launch_date') && $this->date('launch_date')->lt(now()->startOfDay())) {
                        $validator->errors()->add('launch_date', 'Launch date for upcoming cars must be today or in the future.');
                    }
                } else {
                    // For non-upcoming cars, launch date must be in the past or today
                    if ($this->has('launch_date') && $this->date('launch_date') && $this->date('launch_date')->gt(now()->endOfDay())) {
                        $validator->errors()->add('launch_date', 'Launch date for non-upcoming cars must be today or in the past.');
                    }
                }
            }
        });
    }
}