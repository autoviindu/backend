<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CarPremiumFeatureValue extends Model
{
    protected $fillable = [
        'car_id',
        'premium_feature_id',
        'value',
    ];

    /**
     * The car this premium feature value belongs to.
     */
    public function car()
    {
        return $this->belongsTo(NewCars::class, 'car_id');
    }

    /**
     * The premium feature definition this value corresponds to.
     */
    public function premiumFeature()
    {
        return $this->belongsTo(PremiumFeature::class, 'premium_feature_id');
    }
}
