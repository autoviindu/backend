<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MaintenanceRequest extends Model
{
    protected $fillable = [
        'service_request_id', 'workshop_type', 'service_category',
        'address', 'need_pickup_drop', 'agreement_signed'
    ];

    protected $casts = [
        'need_pickup_drop' => 'boolean',
        'agreement_signed' => 'boolean'
    ];

    public function serviceRequest(): BelongsTo
    {
        return $this->belongsTo(ServiceRequest::class);
    }
}
