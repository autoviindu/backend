<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;


class NewCars extends Model
{
    protected $fillable = [
        'brand',
        'model',
        'variant',
        'price',
        'powertrain_id',
        'body_type_id',
        'car_type',
        'manufacture_year',
        'manufacture_company',
        'description',
        'warranty_period',
        'payment_mode',
        'brochure',
        'is_upcoming',
        'launch_date',
        'popularity_score',
        'is_featured', // Assuming you want to add a featured flag
    ];
    

    public function powertrain()
    {
        return $this->belongsTo(Powertrain::class, 'car_id');
    }
    public function bodyType()
    {
        return $this->belongsTo(BodyType::class, 'car_id');
    }
    public function images()
    {
        return $this->hasMany(NewCarImages::class, 'car_id');
    }
    public function dimension()
    {
        return $this->hasOne(CarDimension::class, 'car_id');
    }

    public function chassisSpec()
    {
        return $this->hasOne(CarChassisSpec::class, 'car_id');
    }
    public function safetyFeature()
    {
        return $this->hasOne(CarSafetyFeature::class, 'car_id');
    }
    public function comfortConvenience()
    {
        return $this->hasOne(CarComfortConvenience::class, 'car_id');
    }
    public function exteriorInterior()
    {
        return $this->hasOne(CarExteriorInterior::class, 'car_id');
    }
    public function technologyInfotainment()
    {
        return $this->hasOne(CarTechnologyInfotainment::class, 'car_id');
    }
    public function variantColor()
    {
        return $this->hasOne(CarVariantColor::class, 'car_id');
    }

    public function premiumFeatureValues()
    {
        return $this->hasMany(CarPremiumFeatureValue::class, 'car_id');
    }
    public function iceEngineAndPerformance()
    {
        return $this->hasOne(IceEngineAndPerformance::class, 'car_id');
    }
    public function iceTransmissionAndDrivetrain()
    {
        return $this->hasOne(IceTransmissionAndDrivetrain::class, 'car_id');
    }
    public function iceFuelAndEmission()
    {
        return $this->hasOne(IceFuelAndEmission::class, 'car_id');
    }
    public function warrantyAndAssistance()
    {
        return $this->hasOne(WarrantyAndAssistance::class, 'car_id');
    }
    public function electricMotorPerformance()
    {
        return $this->hasOne(ElectricMotorPerformance::class, 'car_id');
    }
    public function electricBatteryRange()
    {
        return $this->hasOne(ElectricBatteryRange::class, 'car_id');
    }
    public function adasFeature()
    {
        return $this->hasOne(AdasFeature::class, 'car_id');
    }
    public function electricWarrantyService()
    {
        return $this->hasOne(ElectricWarrantyService::class, 'car_id');
    }
    public function hybridEngineMotorPerformance()
    {
        return $this->hasOne(HybridEngineMotorPerformance::class, 'car_id');
    }
    public function hybridBatteryRange()
    {
        return $this->hasOne(HybridBatteryRange::class, 'car_id');
    }
    public function hybridWarrantyService()
    {
        return $this->hasOne(HybridWarrantyService::class, 'car_id');
    }

}
