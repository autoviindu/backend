<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PremiumFeature extends Model
{
    protected $fillable = [
        'category',
        'feature_name',
        'data_type',
    ];

    /**
     * Get all feature values associated with this premium feature.
     */
    public function featureValues()
    {
        return $this->hasMany(CarPremiumFeatureValue::class, 'premium_feature_id');
    }
}
