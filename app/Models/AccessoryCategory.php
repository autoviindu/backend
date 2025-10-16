<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AccessoryCategory extends Model
{
    protected $fillable = [
        'name',
        'slug',
    ];

    protected $casts = [
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * Accessories belonging to this category (one-to-many)
     */
    public function accessories()
    {
        return $this->hasMany(Accessory::class, 'category_id');
    }

    /**
     * Get all accessories under this category with their associated cars
     */
    public function accessoriesWithCars()
    {
        return $this->accessories()->with('cars');
    }

    // Mutators
    public function setNameAttribute($value)
    {
        $this->attributes['name'] = $value;
        if (empty($this->attributes['slug'])) {
            $this->attributes['slug'] = \Str::slug($value);
        }
    }

    // Scopes
    public function scopeOrdered($query)
    {
        return $query->orderBy('name');
    }

    public function scopeWithAccessoryCount($query)
    {
        return $query->withCount('accessories');
    }
}