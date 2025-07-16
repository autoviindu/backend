<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CarPremiumFeatureValue extends Model
{
    protected $fillable = [
        'variant_id',
        'premium_feature_id',
        'value',
    ];

    /**
     * The car this premium feature value belongs to.
     */
    public function carVarient()
    {
        return $this->belongsTo(CarVarient::class, 'variant_id');
    }

    public function premiumFeature()
    {
        return $this->belongsTo(PremiumFeature::class, 'premium_feature_id');
    }
}
