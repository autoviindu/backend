<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Casts\Attribute;

class UsedCarSeller extends Model
{
    use HasFactory;

    protected $table = 'used_car_sellers';

    protected $fillable = [
        'used_car_id',
        'seller_type',
        'business_name',
        'license_number',
        'business_address',
        'city',
        'state_province',
        'postal_code',
        'country',
        
        // Contact Information
        'primary_contact_person',
        'primary_phone',
        'secondary_phone',
        'email',
        'website',
        'whatsapp_number',
        
        // Business Details
        'years_in_business',
        'total_inventory',
        'specializations',
        'certifications',
        
        // Location & Services
        'latitude',
        'longitude',
        'operating_hours',
        'showroom_visit_available',
        'home_test_drive_available',
        'delivery_available',
        'delivery_charges',
        'delivery_radius_km',
        
        // Ratings & Reviews
        'average_rating',
        'total_reviews',
        'cars_sold_last_year',
        'verified_seller',
        'verified_at',
        'verification_badge_url',
    ];

    protected $casts = [
        'years_in_business' => 'integer',
        'total_inventory' => 'integer',
        'certifications' => 'json',
        'latitude' => 'decimal:8',
        'longitude' => 'decimal:8',
        'operating_hours' => 'json',
        'showroom_visit_available' => 'boolean',
        'home_test_drive_available' => 'boolean',
        'delivery_available' => 'boolean',
        'delivery_charges' => 'decimal:2',
        'delivery_radius_km' => 'integer',
        'average_rating' => 'decimal:2',
        'total_reviews' => 'integer',
        'cars_sold_last_year' => 'integer',
        'verified_seller' => 'boolean',
        'verified_at' => 'datetime',
    ];

    protected $appends = [
        'full_address',
        'display_name',
        'rating_stars',
        'is_verified',
        'experience_level',
    ];

    // === RELATIONSHIPS ===

    public function usedCar(): BelongsTo
    {
        return $this->belongsTo(UsedCars::class, 'used_car_id');
    }

    public function allListings(): HasMany
    {
        return $this->hasMany(UsedCars::class, 'seller_id', 'id');
    }

    // === ACCESSORS ===

    public function fullAddress(): Attribute
    {
        return Attribute::make(
            get: function() {
                $parts = array_filter([
                    $this->business_address,
                    $this->city,
                    $this->state_province,
                    $this->postal_code,
                    $this->country
                ]);
                
                return implode(', ', $parts);
            }
        );
    }

    public function displayName(): Attribute
    {
        return Attribute::make(
            get: fn() => $this->business_name ?: $this->primary_contact_person
        );
    }

    public function ratingStars(): Attribute
    {
        return Attribute::make(
            get: function() {
                $rating = $this->average_rating ?? 0;
                $fullStars = floor($rating);
                $halfStar = ($rating - $fullStars) >= 0.5 ? 1 : 0;
                $emptyStars = 5 - $fullStars - $halfStar;
                
                return [
                    'full' => $fullStars,
                    'half' => $halfStar,
                    'empty' => $emptyStars,
                    'rating' => $rating
                ];
            }
        );
    }

    public function isVerified(): Attribute
    {
        return Attribute::make(
            get: fn() => $this->verified_seller && $this->verified_at
        );
    }

    public function experienceLevel(): Attribute
    {
        return Attribute::make(
            get: function() {
                $years = $this->years_in_business ?? 0;
                
                if ($years >= 10) return 'Expert';
                if ($years >= 5) return 'Experienced';
                if ($years >= 2) return 'Established';
                if ($years >= 1) return 'New';
                return 'Starting';
            }
        );
    }

    // === SCOPES ===

    public function scopeVerified($query)
    {
        return $query->where('verified_seller', true)
                    ->whereNotNull('verified_at');
    }

    public function scopeByType($query, $type)
    {
        return $query->where('seller_type', $type);
    }

    public function scopeByLocation($query, $city = null, $province = null)
    {
        if ($city) {
            $query->where('city', 'like', "%{$city}%");
        }
        
        if ($province) {
            $query->where('state_province', 'like', "%{$province}%");
        }
        
        return $query;
    }

    public function scopeHighRated($query, $minRating = 4.0)
    {
        return $query->where('average_rating', '>=', $minRating);
    }

    public function scopeWithDelivery($query)
    {
        return $query->where('delivery_available', true);
    }

    public function scopeWithHomeTestDrive($query)
    {
        return $query->where('home_test_drive_available', true);
    }

    public function scopeNearby($query, $lat, $lng, $radiusKm = 50)
    {
        return $query->whereRaw(
            "ST_Distance_Sphere(
                POINT(longitude, latitude),
                POINT(?, ?)
            ) <= ? * 1000", // Convert km to meters
            [$lng, $lat, $radiusKm]
        );
    }

    // === HELPER METHODS ===

    public function getOperatingHoursForDay($day)
    {
        $hours = $this->operating_hours ?? [];
        $dayLower = strtolower($day);
        
        return $hours[$dayLower] ?? null;
    }

    public function isOpenNow()
    {
        $hours = $this->operating_hours ?? [];
        $currentDay = strtolower(now()->format('l')); // monday, tuesday, etc.
        $currentTime = now()->format('H:i');
        
        $todayHours = $hours[$currentDay] ?? null;
        
        if (!$todayHours || $todayHours === 'closed') {
            return false;
        }
        
        if (is_array($todayHours) && isset($todayHours['open'], $todayHours['close'])) {
            return $currentTime >= $todayHours['open'] && $currentTime <= $todayHours['close'];
        }
        
        return false;
    }

    public function canDeliver($distance)
    {
        return $this->delivery_available && 
               $this->delivery_radius_km && 
               $distance <= $this->delivery_radius_km;
    }

    public function getDeliveryCharges($distance)
    {
        if (!$this->canDeliver($distance)) {
            return null;
        }
        
        // Basic calculation - could be more sophisticated
        $baseCharge = $this->delivery_charges ?? 0;
        $perKmCharge = 50; // NPR per km
        
        return $baseCharge + ($distance * $perKmCharge);
    }

    public function hasSpecialization($specialization)
    {
        $specializations = $this->specializations ? 
                          explode(',', $this->specializations) : [];
        
        return in_array(trim($specialization), array_map('trim', $specializations));
    }

    public function hasCertification($certification)
    {
        $certifications = $this->certifications ?? [];
        
        if (is_array($certifications)) {
            return in_array($certification, $certifications);
        }
        
        return false;
    }

    public function updateRating($newRating)
    {
        $currentTotal = $this->average_rating * $this->total_reviews;
        $newTotal = $currentTotal + $newRating;
        $newCount = $this->total_reviews + 1;
        $newAverage = $newTotal / $newCount;
        
        $this->update([
            'average_rating' => round($newAverage, 2),
            'total_reviews' => $newCount
        ]);
    }

    public function getContactMethods()
    {
        $methods = [];
        
        if ($this->primary_phone) {
            $methods['phone'] = $this->primary_phone;
        }
        
        if ($this->whatsapp_number) {
            $methods['whatsapp'] = $this->whatsapp_number;
        }
        
        if ($this->email) {
            $methods['email'] = $this->email;
        }
        
        if ($this->website) {
            $methods['website'] = $this->website;
        }
        
        return $methods;
    }

    public function getBusinessProfile()
    {
        return [
            'display_name' => $this->display_name,
            'type' => $this->seller_type,
            'experience' => $this->experience_level,
            'years_in_business' => $this->years_in_business,
            'total_inventory' => $this->total_inventory,
            'specializations' => $this->specializations,
            'certifications' => $this->certifications ?? [],
            'location' => [
                'address' => $this->full_address,
                'city' => $this->city,
                'province' => $this->state_province,
            ],
            'contact' => $this->getContactMethods(),
            'services' => [
                'showroom_visit' => $this->showroom_visit_available,
                'home_test_drive' => $this->home_test_drive_available,
                'delivery' => $this->delivery_available,
                'delivery_radius' => $this->delivery_radius_km,
            ],
            'rating' => [
                'average' => $this->average_rating,
                'total_reviews' => $this->total_reviews,
                'stars' => $this->rating_stars,
            ],
            'verification' => [
                'verified' => $this->is_verified,
                'verified_at' => $this->verified_at,
                'badge_url' => $this->verification_badge_url,
            ]
        ];
    }

    // === STATIC METHODS ===

    public static function getSellerTypes()
    {
        return [
            'Individual' => 'Individual Seller',
            'Dealer' => 'Authorized Dealer',
            'Showroom' => 'Multi-Brand Showroom',
            'Franchise' => 'Franchise Dealer',
            'Multi-Brand' => 'Multi-Brand Dealer',
        ];
    }

    public static function getCommonSpecializations()
    {
        return [
            'Luxury Cars',
            'Sports Cars',
            'Electric Vehicles',
            'Commercial Vehicles',
            'Vintage/Classic Cars',
            'Budget Cars',
            'SUVs',
            'Sedans',
            'Hatchbacks'
        ];
    }

    public static function getCommonCertifications()
    {
        return [
            'Authorized Dealer',
            'Certified Pre-Owned',
            'ASI Certified',
            'NADA Member',
            'Better Business Bureau',
            'ISO Certified',
            'Government Licensed'
        ];
    }
}