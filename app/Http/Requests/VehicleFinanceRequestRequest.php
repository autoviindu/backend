<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class VehicleFinanceRequestRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth('api')->check();
    }

    public function rules(): array
    {
        return [
            'finance_type' => 'required|in:vehicle_loan,refinance,lease',
            'full_name' => 'required|string|max:255',
            'phone' => 'required|string|max:20',
            'email' => 'required|email|max:255',
            'address' => 'required|string',
            'employment_type' => 'required|in:salaried,self_employed,business_owner,other',
            'monthly_income' => 'required|in:below_40k,40k_80k,80k_150k,above_150k',
            'vehicle_type' => 'required|in:ev,ice,hybrid',
            'vehicle_brand' => 'required|string|max:255',
            'vehicle_model' => 'required|string|max:255',
            'model_year' => 'nullable|string|max:4',
            'on_road_price' => 'required|numeric|min:0',
            'down_payment' => 'nullable|numeric|min:0',
            'loan_provider' => 'required|in:class_a,class_b,class_c,class_d',
            'desired_loan_amount' => 'required|numeric|min:0',
            'preferred_tenure' => 'required|string',
            'interest_type' => 'required|in:fixed,variable',
            'need_insurance_bundle' => 'required|in:true,false,1,0',
            'preferred_contact' => 'nullable|in:phone,email,whatsapp',
            'documents' => 'nullable|array',
            'documents.*' => 'nullable|file|max:5120',
            'notes' => 'nullable|string',
            'terms_agreed' => 'nullable|in:true,1'
        ];
    }
}
