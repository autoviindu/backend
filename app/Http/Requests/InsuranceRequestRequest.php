<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class InsuranceRequestRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth('api')->check();
    }

    public function rules(): array
    {
        return [
            'vehicle_id' => 'nullable|exists:vehicles,id',
            'full_name' => 'required|string|max:255',
            'phone' => 'required|string|max:20',
            'email' => 'required|email|max:255',
            'address' => 'required|string',
            'insurance_type' => 'required|in:third_party,comprehensive,claim_assistance,renewal_reminder',
            'vehicle_type' => 'required|in:ev,ice,hybrid',
            'vehicle_brand' => 'required|string|max:255',
            'vehicle_model' => 'required|string|max:255',
            'model_year' => 'nullable|string|max:4',
            'registration_number' => 'nullable|string|max:50',
            'vehicle_condition' => 'required|in:new,used',
            'current_provider' => 'nullable|string|max:255',
            'policy_expiry' => 'nullable|date',
            'compare_quotes' => 'in:true,false,1,0',
            'preferred_start' => 'nullable|date',
            'preferred_contact' => 'required|in:phone,email,whatsapp',
            'documents.*' => 'nullable|file|max:5120',
            'notes' => 'nullable|string',
            'terms_agreed' => 'required|in:true,1'
        ];
    }
}
