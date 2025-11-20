<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InsuranceRequest extends Model
{
    protected $fillable = [
        'service_request_id', 'insurance_type', 'vehicle_type', 'vehicle_brand', 'vehicle_model',
        'model_year', 'registration_number', 'vehicle_condition', 'current_provider',
        'policy_expiry', 'compare_quotes', 'preferred_start', 'documents'
    ];

    protected $casts = [
        'compare_quotes' => 'boolean',
        'policy_expiry' => 'date',
        'preferred_start' => 'date',
        'documents' => 'array'
    ];

    public function serviceRequest(): BelongsTo
    {
        return $this->belongsTo(ServiceRequest::class);
    }
}
