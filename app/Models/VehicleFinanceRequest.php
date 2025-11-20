<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VehicleFinanceRequest extends Model
{
    protected $fillable = [
        'service_request_id', 'finance_type', 'employment_type', 'monthly_income',
        'vehicle_brand', 'vehicle_model', 'model_year', 'on_road_price', 'down_payment',
        'loan_provider', 'desired_loan_amount', 'preferred_tenure', 'interest_type',
        'need_insurance_bundle', 'documents'
    ];

    protected $casts = [
        'on_road_price' => 'decimal:2',
        'down_payment' => 'decimal:2',
        'desired_loan_amount' => 'decimal:2',
        'need_insurance_bundle' => 'boolean',
        'documents' => 'array'
    ];

    public function serviceRequest(): BelongsTo
    {
        return $this->belongsTo(ServiceRequest::class);
    }
}
