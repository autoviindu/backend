<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CarVarient extends Model
{
    protected $table = 'car_variants'; // Use correct table name
    protected $fillable = [
        'car_id',
        'variant_name',
        'powertrain_id',
        'fuel_type',
        'powertrain_name',
        'price',
        'is_available_in_nepal',
        'sku',
        'sort_order',
        'is_active',
        'variant_description'
    ];

    protected $casts = [
        'is_available_in_nepal' => 'boolean',
        'is_active' => 'boolean',
        'price' => 'decimal:2',
        'sort_order' => 'integer'
    ];

    public function car()
    {
        return $this->belongsTo(NewCars::class, 'car_id');
    }

    public function powertrain()
    {
        return $this->belongsTo(Powertrain::class, 'powertrain_id');
    }

    public function images()
    {
        return $this->hasMany(Images::class, 'variant_id');
    }
    public function CarChassisSpec()
    {
        return $this->hasOne(CarChassisSpec::class, 'variant_id');
    }

    public function CarComfortConvenience()
    {
        return $this->hasOne(CarComfortConvenience::class, 'variant_id');
    }

    public function CarDimension()
    {
        return $this->hasOne(CarDimension::class, 'variant_id');
    }

    public function CarExteriorInterior()
    {
        return $this->hasOne(CarExteriorInterior::class, 'variant_id');
    }

    public function CarSafetyFeature()
    {
        return $this->hasOne(CarSafetyFeature::class, 'variant_id');
    }

    public function CarTechnologyInfotainment()
    {
        return $this->hasOne(CarTechnologyInfotainment::class, 'variant_id');
    }

    public function ElectricBatteryRange()
    {
        return $this->hasOne(ElectricBatteryRange::class, 'variant_id');
    }

    public function ElectricMotorPerformance()
    {
        return $this->hasOne(ElectricMotorPerformance::class, 'variant_id');
    }


    public function HybridBatteryRange()
    {
        return $this->hasOne(HybridBatteryRange::class, 'variant_id');
    }

    public function HybridEngineMotorPerformance()
    {
        return $this->hasOne(HybridEngineMotorPerformance::class, 'variant_id');
    }



    public function IceEngineAndPerformance()
    {
        return $this->hasOne(IceEngineAndPerformance::class, 'variant_id');
    }

    public function IceFuelAndEmission()
    {
        return $this->hasOne(IceFuelAndEmission::class, 'variant_id');
    }

    public function IceTransmissionAndDrivetrain()
    {
        return $this->hasOne(IceTransmissionAndDrivetrain::class, 'variant_id');
    }

    public function AdasFeature()
    {
        return $this->hasOne(AdasFeature::class, 'variant_id');
    }

    public function CarPremiumFeatureValue()
    {
        return $this->hasMany(CarPremiumFeatureValue::class, 'variant_id');
    }

    public function CarColors()
    {
        return $this->hasMany(CarVarientColors::class, 'variant_id');
    }

    public function primaryImage()
    {
        return $this->images()->where('is_primary', 1);
    }

    // Scopes for better querying
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeAvailableInNepal($query)
    {
        return $query->where('is_available_in_nepal', true);
    }

    public function scopeOrderedBySortOrder($query)
    {
        return $query->orderBy('sort_order', 'asc')->orderBy('variant_name', 'asc');
    }

    public function scopeByFuelType($query, $fuelType)
    {
        return $query->where('fuel_type', $fuelType);
    }

    public function scopeByPowertrain($query, $powertrain)
    {
        return $query->where('powertrain_name', $powertrain);
    }

}
