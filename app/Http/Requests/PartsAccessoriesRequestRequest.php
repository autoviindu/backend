<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class PartsAccessoriesRequestRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth('api')->check();
    }

    public function rules(): array
    {
        return [
            // Request Type
            'request_for' => 'required|in:parts,accessories,both',
            'item_type' => 'required|in:genuine_oem,aftermarket,reconditioned',
            'item_name' => 'required|string|max:255',
            'part_code' => 'nullable|string|max:100',
            'quantity' => 'required|integer|min:1',
            'installation_required' => 'required|in:true,false,1,0',
            
            // Vehicle Details
            'vehicle_brand' => 'required|string|max:255',
            'vehicle_model' => 'required|string|max:255',
            'vehicle_variant' => 'nullable|string|max:255',
            'manufacture_year' => 'required|integer|min:1900|max:' . (date('Y') + 1),
            'fuel_type' => 'required|in:petrol,diesel,ev,hybrid',
            'vehicle_photo' => 'nullable|image|max:5120',
            
            // Contact & Delivery
            'full_name' => 'required|string|max:255',
            'phone' => 'required|string|max:20',
            'address' => 'required|string',
            'email' => 'nullable|email|max:255',
            'delivery_method' => 'required|in:home_delivery,pickup',
            'preferred_contact' => 'nullable|in:phone,email,whatsapp',
            
            // Terms
            'vehicle_details_confirmed' => 'required|in:true,1',
            'terms_agreed' => 'required|in:true,1'
        ];
    }
}
