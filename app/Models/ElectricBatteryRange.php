<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class ElectricBatteryRange extends Model
{
    use HasFactory;

    protected $fillable = [
        'variant_id',
        'battery_type',
        'battery_capacity_kwh',
        'certified_range_km',
        'real_world_range_km',
    ];

    public function CarVarient()
    {
        return $this->belongsTo(CarVarient::class, 'variant_id');
    }
}
