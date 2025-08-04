<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Brand extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'description',
        'logo_path',
        'country_of_origin',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    /**
     * Get all cars for this brand
     */
    public function cars()
    {
        return $this->hasMany(NewCars::class, 'brand_id');
    }

    /**
     * Get all used cars for this brand
     */
    public function usedCars()
    {
        return $this->hasMany(UsedCars::class, 'brand_id');
    }

    /**
     * Get the full logo URL
     */
    public function getLogoUrlAttribute()
    {
        return $this->logo_path ? asset('storage/' . ltrim($this->logo_path, '/')) : null;
    }

    /**
     * Scope for active brands only
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope for ordering by name
     */
    public function scopeOrderByName($query)
    {
        return $query->orderBy('name');
    }
}