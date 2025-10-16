<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Accessory extends Model
{
    protected $fillable = [
        'category_id',
        'name',
    ];

    protected $casts = [
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * Category this accessory belongs to (many-to-one)
     */
    public function category()
    {
        return $this->belongsTo(AccessoryCategory::class, 'category_id');
    }

    /**
     * Cars that have this accessory (many-to-many through car_accessories pivot table)
     */
    public function cars()
    {
        return $this->belongsToMany(NewCars::class, 'car_accessories', 'accessory_id', 'car_id')
                    ->withPivot('image_url', 'description')
                    ->withTimestamps();
    }

    /**
     * Cars with custom images for this accessory
     */
    public function carsWithCustomImages()
    {
        return $this->cars()->wherePivotNotNull('image_url');
    }

    /**
     * Get the custom image URL for a specific car
     */
    public function getCustomImageForCar($carId)
    {
        $pivot = $this->cars()->where('new_cars.id', $carId)->first()?->pivot;
        return $pivot?->image_url ? asset('storage/' . $pivot->image_url) : null;
    }

    // Scopes
    public function scopeByCategory($query, $categoryId)
    {
        return $query->where('category_id', $categoryId);
    }

    public function scopeWithCarCount($query)
    {
        return $query->withCount('cars');
    }

    public function scopeOrdered($query)
    {
        return $query->orderBy('name');
    }
}