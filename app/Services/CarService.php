<?php

namespace App\Services;

use App\Models\NewCars;
use App\Repositories\CarRepository;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class CarService extends BaseService
{
    protected CarRepository $carRepository;
    protected int $cacheTime = 1800; // 30 minutes

    public function __construct(CarRepository $carRepository)
    {
        parent::__construct($carRepository);
        $this->carRepository = $carRepository;
    }

    /**
     * Get car with all details for single car page
     */
    public function getCarDetails(int $id): ?NewCars
    {
        return Cache::remember(
            "car.details.{$id}",
            $this->cacheTime,
            fn() => $this->carRepository->getCarWithDetails($id)
        );
    }

    /**
     * Get cars for listing with filters
     */
    public function getCarsListing(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        return $this->carRepository->getCarsForListing($filters, $perPage);
    }

    /**
     * Get featured cars for homepage
     */
    public function getFeaturedCars(int $limit = 6): Collection
    {
        return Cache::remember(
            "cars.featured.{$limit}",
            $this->cacheTime,
            fn() => $this->carRepository->getFeaturedCars($limit)
        );
    }

    /**
     * Get cars grouped by body type for homepage
     */
    public function getCarsByBodyType(): array
    {
        return Cache::remember(
            'cars.by_body_type',
            $this->cacheTime,
            fn() => $this->carRepository->getCarsByBodyType()
        );
    }

    /**
     * Get upcoming cars
     */
    public function getUpcomingCars(int $limit = 6): Collection
    {
        return Cache::remember(
            "cars.upcoming.{$limit}",
            $this->cacheTime,
            fn() => $this->carRepository->getUpcomingCars($limit)
        );
    }

    /**
     * Get latest cars
     */
    public function getLatestCars(int $limit = 6): Collection
    {
        return Cache::remember(
            "cars.latest.{$limit}",
            $this->cacheTime,
            fn() => $this->carRepository->getLatestCars($limit)
        );
    }

    /**
     * Search cars with filters
     */
    public function searchCars(string $term, array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        return $this->carRepository->searchCars($term, $filters, $perPage);
    }

    /**
     * Get cars for blog association
     */
    public function getCarsForBlog(): Collection
    {
        return Cache::remember(
            'cars.for_blog',
            $this->cacheTime * 2, // Cache longer as this doesn't change often
            fn() => $this->carRepository->getCarsForBlog()
        );
    }

    /**
     * Generate unique slug for car
     */
    protected function generateUniqueSlug(string $model, string $brand = ''): string
    {
        $baseSlug = Str::slug("{$brand} {$model}");
        $slug = $baseSlug;
        $counter = 1;
        
        while ($this->carRepository->exists(['slug' => $slug])) {
            $slug = "{$baseSlug}-{$counter}";
            $counter++;
        }
        
        return $slug;
    }

    /**
     * Get car statistics for dashboard
     */
    public function getCarStats(): array
    {
        return Cache::remember(
            'cars.stats',
            300, // 5 minutes cache for stats
            fn() => $this->carRepository->getCarStats()
        );
    }

    /**
     * Clear additional cache when car is modified
     */
    protected function clearAdditionalCache(?int $id = null): void
    {
        // Clear homepage caches
        Cache::forget('cars.featured.6');
        Cache::forget('cars.by_body_type');
        Cache::forget('cars.upcoming.6');
        Cache::forget('cars.latest.6');
        Cache::forget('cars.for_blog');
        Cache::forget('cars.stats');
        
        if ($id) {
            Cache::forget("car.details.{$id}");
        }
        
        // Clear any other related caches
        Cache::tags(['cars', 'homepage'])->flush();
    }

    /**
     * Perform bulk actions on cars
     */
    protected function performBulkAction(string $action, array $ids): void
    {
        switch ($action) {
            case 'publish':
                NewCars::whereIn('id', $ids)->update(['status' => 'published']);
                break;
                
            case 'unpublish':
                NewCars::whereIn('id', $ids)->update(['status' => 'draft']);
                break;
                
            case 'feature':
                NewCars::whereIn('id', $ids)->update(['is_featured' => true]);
                break;
                
            case 'unfeature':
                NewCars::whereIn('id', $ids)->update(['is_featured' => false]);
                break;
                
            default:
                parent::performBulkAction($action, $ids);
                break;
        }
    }
}