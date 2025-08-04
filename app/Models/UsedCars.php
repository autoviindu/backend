<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Casts\Attribute;

class UsedCars extends Model
{
    protected $fillable = [
        'brand_id',
        'brand',
        'model',
        'variant',
        'slug',
        'manufacture_year',
        'registration_year',
        'registration_province',
        'registration_number',
        'color',
        'body_type_id',
        'powertrain',
        'transmission',
        'fuel_type',
        'odometer_reading',
        'service_history',
        'accident_history',
        'number_of_owners',
        'insurance_validity',
        'road_tax_validity',
        'billbook_available',
        'noc_available',
        'test_drive_available',
        'asking_price',
        'negotiable',
        'payment_mode',
        'loan_available',
        'finance_partners',
        'booking_amount',
        'exchange_offer',
        'exchange_details',
        'ac_features',
        'infotainment_features',
        'steering_features',
        'safety_features',
        'comfort_convenience_features',
        'photos',
        'video_url',
        'documents',
        'brochure_url',
        'seller_type',
        'location_details',
        'contact_person',
        'contact_phone',
        'contact_email',
        'showroom_visit_available',
        'home_test_drive_available',
        'latitude',
        'longitude',
        'average_rating',
        'total_reviews',
        'verified_seller',
        'vehicle_history_report',
        'description',
        'status',
        'is_featured',
        'view_count',
        'inquiry_count',
        'featured_until',
        'published_at',
    ];

    protected $casts = [
        'service_history' => 'array',
        'accident_history' => 'array',
        'finance_partners' => 'array',
        'ac_features' => 'array',
        'infotainment_features' => 'array',
        'steering_features' => 'array',
        'safety_features' => 'array',
        'comfort_convenience_features' => 'array',
        'photos' => 'array',
        'documents' => 'array',
        'insurance_validity' => 'date',
        'road_tax_validity' => 'date',
        'billbook_available' => 'boolean',
        'noc_available' => 'boolean',
        'test_drive_available' => 'boolean',
        'negotiable' => 'boolean',
        'loan_available' => 'boolean',
        'exchange_offer' => 'boolean',
        'showroom_visit_available' => 'boolean',
        'home_test_drive_available' => 'boolean',
        'verified_seller' => 'boolean',
        'is_featured' => 'boolean',
        'featured_until' => 'datetime',
        'published_at' => 'datetime',
        'asking_price' => 'decimal:2',
        'booking_amount' => 'decimal:2',
        'average_rating' => 'decimal:2',
        'latitude' => 'decimal:8',
        'longitude' => 'decimal:8',
    ];

    protected $appends = [
        'primary_image_url',
        'formatted_price',
        'age_in_years',
        'is_published',
    ];

    // Relationships
    public function bodyType()
    {
        return $this->belongsTo(BodyType::class, 'body_type_id');
    }

    public function brandRelation()
    {
        return $this->belongsTo(Brand::class, 'brand_id');
    }

    public function images()
    {
        return $this->hasMany(Images::class, 'car_id', 'id')->where('type', 'used');
    }

    public function primaryImage()
    {
        return $this->hasOne(Images::class, 'car_id')->where('is_primary', 1)->where('type', 'used');
    }

    // Note: CarReview and CarInquiry models will be created later
    // public function reviews()
    // {
    //     return $this->hasMany(CarReview::class, 'car_id', 'id')->where('car_type', 'used');
    // }

    // public function inquiries()
    // {
    //     return $this->hasMany(CarInquiry::class, 'car_id', 'id')->where('car_type', 'used');
    // }

    // Accessors
    public function primaryImageUrl(): Attribute
    {
        return Attribute::make(
            get: function () {
                $primaryImage = $this->primaryImage;
                if ($primaryImage) {
                    return $primaryImage->url;
                }
                
                $photos = $this->photos;
                if ($photos && is_array($photos) && count($photos) > 0) {
                    return url('storage/' . $photos[0]);
                }
                
                return url('images/default-car.jpg');
            }
        );
    }

    public function formattedPrice(): Attribute
    {
        return Attribute::make(
            get: fn() => 'NPR ' . number_format($this->asking_price, 0)
        );
    }

    public function ageInYears(): Attribute
    {
        return Attribute::make(
            get: fn() => now()->year - $this->manufacture_year
        );
    }

    public function isPublished(): Attribute
    {
        return Attribute::make(
            get: fn() => $this->status === 'published' && $this->published_at !== null
        );
    }

    // Scopes
    public function scopePublished($query)
    {
        return $query->where('status', 'published')
                    ->whereNotNull('published_at');
    }

    public function scopeFeatured($query)
    {
        return $query->where('is_featured', true)
                    ->where(function ($q) {
                        $q->whereNull('featured_until')
                          ->orWhere('featured_until', '>', now());
                    });
    }

    public function scopeByBrand($query, $brandId)
    {
        return $query->where('brand_id', $brandId);
    }

    public function scopeByBodyType($query, $bodyTypeId)
    {
        return $query->where('body_type_id', $bodyTypeId);
    }

    public function scopeByPriceRange($query, $minPrice, $maxPrice)
    {
        return $query->whereBetween('asking_price', [$minPrice, $maxPrice]);
    }

    public function scopeByYearRange($query, $minYear, $maxYear)
    {
        return $query->whereBetween('manufacture_year', [$minYear, $maxYear]);
    }

    public function scopeByFuelType($query, $fuelType)
    {
        return $query->where('fuel_type', $fuelType);
    }

    public function scopeByTransmission($query, $transmission)
    {
        return $query->where('transmission', $transmission);
    }

    public function scopeVerifiedSellers($query)
    {
        return $query->where('verified_seller', true);
    }

    // Helper methods
    public function incrementViewCount()
    {
        $this->increment('view_count');
    }

    public function incrementInquiryCount()
    {
        $this->increment('inquiry_count');
    }

    // public function updateAverageRating()
    // {
    //     $avgRating = $this->reviews()->avg('rating');
    //     $totalReviews = $this->reviews()->count();
    //     
    //     $this->update([
    //         'average_rating' => $avgRating ?? 0,
    //         'total_reviews' => $totalReviews
    //     ]);
    // }
}