<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Brand extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'slug',
        'description',
        'short_description',
        'logo_path',
        'logo_alt_text',
        'banner_image_path',
        'favicon_path',
        'country_of_origin',
        'headquarters_location',
        'founded_year',
        'market_presence',
        'vehicle_categories',
        'market_segment',
        'price_range_min',
        'price_range_max',
        'official_website',
        'nepal_distributor_website',
        'social_media_links',
        'customer_care_phone',
        'customer_care_email',
        'nepal_authorized_distributor',
        'distributor_address',
        'service_centers',
        'has_showrooms',
        'showroom_count',
        'meta_title',
        'meta_description',
        'meta_keywords',
        'popularity_score',
        'is_featured',
        'is_active',
        'is_verified',
        'status',
        'total_new_cars',
        'total_used_cars',
        'total_views',
        'total_inquiries',
        'avg_new_car_price',
        'avg_used_car_price',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'is_featured' => 'boolean',
        'is_verified' => 'boolean',
        'has_showrooms' => 'boolean',
        'founded_year' => 'integer',
        'showroom_count' => 'integer',
        'popularity_score' => 'integer',
        'total_new_cars' => 'integer',
        'total_used_cars' => 'integer',
        'total_views' => 'integer',
        'total_inquiries' => 'integer',
        'price_range_min' => 'decimal:2',
        'price_range_max' => 'decimal:2',
        'avg_new_car_price' => 'decimal:2',
        'avg_used_car_price' => 'decimal:2',
        'market_presence' => 'json',
        'vehicle_categories' => 'json',
        'social_media_links' => 'json',
        'service_centers' => 'json',
        'meta_keywords' => 'json',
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