<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Casts\Attribute;

class UsedCarWarranty extends Model
{
    use HasFactory;

    protected $table = 'used_car_warranties';

    protected $fillable = [
        'used_car_id',
        'warranty_type',
        'warranty_provider',
        'warranty_duration_months',
        'warranty_mileage_limit',
        'warranty_coverage',
        'warranty_exclusions',
        'transferable',
        'warranty_cost',
        'warranty_start_date',
        'warranty_end_date',
        
        // Service Packages
        'free_service_available',
        'free_service_count',
        'free_service_duration_months',
        'service_package_details',
        
        // Return Policy
        'return_policy_available',
        'return_period_days',
        'return_conditions',
    ];

    protected $casts = [
        'warranty_duration_months' => 'integer',
        'warranty_mileage_limit' => 'integer',
        'warranty_exclusions' => 'json',
        'transferable' => 'boolean',
        'warranty_cost' => 'decimal:2',
        'warranty_start_date' => 'datetime',
        'warranty_end_date' => 'datetime',
        'free_service_available' => 'boolean',
        'free_service_count' => 'integer',
        'free_service_duration_months' => 'integer',
        'return_policy_available' => 'boolean',
        'return_period_days' => 'integer',
    ];

    protected $appends = [
        'is_active',
        'remaining_days',
        'coverage_percentage',
        'warranty_status',
        'formatted_cost',
    ];

    // === RELATIONSHIPS ===

    public function usedCar(): BelongsTo
    {
        return $this->belongsTo(UsedCars::class, 'used_car_id');
    }

    // === ACCESSORS ===

    public function isActive(): Attribute
    {
        return Attribute::make(
            get: function() {
                if (!$this->warranty_end_date) {
                    return true; // Lifetime warranty
                }
                
                return $this->warranty_end_date >= now()->toDateString();
            }
        );
    }

    public function remainingDays(): Attribute
    {
        return Attribute::make(
            get: function() {
                if (!$this->warranty_end_date) {
                    return null; // Lifetime warranty
                }
                
                $endDate = \Carbon\Carbon::parse($this->warranty_end_date);
                $now = now();
                
                if ($endDate < $now) {
                    return 0; // Expired
                }
                
                return $now->diffInDays($endDate);
            }
        );
    }

    public function coveragePercentage(): Attribute
    {
        return Attribute::make(
            get: function() {
                if (!$this->warranty_start_date || !$this->warranty_end_date) {
                    return null;
                }
                
                $startDate = \Carbon\Carbon::parse($this->warranty_start_date);
                $endDate = \Carbon\Carbon::parse($this->warranty_end_date);
                $now = now();
                
                if ($now < $startDate) {
                    return 100; // Not started yet
                }
                
                if ($now > $endDate) {
                    return 0; // Expired
                }
                
                $totalDays = $startDate->diffInDays($endDate);
                $remainingDays = $now->diffInDays($endDate);
                
                return $totalDays > 0 ? round(($remainingDays / $totalDays) * 100, 1) : 0;
            }
        );
    }

    public function warrantyStatus(): Attribute
    {
        return Attribute::make(
            get: function() {
                if (!$this->warranty_end_date) {
                    return 'Active (Lifetime)';
                }
                
                $remainingDays = $this->remaining_days;
                
                if ($remainingDays === null) {
                    return 'Active (Lifetime)';
                }
                
                if ($remainingDays <= 0) {
                    return 'Expired';
                }
                
                if ($remainingDays <= 30) {
                    return 'Expiring Soon';
                }
                
                return 'Active';
            }
        );
    }

    public function formattedCost(): Attribute
    {
        return Attribute::make(
            get: fn() => $this->warranty_cost ? 'NPR ' . number_format($this->warranty_cost, 0) : 'Free'
        );
    }

    // === SCOPES ===

    public function scopeActive($query)
    {
        return $query->where(function($q) {
            $q->whereNull('warranty_end_date')
              ->orWhere('warranty_end_date', '>=', now()->toDateString());
        });
    }

    public function scopeExpired($query)
    {
        return $query->where('warranty_end_date', '<', now()->toDateString());
    }

    public function scopeExpiringSoon($query, $days = 30)
    {
        return $query->whereBetween('warranty_end_date', [
            now()->toDateString(),
            now()->addDays($days)->toDateString()
        ]);
    }

    public function scopeByType($query, $type)
    {
        return $query->where('warranty_type', $type);
    }

    public function scopeTransferable($query)
    {
        return $query->where('transferable', true);
    }

    public function scopeWithFreeService($query)
    {
        return $query->where('free_service_available', true);
    }

    public function scopeWithReturnPolicy($query)
    {
        return $query->where('return_policy_available', true);
    }

    // === HELPER METHODS ===

    public function getCoverageDetails()
    {
        $coverage = [];
        
        if ($this->warranty_coverage) {
            $coverageItems = is_string($this->warranty_coverage) ? 
                            explode(',', $this->warranty_coverage) : 
                            [$this->warranty_coverage];
            
            foreach ($coverageItems as $item) {
                $coverage[] = trim($item);
            }
        }
        
        return $coverage;
    }

    public function getExclusionsList()
    {
        return $this->warranty_exclusions ?? [];
    }

    public function isTransferAllowed()
    {
        return $this->transferable && $this->is_active;
    }

    public function getFreeServiceDetails()
    {
        if (!$this->free_service_available) {
            return null;
        }
        
        return [
            'available' => true,
            'count' => $this->free_service_count,
            'duration_months' => $this->free_service_duration_months,
            'details' => $this->service_package_details,
        ];
    }

    public function getReturnPolicyDetails()
    {
        if (!$this->return_policy_available) {
            return null;
        }
        
        return [
            'available' => true,
            'period_days' => $this->return_period_days,
            'conditions' => $this->return_conditions,
            'eligible_until' => $this->usedCar ? 
                              $this->usedCar->created_at->addDays($this->return_period_days) : 
                              null,
        ];
    }

    public function canClaim($issueType = null)
    {
        if (!$this->is_active) {
            return false;
        }
        
        if ($issueType && $this->warranty_exclusions) {
            $exclusions = $this->getExclusionsList();
            if (in_array($issueType, $exclusions)) {
                return false;
            }
        }
        
        return true;
    }

    public function calculateClaimValue($repairCost)
    {
        if (!$this->canClaim()) {
            return 0;
        }
        
        // Basic coverage calculation - could be more sophisticated
        $coverageItems = $this->getCoverageDetails();
        
        if (in_array('Full Coverage', $coverageItems)) {
            return $repairCost;
        }
        
        if (in_array('Major Components', $coverageItems)) {
            return $repairCost * 0.8; // 80% coverage
        }
        
        if (in_array('Powertrain', $coverageItems)) {
            return $repairCost * 0.6; // 60% coverage for powertrain issues
        }
        
        return $repairCost * 0.5; // Default 50% coverage
    }

    public function generateWarrantyCard()
    {
        return [
            'warranty_id' => $this->id,
            'car_info' => [
                'brand' => $this->usedCar->brand->name ?? 'Unknown',
                'model' => $this->usedCar->model,
                'year' => $this->usedCar->manufacture_year,
                'vin' => $this->usedCar->vin,
            ],
            'warranty_details' => [
                'type' => $this->warranty_type,
                'provider' => $this->warranty_provider,
                'duration' => $this->warranty_duration_months . ' months',
                'mileage_limit' => $this->warranty_mileage_limit ? 
                                 number_format($this->warranty_mileage_limit) . ' km' : 
                                 'No limit',
                'cost' => $this->formatted_cost,
                'transferable' => $this->transferable ? 'Yes' : 'No',
            ],
            'coverage' => [
                'items' => $this->getCoverageDetails(),
                'exclusions' => $this->getExclusionsList(),
            ],
            'validity' => [
                'start_date' => $this->warranty_start_date?->toDateString(),
                'end_date' => $this->warranty_end_date?->toDateString(),
                'status' => $this->warranty_status,
                'remaining_days' => $this->remaining_days,
            ],
            'services' => [
                'free_service' => $this->getFreeServiceDetails(),
                'return_policy' => $this->getReturnPolicyDetails(),
            ],
        ];
    }

    // === STATIC METHODS ===

    public static function getWarrantyTypes()
    {
        return [
            'Manufacturer' => 'Manufacturer Warranty',
            'Extended' => 'Extended Warranty',
            'Dealer' => 'Dealer Warranty',
            'Third-Party' => 'Third-Party Warranty',
            'None' => 'No Warranty',
        ];
    }

    public static function getCommonCoverageItems()
    {
        return [
            'Engine',
            'Transmission',
            'Air Conditioning',
            'Electrical System',
            'Suspension',
            'Brakes',
            'Steering',
            'Fuel System',
            'Cooling System',
            'Exhaust System',
            'Major Components',
            'Powertrain',
            'Full Coverage',
        ];
    }

    public static function getCommonExclusions()
    {
        return [
            'Wear Items (Tires, Brake Pads, etc.)',
            'Accident Damage',
            'Flood Damage',
            'Cosmetic Issues',
            'Maintenance Items',
            'Modifications',
            'Racing/Competition Use',
            'Commercial Use',
            'Negligence',
            'External Damage',
        ];
    }
}