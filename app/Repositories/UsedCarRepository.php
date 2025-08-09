<?php

namespace App\Repositories;

use App\Models\UsedCars;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Used Car Repository - Handles all database operations
 * Implements Repository Pattern for better testability and separation of concerns
 */
class UsedCarRepository
{
    public function __construct(private UsedCars $model) {}

    /**
     * Get base query with common relationships
     */
    public function getBaseQuery(): Builder
    {
        return $this->model->newQuery()
            ->with(['bodyType', 'brandRelation', 'images'])
            ->published()
            ->select([
                'id', 'brand_id', 'brand', 'model', 'variant', 'slug',
                'manufacture_year', 'registration_year', 'registration_province',
                'registration_number', 'color', 'body_type_id', 'transmission',
                'fuel_type', 'odometer_reading', 'number_of_owners', 'asking_price',
                'negotiable', 'loan_available', 'exchange_offer', 'test_drive_available',
                'seller_type', 'location_details', 'contact_person', 'contact_phone',
                'contact_email', 'verified_seller', 'is_featured', 'view_count',
                'created_at', 'updated_at'
            ]);
    }

    /**
     * Find car by slug with all relations
     */
    public function findBySlugWithRelations(string $slug): ?UsedCars
    {
        return $this->model->with([
            'bodyType',
            'brandRelation',
            'images',
            // Add more relations as needed
        ])
        ->where('slug', $slug)
        ->published()
        ->first();
    }

    /**
     * Find similar cars based on brand, body type, and price range
     */
    public function findSimilarCars(UsedCars $car, int $limit = 6): Collection
    {
        $priceMin = $car->asking_price * 0.7; // 30% lower
        $priceMax = $car->asking_price * 1.3; // 30% higher

        return $this->model->with(['bodyType', 'brandRelation', 'images'])
            ->published()
            ->where('id', '!=', $car->id)
            ->where(function ($query) use ($car, $priceMin, $priceMax) {
                // Same brand OR same body type with similar price
                $query->where('brand_id', $car->brand_id)
                      ->orWhere(function ($subQuery) use ($car, $priceMin, $priceMax) {
                          $subQuery->where('body_type_id', $car->body_type_id)
                                   ->whereBetween('asking_price', [$priceMin, $priceMax]);
                      });
            })
            ->orderByRaw('
                CASE 
                    WHEN brand_id = ? THEN 1
                    WHEN body_type_id = ? THEN 2
                    ELSE 3
                END ASC, asking_price ASC
            ', [$car->brand_id, $car->body_type_id])
            ->limit($limit)
            ->get();
    }

    /**
     * Get featured cars
     */
    public function getFeaturedCars(int $limit = 8): Collection
    {
        return $this->getBaseQuery()
            ->where('is_featured', true)
            ->orderBy('featured_until', 'desc')
            ->orderBy('created_at', 'desc')
            ->limit($limit)
            ->get();
    }

    /**
     * Get latest cars
     */
    public function getLatestCars(int $limit = 8): Collection
    {
        return $this->getBaseQuery()
            ->orderBy('created_at', 'desc')
            ->limit($limit)
            ->get();
    }

    /**
     * Search cars by keyword (full-text search)
     */
    public function searchByKeyword(string $keyword): Builder
    {
        return $this->getBaseQuery()
            ->where(function ($query) use ($keyword) {
                $query->whereRaw('MATCH(model, variant) AGAINST(? IN BOOLEAN MODE)', [$keyword])
                      ->orWhere('brand', 'LIKE', "%{$keyword}%")
                      ->orWhere('model', 'LIKE', "%{$keyword}%")
                      ->orWhere('variant', 'LIKE', "%{$keyword}%")
                      ->orWhere('registration_number', 'LIKE', "%{$keyword}%");
            });
    }

    /**
     * Statistics methods
     */
    public function getTotalCars(): int
    {
        return $this->model->count();
    }

    public function getPublishedCars(): int
    {
        return $this->model->published()->count();
    }

    public function getAveragePrice(): float
    {
        return $this->model->published()->avg('asking_price') ?? 0;
    }

    public function getCarsByBrand(): Collection
    {
        return $this->model->published()
            ->select('brand', DB::raw('COUNT(*) as count'))
            ->groupBy('brand')
            ->orderBy('count', 'desc')
            ->get();
    }

    public function getCarsByBodyType(): Collection
    {
        return $this->model->published()
            ->join('body_types', 'used_cars.body_type_id', '=', 'body_types.id')
            ->select('body_types.type', DB::raw('COUNT(*) as count'))
            ->groupBy('body_types.type')
            ->orderBy('count', 'desc')
            ->get();
    }

    public function getCarsByFuelType(): Collection
    {
        return $this->model->published()
            ->whereNotNull('fuel_type')
            ->select('fuel_type', DB::raw('COUNT(*) as count'))
            ->groupBy('fuel_type')
            ->orderBy('count', 'desc')
            ->get();
    }

    public function getRecentInquiries(int $limit = 10): Collection
    {
        // This would require an inquiries table - placeholder for now
        return collect([]);
    }

    /**
     * Admin-specific queries
     */
    public function getCarsByStatus(): Collection
    {
        return $this->model->select('status', DB::raw('COUNT(*) as count'))
            ->groupBy('status')
            ->get();
    }

    public function getRecentlyAdded(int $days = 7, int $limit = 10): Collection
    {
        return $this->model->with(['bodyType', 'brandRelation'])
            ->where('created_at', '>=', now()->subDays($days))
            ->orderBy('created_at', 'desc')
            ->limit($limit)
            ->get();
    }

    public function getMostViewed(int $limit = 10): Collection
    {
        return $this->getBaseQuery()
            ->orderBy('view_count', 'desc')
            ->limit($limit)
            ->get();
    }

    public function getCarsNearExpiry(int $days = 30): Collection
    {
        return $this->model->with(['bodyType', 'brandRelation'])
            ->where('featured_until', '<=', now()->addDays($days))
            ->where('featured_until', '>', now())
            ->orderBy('featured_until', 'asc')
            ->get();
    }

    /**
     * Price analysis methods
     */
    public function getPriceStatsByBrandAndModel(int $brandId, string $model): array
    {
        $stats = $this->model->published()
            ->where('brand_id', $brandId)
            ->where('model', $model)
            ->selectRaw('
                MIN(asking_price) as min_price,
                MAX(asking_price) as max_price,
                AVG(asking_price) as avg_price,
                COUNT(*) as total_listings
            ')
            ->first();

        return [
            'min_price' => $stats->min_price ?? 0,
            'max_price' => $stats->max_price ?? 0,
            'avg_price' => $stats->avg_price ?? 0,
            'total_listings' => $stats->total_listings ?? 0,
        ];
    }

    public function getPriceHistoryTrend(int $brandId, string $model, int $months = 6): Collection
    {
        return $this->model->published()
            ->where('brand_id', $brandId)
            ->where('model', $model)
            ->where('created_at', '>=', now()->subMonths($months))
            ->selectRaw('
                DATE_FORMAT(created_at, "%Y-%m") as month,
                AVG(asking_price) as avg_price,
                COUNT(*) as listings_count
            ')
            ->groupBy('month')
            ->orderBy('month', 'desc')
            ->get();
    }
}