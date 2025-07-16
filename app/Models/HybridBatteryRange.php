<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class HybridBatteryRange extends Model
{
    use HasFactory;

    protected $fillable = [
        'variant_id',
        'battery_type',
        'battery_capacity_kwh',
        'electric_only_range_km',
        'plug_in_charging_time',
        'charging_port',
        'regenerative_braking',
        'battery_warranty',
    ];

    public function CarVarient()
    {
        return $this->belongsTo(CarVarient::class, 'variant_id');
    }
}

