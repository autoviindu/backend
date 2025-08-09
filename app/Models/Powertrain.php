<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\NewCars;


class Powertrain extends Model
{

    protected $fillable = [
        'fuel_type',
        'display_name',
        'engine_category',
        'displacement',
        'transmission_type',
        'is_active',
        'description'
    ];
    protected $casts = [
        'is_active' => 'boolean'
    ];

    public function carVarients()
    {
        return $this->hasMany(CarVarient::class, 'powertrain_id');
    }

    // Updated method name with correct spelling
    public function carVariants()
    {
        return $this->hasMany(CarVarient::class, 'powertrain_id');
    }

    // Scope for active powertrains
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    // Scope for filtering by engine category
    public function scopeByEngineCategory($query, $category)
    {
        return $query->where('engine_category', $category);
    }
}
