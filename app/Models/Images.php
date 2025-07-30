<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Images extends Model
{
    use HasFactory;

    protected $fillable = [
        'car_id',
        'variant_id',
        'color_id',
        'type',
        'url',
        'is_primary',
        'alt_text',
        'caption',
        'meta',
    ];

    protected $casts = [
        'is_primary' => 'boolean',
        'meta'       => 'array',
    ];

    public function newCars()
    {
        return $this->belongsTo(NewCars::class);
    }

    public function variant()
    {
        return $this->belongsTo(CarVarient::class);
    }

    public function color()
    {
        return $this->belongsTo(CarVarientColors::class);
    }

    // ---- SCOPES ----
    /** Scope for primary images */
    public function scopePrimary($query)
    {
        return $query->where('is_primary', true);
    }

    /** Scope for type */
    public function scopeOfType($query, $type)
    {
        return $query->where('type', $type);
    }

    /** Scope for car, variant, color */
    public function scopeForCar($query, $carId)
    {
        return $query->where('car_id', $carId);
    }
    public function scopeForVariant($query, $variantId)
    {
        return $query->where('variant_id', $variantId);
    }
    public function scopeForColor($query, $colorId)
    {
        return $query->where('color_id', $colorId);
    }

    // ---- ACCESSORS & MUTATORS ----

    /** Get full image URL */
    public function getFullUrlAttribute()
    {
        return asset('storage/' . ltrim($this->url, '/'));
    }

    /** Get alt text or fallback */
    public function getAltTextOrDefaultAttribute()
    {
        return $this->alt_text ?: $this->caption ?: 'Car image';
    }

    // ---- EXAMPLE USAGE ----
    // Image::primary()->ofType('exterior')->forCar($id)->get();
}