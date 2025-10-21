<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OwnershipBenefit extends Model
{
    protected $fillable = [
        'name',
        'description',
        'default_duration',
        'sort_order',
        'is_active'
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'sort_order' => 'integer'
    ];

    public function cars()
    {
        return $this->belongsToMany(NewCars::class, 'car_ownership_benefit', 'ownership_benefit_id', 'car_id')
            ->withPivot(['custom_duration', 'notes'])
            ->withTimestamps();
    }
}
