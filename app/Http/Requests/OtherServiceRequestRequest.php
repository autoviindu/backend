<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class OtherServiceRequestRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth('api')->check();
    }

    public function rules(): array
    {
        return [
            'service_category' => 'required|in:cosmetic,workshop_special,roadside,telematics,other',
            'custom_service_name' => 'required_if:service_category,other|nullable|string|max:255',
            'vehicle_type' => 'nullable|in:private,commercial,government,rental',
            'vehicle_brand' => 'nullable|string|max:255',
            'vehicle_model' => 'nullable|string|max:255',
            'manufacture_year' => 'nullable|string|max:4',
            'fuel_type' => 'nullable|in:petrol,diesel,ev,hybrid',
            'registration_number' => 'nullable|string|max:50',
            'full_name' => 'required|string|max:255',
            'phone' => 'required|string|max:20',
            'alternative_number' => 'nullable|string|max:20',
            'email' => 'required|email|max:255',
            'address' => 'required|string',
            'province' => 'nullable|string|max:255',
            'pickup_required' => 'boolean',
            'need_appointment' => 'boolean',
            'preferred_contact' => 'required|in:phone,email,whatsapp',
            'notes' => 'nullable|string'
        ];
    }
}
