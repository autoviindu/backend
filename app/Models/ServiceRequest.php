<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ServiceRequest extends Model
{
    protected $fillable = [
        'user_id', 'vehicle_id', 'service_type', 'status', 'preferred_contact',
        'pickup_required', 'delivery_method', 'notes'
    ];

    protected $casts = [
        'pickup_required' => 'boolean'
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function maintenanceRequest(): HasOne
    {
        return $this->hasOne(MaintenanceRequest::class);
    }

    public function partsAccessoriesRequest(): HasOne
    {
        return $this->hasOne(PartsAccessoriesRequest::class);
    }

    public function insuranceRequest(): HasOne
    {
        return $this->hasOne(InsuranceRequest::class);
    }

    public function otherServiceRequest(): HasOne
    {
        return $this->hasOne(OtherServiceRequest::class);
    }

    public function vehicleFinanceRequest(): HasOne
    {
        return $this->hasOne(VehicleFinanceRequest::class);
    }

    public function userProfiles(): HasMany
    {
        return $this->hasMany(UserProfile::class, 'user_id', 'user_id');
    }
}
