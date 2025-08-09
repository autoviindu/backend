<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\NewCars;

class BodyType extends Model
{
    protected $fillable = [
        'type',
        'slug',
        'description',
        'short_description',
        'icon',
        'image_path',
        'color_code',
        'sort_order',
        'meta_title',
        'meta_description',
        'meta_keywords',
        'popularity_score',
        'is_featured',
        'is_active',
        'status',
        'total_new_cars',
        'total_used_cars',
        'total_views',
        'total_searches',
        'avg_new_car_price',
        'avg_used_car_price',
        'typical_features',
        'target_audience',
        'typical_seating_capacity',
        'common_use_cases',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'is_featured' => 'boolean',
        'sort_order' => 'integer',
        'popularity_score' => 'integer',
        'total_new_cars' => 'integer',
        'total_used_cars' => 'integer',
        'total_views' => 'integer',
        'total_searches' => 'integer',
        'typical_seating_capacity' => 'integer',
        'avg_new_car_price' => 'decimal:2',
        'avg_used_car_price' => 'decimal:2',
        'meta_keywords' => 'json',
        'typical_features' => 'json',
        'target_audience' => 'json',
        'common_use_cases' => 'json',
    ];
    public function cars()
    {
        return $this->hasMany(NewCars::class, 'body_type_id');
    }

    public function usedCars()
    {
        return $this->hasMany(UsedCars::class, 'body_type_id');
    }

    // Scopes
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeOrdered($query)
    {
        return $query->orderBy('sort_order', 'asc')->orderBy('type', 'asc');
    }
}
