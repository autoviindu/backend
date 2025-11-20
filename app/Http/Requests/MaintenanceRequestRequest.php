<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class MaintenanceRequestRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth('api')->check();
    }

    public function rules(): array
    {
        return [
            // Vehicle Details
            'brand' => 'required|string|max:255',
            'model' => 'required|string|max:255',
            'year' => 'required|integer|min:1900|max:' . (date('Y') + 1),
            'fuel_type' => 'required|in:petrol,diesel,ev,hybrid',
            'is_major_accident' => 'boolean',
            'accident_doc' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120',
            
            // Workshop Details
            'workshop_type' => 'required|in:authorized,independent',
            'service_category' => 'required|in:general_servicing,ev_hybrid_check,mechanical_repairs,electrical_battery,ac_cooling',
            
            // Personal Details
            'full_name' => 'required|string|max:255',
            'address' => 'required|string',
            'phone' => 'required|string|max:20',
            'alternative_number' => 'nullable|string|max:20',
            'email' => 'required|email|max:255',
            'preferred_contact' => 'required|in:phone,email,whatsapp',
            
            // Agreement
            'need_pickup_drop' => 'boolean',
            'agreement_signed' => 'required|boolean|accepted',
            'notes' => 'nullable|string'
        ];
    }
}
