<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Casts\Attribute;
use App\Traits\Approvable;

class UsedCars extends Model
{
    use HasFactory, Approvable;

    protected $table = 'used_cars';

    protected $fillable = [
        // Basic Vehicle Identity
        'vin',
        'stock_number',
        'brand_id',
        'model',
        'variant',
        'trim_level',
        'slug',
        
        // Year & Registration
        'manufacture_year',
        'registration_year',
        'registration_province',
        'registration_number',
        
        // Physical Characteristics
        'exterior_color',
        'interior_color',
        'body_type_id',
        'drivetrain',
        'transmission_type',
        'transmission_details',
        'fuel_type',
        
        // Engine Specifications
        'engine_displacement',
        'engine_power_hp',
        'engine_torque_nm',
        'engine_code',
        
        // Condition & Usage
        'odometer_reading',
        'odometer_unit',
        'odometer_verified',
        'number_of_owners',
        'ownership_type',
        
        // Vehicle History & Reports
        'service_history',
        'accident_history',
        'accident_free',
        'flood_damaged',
        'fire_damaged',
        'vehicle_history_report',
        'history_report_url',
        'last_service_date',
        'service_intervals_followed',
        
        // Legal Documentation
        'insurance_validity',
        'insurance_company',
        'insurance_type',
        'road_tax_validity',
        'fitness_certificate_validity',
        'pollution_certificate_validity',
        'billbook_available',
        'noc_available',
        'original_key_available',
        'keys_count',
        
        // Pricing & Market Analysis
        'asking_price',
        'market_value',
        'trade_in_value',
        'retail_value',
        'price_rating',
        'depreciation_rate',
        'negotiable',
        'minimum_acceptable_price',
        'booking_amount',
        
        // Financing & Payment
        'payment_mode',
        'loan_available',
        'finance_partners',
        'loan_amount',
        'emi_starts_from',
        'loan_tenure_max',
        'interest_rate_from',
        'exchange_offer',
        'exchange_details',
        'exchange_bonus',
        
        // Status
        'status',
    ];

    protected $casts = [
        'manufacture_year' => 'integer',
        'registration_year' => 'integer',
        'odometer_reading' => 'integer',
        'odometer_verified' => 'boolean',
        'number_of_owners' => 'integer',
        'engine_displacement' => 'decimal:1',
        'engine_power_hp' => 'integer',
        'engine_torque_nm' => 'integer',
        'service_history' => 'json',
        'accident_history' => 'json',
        'accident_free' => 'boolean',
        'flood_damaged' => 'boolean',
        'fire_damaged' => 'boolean',
        'last_service_date' => 'datetime',
        'service_intervals_followed' => 'integer',
        'insurance_validity' => 'date',
        'road_tax_validity' => 'date',
        'fitness_certificate_validity' => 'date',
        'pollution_certificate_validity' => 'date',
        'billbook_available' => 'boolean',
        'noc_available' => 'boolean',
        'original_key_available' => 'boolean',
        'keys_count' => 'integer',
        'asking_price' => 'decimal:2',
        'market_value' => 'decimal:2',
        'trade_in_value' => 'decimal:2',
        'retail_value' => 'decimal:2',
        'depreciation_rate' => 'decimal:2',
        'negotiable' => 'boolean',
        'minimum_acceptable_price' => 'decimal:2',
        'booking_amount' => 'decimal:2',
        'loan_available' => 'boolean',
        'finance_partners' => 'json',
        'loan_amount' => 'decimal:2',
        'emi_starts_from' => 'decimal:2',
        'loan_tenure_max' => 'integer',
        'interest_rate_from' => 'decimal:2',
        'exchange_offer' => 'boolean',
        'exchange_bonus' => 'decimal:2',
    ];

    protected $appends = [
        'formatted_price',
        'age_in_years',
        'deal_quality',
        'primary_image_url',
    ];

    // === RELATIONSHIPS ===

    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    // Alias for consistency with controller
    public function brandRelation(): BelongsTo
    {
        return $this->belongsTo(Brand::class, 'brand_id');
    }

    public function bodyType(): BelongsTo
    {
        return $this->belongsTo(BodyType::class);
    }

    public function features(): HasOne
    {
        return $this->hasOne(UsedCarFeature::class, 'used_car_id');
    }

    public function inspections(): HasMany
    {
        return $this->hasMany(UsedCarInspection::class, 'used_car_id');
    }

    public function latestInspection(): HasOne
    {
        return $this->hasOne(UsedCarInspection::class, 'used_car_id')->latest('inspection_date');
    }

    public function media(): HasMany
    {
        return $this->hasMany(UsedCarMedia::class, 'used_car_id');
    }

    public function photos(): HasMany
    {
        return $this->hasMany(UsedCarMedia::class, 'used_car_id')
                    ->where('media_type', 'photo')
                    ->orderBy('sort_order');
    }

    public function primaryPhoto(): HasOne
    {
        return $this->hasOne(UsedCarMedia::class, 'used_car_id')
                    ->where('media_type', 'photo')
                    ->where('is_primary', true);
    }

    // Alias for consistency with controller
    public function primaryImage(): HasOne
    {
        return $this->hasOne(UsedCarMedia::class, 'used_car_id')
                    ->where('media_type', 'photo')
                    ->where('is_primary', true);
    }

    // Alias for consistency with controller
    public function images(): HasMany
    {
        return $this->hasMany(UsedCarMedia::class, 'used_car_id')
                    ->where('media_type', 'photo')
                    ->orderBy('sort_order');
    }

    public function videos(): HasMany
    {
        return $this->hasMany(UsedCarMedia::class, 'used_car_id')
                    ->where('media_type', 'video');
    }

    public function documents(): HasMany
    {
        return $this->hasMany(UsedCarMedia::class, 'used_car_id')
                    ->where('media_type', 'document');
    }

    public function seller(): HasOne
    {
        return $this->hasOne(UsedCarSeller::class, 'used_car_id');
    }

    public function warranties(): HasMany
    {
        return $this->hasMany(UsedCarWarranty::class, 'used_car_id');
    }

    public function activeWarranty(): HasOne
    {
        return $this->hasOne(UsedCarWarranty::class, 'used_car_id')
                    ->where('warranty_end_date', '>', now())
                    ->orWhereNull('warranty_end_date');
    }

    // === ACCESSORS ===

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

    public function dealQuality(): Attribute
    {
        return Attribute::make(
            get: function() {
                if (!$this->market_value || !$this->asking_price) {
                    return 'Unknown';
                }
                
                $priceDiff = (($this->asking_price - $this->market_value) / $this->market_value) * 100;
                
                if ($priceDiff <= -15) return 'Great Deal';
                if ($priceDiff <= -5) return 'Good Deal';
                if ($priceDiff <= 5) return 'Fair Deal';
                if ($priceDiff <= 15) return 'High Price';
                return 'Overpriced';
            }
        );
    }

    public function primaryImageUrl(): Attribute
    {
        return Attribute::make(
            get: function() {
                $primaryPhoto = $this->primaryPhoto;
                if ($primaryPhoto) {
                    return asset('storage/' . $primaryPhoto->file_path);
                }
                
                $firstPhoto = $this->photos()->first();
                if ($firstPhoto) {
                    return asset('storage/' . $firstPhoto->file_path);
                }
                
                return asset('images/default-used-car.jpg');
            }
        );
    }

    // === SCOPES ===

    public function scopeAvailable($query)
    {
        return $query->whereNotIn('status', ['sold', 'archived']);
    }

    public function scopePublished($query)
    {
        return $query->where('status', 'active');
    }

    public function scopeVerified($query)
    {
        return $query->where('odometer_verified', true)
                    ->where('accident_free', true)
                    ->whereHas('seller', function($q) {
                        $q->where('verified_seller', true);
                    });
    }

    public function scopeGreatDeals($query)
    {
        return $query->where('price_rating', 'Great Deal');
    }

    public function scopeByPriceRange($query, $min, $max)
    {
        return $query->whereBetween('asking_price', [$min, $max]);
    }

    public function scopeByYearRange($query, $minYear, $maxYear)
    {
        return $query->whereBetween('manufacture_year', [$minYear, $maxYear]);
    }

    public function scopeByMileageRange($query, $maxMileage)
    {
        return $query->where('odometer_reading', '<=', $maxMileage);
    }

    public function scopeByBrand($query, $brandId)
    {
        return $query->where('brand_id', $brandId);
    }

    public function scopeByFuelType($query, $fuelType)
    {
        return $query->where('fuel_type', $fuelType);
    }

    public function scopeByTransmission($query, $transmission)
    {
        return $query->where('transmission_type', $transmission);
    }

    public function scopeByBodyType($query, $bodyTypeId)
    {
        return $query->where('body_type_id', $bodyTypeId);
    }

    public function scopeByLocation($query, $province)
    {
        return $query->where('registration_province', $province);
    }

    public function scopeAccidentFree($query)
    {
        return $query->where('accident_free', true);
    }

    public function scopeSingleOwner($query)
    {
        return $query->where('number_of_owners', 1);
    }

    public function scopeWithFinancing($query)
    {
        return $query->where('loan_available', true);
    }

    // === HELPER METHODS ===

    public function calculateMarketValue()
    {
        // Implement market value calculation logic based on:
        // - Age depreciation
        // - Mileage factor
        // - Condition rating
        // - Market trends
        // This would integrate with external pricing APIs
    }

    public function updatePriceRating()
    {
        if ($this->market_value) {
            $this->update(['price_rating' => $this->deal_quality]);
        }
    }

    public function incrementViewCount()
    {
        // If you have a views table or counter
        // $this->increment('view_count');
    }

    public function addInquiry($inquiryData)
    {
        // Create inquiry record
        // $this->increment('inquiry_count');
    }

    // ===== APPROVABLE TRAIT IMPLEMENTATIONS =====

    protected function getApprovableData(): array
    {
        return [
            'model' => $this->model,
            'variant' => $this->variant,
            'brand_id' => $this->brand_id,
            'brand_name' => $this->brand?->name,
            'body_type_id' => $this->body_type_id,
            'body_type_name' => $this->bodyType?->name,
            'manufacture_year' => $this->manufacture_year,
            'registration_year' => $this->registration_year,
            'fuel_type' => $this->fuel_type,
            'transmission_type' => $this->transmission_type,
            'odometer_reading' => $this->odometer_reading,
            'asking_price' => $this->asking_price,
            'accident_free' => $this->accident_free,
            'number_of_owners' => $this->number_of_owners,
            'status' => $this->status,
        ];
    }

    protected function getApprovalPriority(): string
    {
        if ($this->asking_price > 5000000) { // Above 50 lakhs
            return 'high';
        }
        
        if ($this->deal_quality === 'Great Deal') {
            return 'high';
        }
        
        if ($this->accident_free && $this->number_of_owners === 1) {
            return 'normal';
        }
        
        return 'normal';
    }

    protected function getApprovalCategory(): string
    {
        if ($this->wasRecentlyCreated) {
            return 'new_listing';
        }
        
        if ($this->isDirty(['asking_price', 'market_value'])) {
            return 'price_change';
        }
        
        if ($this->isDirty(['status'])) {
            return 'status_change';
        }
        
        return 'general_update';
    }

    protected function getChangesSummary(?array $originalData): array
    {
        if (!$originalData) {
            return ['action' => 'created'];
        }
        
        $changes = [];
        $changedFields = [];
        
        foreach ($this->getDirty() as $field => $newValue) {
            $oldValue = $originalData[$field] ?? null;
            
            if ($oldValue !== $newValue) {
                $changedFields[] = $field;
                $changes['changes'][$field] = [
                    'from' => $oldValue,
                    'to' => $newValue
                ];
            }
        }
        
        $changes['action'] = 'updated';
        $changes['fields_changed'] = $changedFields;
        $changes['change_count'] = count($changedFields);
        
        return $changes;
    }

    protected function getApprovalMetadata(): array
    {
        return [
            'model_type' => 'used_car',
            'brand_id' => $this->brand_id,
            'brand_name' => $this->brand?->name,
            'body_type' => $this->bodyType?->name,
            'manufacture_year' => $this->manufacture_year,
            'asking_price' => $this->asking_price,
            'deal_quality' => $this->deal_quality,
            'accident_free' => $this->accident_free,
            'verified' => $this->odometer_verified,
            'has_photos' => $this->photos()->count() > 0,
            'has_seller' => $this->seller !== null,
            'has_inspection' => $this->latestInspection !== null,
            'seller_type' => $this->seller?->seller_type,
        ];
    }

    protected function hasPendingApprovalStatus(): bool
    {
        return in_array('status', $this->fillable) && 
               in_array($this->status, ['draft', 'pending_approval', 'active', 'inactive', 'sold', 'archived']);
    }
}