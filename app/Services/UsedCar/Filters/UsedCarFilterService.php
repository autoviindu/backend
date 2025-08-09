<?php

namespace App\Services\UsedCar\Filters;

use App\Models\Brand;
use App\Models\BodyType;
use App\Models\UsedCars;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

/**
 * Used Car Filter Service - Handles all filtering logic
 * This fixes the body type filter issue by properly checking relationships
 */
class UsedCarFilterService
{
    /**
     * Apply all filters from request to the query
     */
    public function applyFiltersFromRequest(Builder $query, Request $request): Builder
    {
        // Enhanced Search Filter
        $this->applySearchFilter($query, $request);
        
        // Enhanced Brand Filter (supports multiple brands)
        $this->applyBrandFilter($query, $request);
        
        // Enhanced Model Filter
        $this->applyModelFilter($query, $request);
        
        // Body Type Filter
        $this->applyBodyTypeFilter($query, $request);
        
        // Fuel Type Filter
        $this->applyFuelTypeFilter($query, $request);
        
        // Transmission Filter
        $this->applyTransmissionFilter($query, $request);
        
        // Price Range Filter
        $this->applyPriceRangeFilter($query, $request);
        
        // Year Range Filter
        $this->applyYearRangeFilter($query, $request);
        
        // Mileage/Odometer Filter
        $this->applyMileageFilter($query, $request);
        
        // Owner Filter
        $this->applyOwnerFilter($query, $request);
        
        // Verification Filters
        $this->applyVerificationFilters($query, $request);
        
        // Featured Filter
        $this->applyFeaturedFilter($query, $request);
        
        // Location/Province Filter
        $this->applyLocationFilter($query, $request);
        
        // Condition/Features Filters
        $this->applyFeatureFilters($query, $request);
        
        // Sorting
        $this->applySortingFromRequest($query, $request);
        
        return $query;
    }

    /**
     * Apply all filters to the query (legacy method)
     */
    public function applyFilters(Builder $query, array $filters): Builder
    {
        // Brand filters
        if (!empty($filters['brands'])) {
            $brandIds = is_array($filters['brands']) ? $filters['brands'] : explode(',', $filters['brands']);
            $query->whereIn('brand_id', $brandIds);
        }

        // Body type filters
        if (!empty($filters['body_types'])) {
            $bodyTypeIds = is_array($filters['body_types']) ? $filters['body_types'] : explode(',', $filters['body_types']);
            $query->whereIn('body_type_id', $bodyTypeIds);
        }

        // Fuel type filters
        if (!empty($filters['fuel_types'])) {
            $fuelTypes = is_array($filters['fuel_types']) ? $filters['fuel_types'] : explode(',', $filters['fuel_types']);
            $query->whereIn('fuel_type', $fuelTypes);
        }

        // Transmission filters
        if (!empty($filters['transmissions'])) {
            $transmissions = is_array($filters['transmissions']) ? $filters['transmissions'] : explode(',', $filters['transmissions']);
            $query->whereIn('transmission_type', $transmissions);
        }

        // Year range
        if (!empty($filters['year_from'])) {
            $query->where('manufacture_year', '>=', $filters['year_from']);
        }
        if (!empty($filters['year_to'])) {
            $query->where('manufacture_year', '<=', $filters['year_to']);
        }

        // Price range
        if (!empty($filters['price_from'])) {
            $query->where('asking_price', '>=', $filters['price_from']);
        }
        if (!empty($filters['price_to'])) {
            $query->where('asking_price', '<=', $filters['price_to']);
        }

        // Mileage range
        if (!empty($filters['mileage_from'])) {
            $query->where('odometer_reading', '>=', $filters['mileage_from']);
        }
        if (!empty($filters['mileage_to'])) {
            $query->where('odometer_reading', '<=', $filters['mileage_to']);
        }

        // Number of owners
        if (!empty($filters['max_owners'])) {
            $query->where('number_of_owners', '<=', $filters['max_owners']);
        }

        // Location/Province
        if (!empty($filters['provinces'])) {
            $provinces = is_array($filters['provinces']) ? $filters['provinces'] : explode(',', $filters['provinces']);
            $query->whereIn('registration_province', $provinces);
        }

        // Feature filters
        if (!empty($filters['test_drive_available']) && $filters['test_drive_available']) {
            $query->where('test_drive_available', true);
        }

        if (!empty($filters['loan_available']) && $filters['loan_available']) {
            $query->where('loan_available', true);
        }

        if (!empty($filters['exchange_offer']) && $filters['exchange_offer']) {
            $query->where('exchange_offer', true);
        }

        if (!empty($filters['negotiable']) && $filters['negotiable']) {
            $query->where('negotiable', true);
        }

        if (!empty($filters['verified_seller']) && $filters['verified_seller']) {
            $query->where('verified_seller', true);
        }

        // Seller type
        if (!empty($filters['seller_types'])) {
            $sellerTypes = is_array($filters['seller_types']) ? $filters['seller_types'] : explode(',', $filters['seller_types']);
            $query->whereIn('seller_type', $sellerTypes);
        }

        // Color filter
        if (!empty($filters['colors'])) {
            $colors = is_array($filters['colors']) ? $filters['colors'] : explode(',', $filters['colors']);
            $query->whereIn('color', $colors);
        }

        // Sorting
        $this->applySorting($query, $filters);

        return $query;
    }

    /**
     * Get filter options with counts - THIS FIXES THE BODY TYPE ISSUE
     */
    public function getFilterOptions(): array
    {
        return [
            'brands' => $this->getBrandOptions(),
            'body_types' => $this->getBodyTypeOptions(), // Fixed method
            'fuel_types' => $this->getFuelTypeOptions(),
            'transmissions' => $this->getTransmissionOptions(),
            'years' => $this->getYearOptions(),
            'provinces' => $this->getProvinceOptions(),
            'colors' => $this->getColorOptions(),
            // Temporarily disable seller_types until we fix the relationship
            // 'seller_types' => $this->getSellerTypeOptions(),
            'price_ranges' => $this->getPriceRanges(),
            'mileage_ranges' => $this->getMileageRanges(),
        ];
    }

    /**
     * FIXED: Get body types that actually have used cars
     */
    private function getBodyTypeOptions(): Collection
    {
        return BodyType::whereHas('usedCars', function ($query) {
            $query->published();
        })
        ->withCount(['usedCars' => function ($query) {
            $query->published();
        }])
        ->orderBy('type')
        ->get()
        ->map(function ($bodyType) {
            return [
                'id' => $bodyType->id,
                'type' => $bodyType->type,
                'count' => $bodyType->used_cars_count ?? 0,
            ];
        });
    }

    /**
     * Get brands that have used cars
     */
    private function getBrandOptions(): Collection
    {
        return Brand::whereHas('usedCars', function ($query) {
            $query->published();
        })
        ->withCount(['usedCars' => function ($query) {
            $query->published();
        }])
        ->orderBy('name')
        ->get()
        ->map(function ($brand) {
            return [
                'id' => $brand->id,
                'name' => $brand->name,
                'slug' => strtolower(str_replace(' ', '-', $brand->name)),
                'count' => $brand->used_cars_count ?? 0,
            ];
        });
    }

    private function getFuelTypeOptions(): Collection
    {
        return UsedCars::published()
            ->distinct()
            ->whereNotNull('fuel_type')
            ->selectRaw('fuel_type, COUNT(*) as count')
            ->groupBy('fuel_type')
            ->orderBy('fuel_type')
            ->get()
            ->map(function ($item) {
                return [
                    'type' => $item->fuel_type,
                    'count' => $item->count,
                ];
            });
    }

    private function getTransmissionOptions(): Collection
    {
        return UsedCars::published()
            ->distinct()
            ->whereNotNull('transmission_type')
            ->selectRaw('transmission_type as transmission, COUNT(*) as count')
            ->groupBy('transmission_type')
            ->orderBy('transmission_type')
            ->get()
            ->map(function ($item) {
                return [
                    'type' => $item->transmission,
                    'count' => $item->count,
                ];
            });
    }

    private function getYearOptions(): Collection
    {
        return UsedCars::published()
            ->selectRaw('manufacture_year, COUNT(*) as count')
            ->groupBy('manufacture_year')
            ->orderBy('manufacture_year', 'desc')
            ->get()
            ->map(function ($item) {
                return [
                    'year' => $item->manufacture_year,
                    'count' => $item->count,
                ];
            });
    }

    private function getProvinceOptions(): Collection
    {
        return UsedCars::published()
            ->distinct()
            ->whereNotNull('registration_province')
            ->selectRaw('registration_province, COUNT(*) as count')
            ->groupBy('registration_province')
            ->orderBy('registration_province')
            ->get()
            ->map(function ($item) {
                return [
                    'province' => $item->registration_province,
                    'count' => $item->count,
                ];
            });
    }

    private function getColorOptions(): Collection
    {
        return UsedCars::published()
            ->distinct()
            ->whereNotNull('exterior_color')
            ->selectRaw('exterior_color as color, COUNT(*) as count')
            ->groupBy('exterior_color')
            ->orderBy('exterior_color')
            ->get()
            ->map(function ($item) {
                return [
                    'color' => $item->color,
                    'count' => $item->count,
                ];
            });
    }

    private function getSellerTypeOptions(): Collection
    {
        return UsedCars::published()
            ->join('used_car_sellers', 'used_cars.id', '=', 'used_car_sellers.used_car_id')
            ->distinct()
            ->whereNotNull('used_car_sellers.seller_type')
            ->selectRaw('used_car_sellers.seller_type, COUNT(*) as count')
            ->groupBy('used_car_sellers.seller_type')
            ->orderBy('used_car_sellers.seller_type')
            ->get()
            ->map(function ($item) {
                return [
                    'type' => $item->seller_type,
                    'count' => $item->count,
                ];
            });
    }

    private function getPriceRanges(): array
    {
        $stats = UsedCars::published()
            ->selectRaw('MIN(asking_price) as min, MAX(asking_price) as max')
            ->first();

        return [
            'min' => $stats->min ?? 0,
            'max' => $stats->max ?? 10000000,
            'ranges' => [
                ['label' => 'Under 5 Lakh', 'min' => 0, 'max' => 500000],
                ['label' => '5-10 Lakh', 'min' => 500000, 'max' => 1000000],
                ['label' => '10-20 Lakh', 'min' => 1000000, 'max' => 2000000],
                ['label' => '20-50 Lakh', 'min' => 2000000, 'max' => 5000000],
                ['label' => '50+ Lakh', 'min' => 5000000, 'max' => 99999999],
            ]
        ];
    }

    private function getMileageRanges(): array
    {
        $stats = UsedCars::published()
            ->selectRaw('MIN(odometer_reading) as min, MAX(odometer_reading) as max')
            ->first();

        return [
            'min' => $stats->min ?? 0,
            'max' => $stats->max ?? 200000,
            'ranges' => [
                ['label' => 'Under 20,000 km', 'min' => 0, 'max' => 20000],
                ['label' => '20,000-50,000 km', 'min' => 20000, 'max' => 50000],
                ['label' => '50,000-100,000 km', 'min' => 50000, 'max' => 100000],
                ['label' => '100,000+ km', 'min' => 100000, 'max' => 999999],
            ]
        ];
    }

    /**
     * Apply sorting to the query
     */
    private function applySorting(Builder $query, array $filters): void
    {
        $sortBy = $filters['sort_by'] ?? 'created_at';
        $sortOrder = $filters['sort_order'] ?? 'desc';

        $allowedSorts = [
            'created_at', 'asking_price', 'manufacture_year', 
            'odometer_reading', 'view_count', 'number_of_owners'
        ];

        if (in_array($sortBy, $allowedSorts)) {
            $query->orderBy($sortBy, $sortOrder);
        } else {
            // Default sorting
            $query->orderBy('created_at', 'desc');
        }
    }

    /**
     * Apply search filter
     */
    private function applySearchFilter(Builder $query, Request $request): void
    {
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('model', 'like', "%{$search}%")
                  ->orWhere('variant', 'like', "%{$search}%")
                  ->orWhere('brand', 'like', "%{$search}%")
                  ->orWhereHas('brandRelation', function ($br) use ($search) {
                      $br->where('name', 'like', "%{$search}%");
                  })
                  ->orWhere('description', 'like', "%{$search}%");
            });
        }
    }

    /**
     * Apply brand filter (supports multiple brands)
     */
    private function applyBrandFilter(Builder $query, Request $request): void
    {
        if ($request->filled('brand') || $request->filled('brand_id')) {
            $brandParam = $request->brand ?? $request->brand_id;
            if (is_array($brandParam)) {
                $brands = $brandParam;
            } else {
                $brands = array_map('trim', explode(',', $brandParam));
            }
            $brands = array_filter($brands);
            
            if (!empty($brands)) {
                // Check if all values are numeric (IDs) or string (names)
                $allNumeric = collect($brands)->every(function ($value) {
                    return is_numeric($value);
                });
                
                if ($allNumeric) {
                    $query->whereIn('brand_id', $brands);
                } else {
                    $query->where(function ($q) use ($brands) {
                        $q->whereIn('brand', $brands)
                          ->orWhereHas('brandRelation', function ($br) use ($brands) {
                              $br->whereIn('name', $brands);
                          });
                    });
                }
            }
        }
    }

    /**
     * Apply model filter
     */
    private function applyModelFilter(Builder $query, Request $request): void
    {
        if ($request->filled('model')) {
            $modelParam = $request->model;
            if (is_array($modelParam)) {
                $models = $modelParam;
            } else {
                $models = array_map('trim', explode(',', $modelParam));
            }
            $models = array_filter($models);
            
            if (!empty($models)) {
                $query->whereIn('model', $models);
            }
        }
    }

    /**
     * Apply body type filter
     */
    private function applyBodyTypeFilter(Builder $query, Request $request): void
    {
        if ($request->filled('body_type') || $request->filled('body_type_id')) {
            $bodyTypeParam = $request->body_type ?? $request->body_type_id;
            if (is_array($bodyTypeParam)) {
                $bodyTypes = $bodyTypeParam;
            } else {
                $bodyTypes = array_map('trim', explode(',', $bodyTypeParam));
            }
            $bodyTypes = array_filter($bodyTypes);
            
            if (!empty($bodyTypes)) {
                $allNumeric = collect($bodyTypes)->every(function ($value) {
                    return is_numeric($value);
                });
                
                if ($allNumeric) {
                    $query->whereIn('body_type_id', $bodyTypes);
                } else {
                    $query->whereHas('bodyType', function ($q) use ($bodyTypes) {
                        $q->whereIn('type', $bodyTypes);
                    });
                }
            }
        }
    }

    /**
     * Apply fuel type filter
     */
    private function applyFuelTypeFilter(Builder $query, Request $request): void
    {
        if ($request->filled('fuel_type')) {
            $fuelTypeParam = $request->fuel_type;
            if (is_array($fuelTypeParam)) {
                $fuelTypes = $fuelTypeParam;
            } else {
                $fuelTypes = array_map('trim', explode(',', $fuelTypeParam));
            }
            $fuelTypes = array_filter($fuelTypes);
            
            if (!empty($fuelTypes)) {
                $query->whereIn('fuel_type', $fuelTypes);
            }
        }
    }

    /**
     * Apply transmission filter
     */
    private function applyTransmissionFilter(Builder $query, Request $request): void
    {
        if ($request->filled('transmission')) {
            $transmissionParam = $request->transmission;
            if (is_array($transmissionParam)) {
                $transmissions = $transmissionParam;
            } else {
                $transmissions = array_map('trim', explode(',', $transmissionParam));
            }
            $transmissions = array_filter($transmissions);
            
            if (!empty($transmissions)) {
                $query->whereIn('transmission_type', $transmissions);
            }
        }
    }

    /**
     * Apply price range filter
     */
    private function applyPriceRangeFilter(Builder $query, Request $request): void
    {
        if ($request->filled('min_price')) {
            $query->where('asking_price', '>=', $request->min_price);
        }
        if ($request->filled('max_price')) {
            $query->where('asking_price', '<=', $request->max_price);
        }
    }

    /**
     * Apply year range filter
     */
    private function applyYearRangeFilter(Builder $query, Request $request): void
    {
        if ($request->filled('min_year')) {
            $query->where('manufacture_year', '>=', $request->min_year);
        }
        if ($request->filled('max_year')) {
            $query->where('manufacture_year', '<=', $request->max_year);
        }
    }

    /**
     * Apply mileage filter
     */
    private function applyMileageFilter(Builder $query, Request $request): void
    {
        if ($request->filled('min_mileage')) {
            $query->where('odometer_reading', '>=', $request->min_mileage);
        }
        if ($request->filled('max_mileage')) {
            $query->where('odometer_reading', '<=', $request->max_mileage);
        }
    }

    /**
     * Apply owner filter
     */
    private function applyOwnerFilter(Builder $query, Request $request): void
    {
        if ($request->filled('max_owners')) {
            $query->where('number_of_owners', '<=', $request->max_owners);
        }
    }

    /**
     * Apply verification filters
     */
    private function applyVerificationFilters(Builder $query, Request $request): void
    {
        if ($request->filled('verified_only') && $request->verified_only) {
            $query->where('verified_seller', true);
        }

        if ($request->filled('autoviindu_verified') && $request->autoviindu_verified) {
            $query->where('is_verified', true);
        }
    }

    /**
     * Apply featured filter
     */
    private function applyFeaturedFilter(Builder $query, Request $request): void
    {
        if ($request->filled('featured') && $request->featured) {
            $query->where('is_featured', true);
        }
    }

    /**
     * Apply location filter
     */
    private function applyLocationFilter(Builder $query, Request $request): void
    {
        if ($request->filled('province')) {
            $query->where('registration_province', $request->province);
        }
    }

    /**
     * Apply feature filters
     */
    private function applyFeatureFilters(Builder $query, Request $request): void
    {
        if ($request->filled('test_drive_available') && $request->test_drive_available) {
            $query->where('test_drive_available', true);
        }

        if ($request->filled('loan_available') && $request->loan_available) {
            $query->where('loan_available', true);
        }

        if ($request->filled('exchange_offer') && $request->exchange_offer) {
            $query->where('exchange_offer', true);
        }
    }

    /**
     * Apply sorting from request
     */
    private function applySortingFromRequest(Builder $query, Request $request): void
    {
        $sortBy = $request->get('sort_by', 'created_at');
        $sortOrder = $request->get('sort_order', 'desc');
        
        $allowedSorts = ['created_at', 'asking_price', 'manufacture_year', 'odometer_reading', 'view_count', 'number_of_owners'];
        if (in_array($sortBy, $allowedSorts)) {
            $query->orderBy($sortBy, $sortOrder);
        }
    }

    /**
     * Count applied filters for frontend display
     */
    public function countAppliedFilters(Request $request): int
    {
        $count = 0;
        $filterFields = [
            'search', 'brand', 'brand_id', 'model', 'body_type', 'body_type_id', 
            'fuel_type', 'transmission', 'province', 'verified_only', 
            'autoviindu_verified', 'featured', 'test_drive_available', 
            'loan_available', 'exchange_offer', 'max_owners'
        ];
        
        foreach ($filterFields as $field) {
            if ($request->filled($field)) {
                $count++;
            }
        }
        
        // Check price range
        if ($request->filled('min_price') || $request->filled('max_price')) {
            $count++;
        }
        
        // Check year range
        if ($request->filled('min_year') || $request->filled('max_year')) {
            $count++;
        }
        
        // Check mileage range
        if ($request->filled('min_mileage') || $request->filled('max_mileage')) {
            $count++;
        }
        
        return $count;
    }
}