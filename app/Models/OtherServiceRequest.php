<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OtherServiceRequest extends Model
{
    protected $fillable = [
        'service_request_id', 'service_category', 'custom_service_name',
        'vehicle_type', 'vehicle_brand', 'vehicle_model', 'manufacture_year',
        'fuel_type', 'registration_number', 'alternative_number', 'province',
        'need_appointment', 'pickup_required'
    ];

    protected $casts = [
        'need_appointment' => 'boolean',
        'pickup_required' => 'boolean'
    ];

    protected $hidden = ['created_at', 'updated_at'];

    public function serviceRequest(): BelongsTo
    {
        return $this->belongsTo(ServiceRequest::class);
    }
}
