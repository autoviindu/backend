<?php

namespace App\Services\UsedCar;

use App\Models\UsedCars;
use App\Repositories\UsedCarRepository;
use App\Services\UsedCar\Filters\UsedCarFilterService;
use App\Services\UsedCar\Pricing\PricingAnalysisService;
use App\Services\CacheConfigService;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

/**
 * Main Used Car Service - Orchestrates all used car operations
 * Following Domain-Driven Design principles
 */
class UsedCarService
{
    public function __construct(
        private UsedCarRepository $repository,
        private UsedCarFilterService $filterService,
        private PricingAnalysisService $pricingService,
        private UsedCarTransformerService $transformerService
    ) {}

    /**
     * Get paginated list of used cars with filters
     */
    public function getFilteredCars(array $filters = [], int $perPage = 12): LengthAwarePaginator
    {
        // Build cache key based on filters
        $cacheKey = $this->buildCacheKey('used_cars_list', $filters, $perPage);
        $cacheDuration = CacheConfigService::getDuration('used_car_listings');

        return Cache::remember($cacheKey, $cacheDuration, function () use ($filters, $perPage) {
            // Apply filters through dedicated filter service
            $query = $this->filterService->applyFilters($this->repository->getBaseQuery(), $filters);
            
            // Get paginated results
            $cars = $query->paginate($perPage);
            
            // Transform data for API response
            $cars->getCollection()->transform(function ($car) {
                return $this->transformerService->transformForListing($car);
            });

            return $cars;
        });
    }

    /**
     * Get single used car by slug with related data
     */
    public function getCarBySlug(string $slug): ?array
    {
        $cacheKey = CacheConfigService::getVersionedKey("used_car_{$slug}", 1);
        $cacheDuration = CacheConfigService::getDuration('single_car');

        return Cache::remember($cacheKey, $cacheDuration, function () use ($slug) {
            $car = $this->repository->findBySlugWithRelations($slug);
            
            if (!$car) {
                return null;
            }

            // Increment view count asynchronously
            dispatch(function () use ($car) {
                $car->incrementViewCount();
            })->afterResponse();

            // Get market analysis
            $marketAnalysis = $this->pricingService->getMarketAnalysis($car);
            
            // Transform for detailed view
            $transformedCar = $this->transformerService->transformForDetails($car);
            
            // Add market analysis
            $transformedCar['market_analysis'] = $marketAnalysis;
            
            return $transformedCar;
        });
    }

    /**
     * Get similar cars based on current car
     */
    public function getSimilarCars(UsedCars $car, int $limit = 6): Collection
    {
        $cacheKey = $this->buildCacheKey('similar_cars', [
            'car_id' => $car->id,
            'brand_id' => $car->brand_id,
            'body_type_id' => $car->body_type_id,
            'price_range' => $this->getPriceRange($car->asking_price)
        ], $limit);

        return Cache::remember($cacheKey, 3600, function () use ($car, $limit) {
            $similarCars = $this->repository->findSimilarCars($car, $limit);
            
            return $similarCars->map(function ($similarCar) {
                return $this->transformerService->transformForCard($similarCar);
            });
        });
    }

    /**
     * Get filter options for frontend
     */
    public function getFilterOptions(): array
    {
        $cacheKey = CacheConfigService::getVersionedKey('used_car_filters_v2', 1);
        $cacheDuration = CacheConfigService::getDuration('filter_options');

        return Cache::remember($cacheKey, $cacheDuration, function () {
            return $this->filterService->getFilterOptions();
        });
    }

    /**
     * Get featured cars
     */
    public function getFeaturedCars(int $limit = 8): Collection
    {
        $cacheKey = $this->buildCacheKey('featured_cars', [], $limit);
        
        return Cache::remember($cacheKey, 1800, function () use ($limit) {
            $featuredCars = $this->repository->getFeaturedCars($limit);
            
            return $featuredCars->map(function ($car) {
                return $this->transformerService->transformForCard($car);
            });
        });
    }

    /**
     * Get latest cars
     */
    public function getLatestCars(int $limit = 8): Collection
    {
        $cacheKey = $this->buildCacheKey('latest_cars', [], $limit);
        
        return Cache::remember($cacheKey, 1800, function () use ($limit) {
            $latestCars = $this->repository->getLatestCars($limit);
            
            return $latestCars->map(function ($car) {
                return $this->transformerService->transformForCard($car);
            });
        });
    }

    /**
     * Search cars by keyword
     */
    public function searchCars(string $keyword, array $filters = [], int $perPage = 12): LengthAwarePaginator
    {
        $cacheKey = $this->buildCacheKey('search_cars', array_merge($filters, ['keyword' => $keyword]), $perPage);
        
        return Cache::remember($cacheKey, 1800, function () use ($keyword, $filters, $perPage) {
            $query = $this->repository->searchByKeyword($keyword);
            $query = $this->filterService->applyFilters($query, $filters);
            
            $cars = $query->paginate($perPage);
            
            $cars->getCollection()->transform(function ($car) {
                return $this->transformerService->transformForListing($car);
            });

            return $cars;
        });
    }

    /**
     * Get statistics for dashboard/admin
     */
    public function getStatistics(): array
    {
        return Cache::remember('used_car_stats', 3600, function () {
            return [
                'total_cars' => $this->repository->getTotalCars(),
                'published_cars' => $this->repository->getPublishedCars(),
                'average_price' => $this->repository->getAveragePrice(),
                'cars_by_brand' => $this->repository->getCarsByBrand(),
                'cars_by_body_type' => $this->repository->getCarsByBodyType(),
                'cars_by_fuel_type' => $this->repository->getCarsByFuelType(),
                'recent_inquiries' => $this->repository->getRecentInquiries(),
            ];
        });
    }

    /**
     * Private helper methods
     */
    private function buildCacheKey(string $prefix, array $params, int $perPage = null): string
    {
        $keyData = array_merge($params, ['per_page' => $perPage]);
        $keyString = $prefix . '_' . md5(serialize($keyData));
        
        return CacheConfigService::getVersionedKey($keyString, 1);
    }

    private function getPriceRange(float $price): string
    {
        if ($price < 500000) return 'under_5l';
        if ($price < 1000000) return '5l_10l';
        if ($price < 2000000) return '10l_20l';
        if ($price < 5000000) return '20l_50l';
        return 'above_50l';
    }
}