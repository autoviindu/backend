<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Traits\Approvable;


class NewCars extends Model
{
    use Approvable;
    protected $fillable = [
        'brand_id', // Foreign key to brands table
        'model',
        'slug',
        'body_type_id',
        'car_type',
        'manufacture_year',
        'manufacture_company',
        'descriptions',
        'warranty_period',
        'payment_mode',
        'brochure',
        'is_upcoming',
        'launch_date',
        'popularity_score',
        'is_featured',
        'status',
    ];

    protected $casts = [
        'is_upcoming' => 'boolean',
        'is_featured' => 'boolean',
        'launch_date' => 'date',
        'popularity_score' => 'integer',
        'manufacture_year' => 'integer'
    ];


    public function bodyType()
    {
        return $this->belongsTo(BodyType::class, 'body_type_id');
    }

    public function brand()
    {
        return $this->belongsTo(Brand::class, 'brand_id');
    }

    // Keep the old method for backward compatibility during migration
    public function brandRelation()
    {
        return $this->brand();
    }
    public function carVarients()
    {
        return $this->hasMany(CarVarient::class, 'car_id');
    }

    // Updated method name with correct spelling
    public function carVariants()
    {
        return $this->hasMany(CarVarient::class, 'car_id');
    }

    public function images()
    {
        return $this->hasMany(Images::class, 'car_id', 'id');
    }

    public function primaryImages()
    {
        return $this->hasMany(Images::class, 'car_id', 'id')
            ->where('is_primary', true);
    }

    public function iceWarrantyAndAssistance()
    {
        return $this->hasOne(IceWarrantyAndAssistance::class, 'car_id');
    }
    public function hybridWarrantyService()
    {
        return $this->hasOne(HybridWarrantyService::class, 'car_id');
    }
    public function electricWarrantyService()
    {
        return $this->hasOne(ElectricWarrantyService::class, 'car_id');
    }

    public function blogs()
    {
        return $this->hasMany(Blog::class, 'car_id');
    }

    public function carContents()
    {
        return $this->hasMany(CarContent::class, 'car_id');
    }

    public function accessories()
    {
        return $this->belongsToMany(Accessory::class, 'car_accessories', 'car_id', 'accessory_id')
                    ->withPivot('image_url', 'description')
                    ->withTimestamps();
    }

    public function ownershipBenefits()
    {
        return $this->belongsToMany(OwnershipBenefit::class, 'car_ownership_benefit', 'car_id', 'ownership_benefit_id')
                    ->withPivot('custom_duration', 'notes')
                    ->withTimestamps();
    }

    public function primaryImage() {
        return $this->hasOne(Images::class, 'car_id')->where('is_primary', 1);
    }

    // Scopes
    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    public function scopeFeatured($query)
    {
        return $query->where('is_featured', true);
    }

    public function scopeUpcoming($query)
    {
        return $query->where('is_upcoming', true);
    }

    public function scopeByBrand($query, $brandId)
    {
        return $query->where('brand_id', $brandId);
    }

    public function scopeByBodyType($query, $bodyTypeId)
    {
        return $query->where('body_type_id', $bodyTypeId);
    }

    // Accessors
    public function getCoverImageUrlAttribute()
    {
        $primaryImage = $this->primaryImages->first();
        return $primaryImage ? asset('storage/' . $primaryImage->url) : null;
    }

    // ===== APPROVABLE TRAIT IMPLEMENTATIONS =====

    protected function getApprovableData(): array
    {
        return [
            'model' => $this->model,
            'brand_id' => $this->brand_id,
            'brand_name' => $this->brand?->name,
            'body_type_id' => $this->body_type_id,
            'body_type_name' => $this->bodyType?->name,
            'car_type' => $this->car_type,
            'manufacture_year' => $this->manufacture_year,
            'descriptions' => $this->descriptions,
            'is_upcoming' => $this->is_upcoming,
            'is_featured' => $this->is_featured,
            'status' => $this->status,
        ];
    }

    protected function getApprovalPriority(): string
    {
        if ($this->is_featured) {
            return 'high';
        }
        
        if ($this->is_upcoming) {
            return 'normal';
        }
        
        return 'normal';
    }

    protected function getApprovalCategory(): string
    {
        if ($this->wasRecentlyCreated) {
            return 'new_listing';
        }
        
        if ($this->isDirty(['descriptions'])) {
            return 'content_update';
        }
        
        if ($this->isDirty(['is_featured', 'status'])) {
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
            'model_type' => 'new_car',
            'brand_id' => $this->brand_id,
            'brand_name' => $this->brand?->name,
            'body_type' => $this->bodyType?->name,
            'is_featured' => $this->is_featured,
            'is_upcoming' => $this->is_upcoming,
            'has_variants' => $this->carVariants()->count() > 0,
            'has_images' => $this->images()->count() > 0,
        ];
    }

    protected function hasPendingApprovalStatus(): bool
    {
        return in_array('status', $this->fillable) && 
               in_array($this->status, ['draft', 'pending_approval', 'active', 'inactive']);
    }
}
