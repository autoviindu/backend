<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PartsAccessoriesRequest extends Model
{
    protected $fillable = [
        'service_request_id', 'request_for', 'item_type', 'item_name',
        'part_code', 'quantity', 'installation_required', 'delivery_method', 'vehicle_photo'
    ];

    protected $casts = [
        'installation_required' => 'boolean',
        'quantity' => 'integer'
    ];

    public function serviceRequest(): BelongsTo
    {
        return $this->belongsTo(ServiceRequest::class);
    }
}
