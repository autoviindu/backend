<?php

namespace App\Repositories;

use App\Models\NewCars;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

class CarRepository extends BaseRepository
{
    public function __construct(NewCars $model)
    {
        parent::__construct($model);
    }

    /**
     * Get cars with all relationships for detailed view
     */
    public function getCarWithDetails(int $id): ?NewCars
    {
        return $this->query
            ->with([
                'bodyType',
                'brandRelation',
                'carVarients.powertrain',
                'carVarients.CarChassisSpec',
                'carVarients.CarComfortConvenience',
                'carVarients.CarDimension',
                'carVarients.CarExteriorInterior',
                'carVarients.CarSafetyFeature',
                'carVarients.CarTechnologyInfotainment',
                'carVarients.AdasFeature',
                'carVarients.CarColors.images',
                'carVarients.CarPremiumFeatureValue.premiumFeature',
                'carVarients.IceEngineAndPerformance',
                'carVarients.IceFuelAndEmission',
                'carVarients.IceTransmissionAndDrivetrain',
                'carVarients.ElectricMotorPerformance',
                'carVarients.ElectricBatteryRange',
                'carVarients.HybridEngineMotorPerformance',
                'carVarients.HybridBatteryRange',
                'images'
            ])
            ->find($id);
    }

    /**
     * Get cars for listing with minimal relationships
     */
    public function getCarsForListing(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $this->query
            ->with(['bodyType', 'brandRelation', 'images' => function ($query) {
                $query->where('type', 'exterior')->orWhere('is_primary', true);
            }])
            ->where('status', 'published');

        // Apply filters
        $this->applyListingFilters($filters);

        // Default ordering by popularity and creation date
        $this->query->orderBy('popularity_score', 'desc')
                    ->orderBy('created_at', 'desc');

        $result = $this->query->paginate($perPage);
        $this->resetQuery();
        return $result;
    }

    /**
     * Get featured cars
     */
    public function getFeaturedCars(int $limit = 6): Collection
    {
        return $this->query
            ->with(['bodyType', 'brandRelation', 'images' => function ($query) {
                $query->where('type', 'exterior')->orWhere('is_primary', true);
            }])
            ->where('status', 'published')
            ->where('is_featured', true)
            ->orderBy('popularity_score', 'desc')
            ->limit($limit)
            ->get();
    }

    /**
     * Get cars by body type for homepage
     */
    public function getCarsByBodyType(): array
    {
        $cars = $this->query
            ->with(['bodyType', 'brandRelation', 'images' => function ($query) {
                $query->where('type', 'exterior')->orWhere('is_primary', true);
            }])
            ->where('status', 'published')
            ->orderBy('popularity_score', 'desc')
            ->get();

        $this->resetQuery();

        return $cars->groupBy('bodyType.type')->map(function ($cars) {
            return $cars->take(4); // Limit to 4 cars per body type for homepage
        })->toArray();
    }

    /**
     * Get upcoming cars
     */
    public function getUpcomingCars(int $limit = 6): Collection
    {
        return $this->query
            ->with(['bodyType', 'brandRelation', 'images'])
            ->where('status', 'published')
            ->where('is_upcoming', true)
            ->where('launch_date', '>=', now())
            ->orderBy('launch_date', 'asc')
            ->limit($limit)
            ->get();
    }

    /**
     * Get latest cars
     */
    public function getLatestCars(int $limit = 6): Collection
    {
        return $this->query
            ->with(['bodyType', 'brandRelation', 'images' => function ($query) {
                $query->where('type', 'exterior')->orWhere('is_primary', true);
            }])
            ->where('status', 'published')
            ->where('is_upcoming', false)
            ->orderBy('created_at', 'desc')
            ->limit($limit)
            ->get();
    }

    /**
     * Search cars with advanced filters
     */
    public function searchCars(string $term, array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $this->query
            ->with(['bodyType', 'brandRelation', 'images' => function ($query) {
                $query->where('type', 'exterior')->orWhere('is_primary', true);
            }])
            ->where('status', 'published');

        // Apply search
        if ($term) {
            $this->query->where(function ($query) use ($term) {
                $query->where('model', 'LIKE', "%{$term}%")
                      ->orWhere('brand', 'LIKE', "%{$term}%")
                      ->orWhere('descriptions', 'LIKE', "%{$term}%")
                      ->orWhereHas('brandRelation', function ($q) use ($term) {
                          $q->where('name', 'LIKE', "%{$term}%");
                      });
            });
        }

        // Apply filters
        $this->applyListingFilters($filters);

        $result = $this->query
            ->orderBy('popularity_score', 'desc')
            ->orderBy('created_at', 'desc')
            ->paginate($perPage);

        $this->resetQuery();
        return $result;
    }

    /**
     * Get cars for blog association
     */
    public function getCarsForBlog(): Collection
    {
        return $this->query
            ->select(['id', 'model', 'brand', 'brand_id'])
            ->with('brandRelation:id,name')
            ->where('status', 'published')
            ->orderBy('model')
            ->get();
    }

    /**
     * Apply listing filters
     */
    protected function applyListingFilters(array $filters): void
    {
        foreach ($filters as $key => $value) {
            if ($value === null || $value === '') {
                continue;
            }

            switch ($key) {
                case 'brand_id':
                case 'brand':
                    if (is_numeric($value)) {
                        $this->query->where('brand_id', $value);
                    } else {
                        $this->query->where('brand', 'LIKE', "%{$value}%");
                    }
                    break;

                case 'body_type_id':
                case 'body_type':
                    if (is_numeric($value)) {
                        $this->query->where('body_type_id', $value);
                    } else {
                        $this->query->whereHas('bodyType', function ($q) use ($value) {
                            $q->where('type', 'LIKE', "%{$value}%");
                        });
                    }
                    break;

                case 'car_type':
                    $this->query->where('car_type', $value);
                    break;

                case 'fuel_type':
                    $this->query->whereHas('carVarients.powertrain', function ($q) use ($value) {
                        $q->where('fuel_type', $value);
                    });
                    break;

                case 'price_min':
                    $this->query->whereHas('carVarients', function ($q) use ($value) {
                        $q->where('price', '>=', $value);
                    });
                    break;

                case 'price_max':
                    $this->query->whereHas('carVarients', function ($q) use ($value) {
                        $q->where('price', '<=', $value);
                    });
                    break;

                case 'year_min':
                    $this->query->where('manufacture_year', '>=', $value);
                    break;

                case 'year_max':
                    $this->query->where('manufacture_year', '<=', $value);
                    break;

                case 'is_featured':
                    $this->query->where('is_featured', (bool) $value);
                    break;

                case 'is_upcoming':
                    $this->query->where('is_upcoming', (bool) $value);
                    break;

                default:
                    // Apply generic filter
                    $this->query->where($key, $value);
                    break;
            }
        }
    }

    /**
     * Get cars count by filters for admin dashboard
     */
    public function getCarStats(): array
    {
        $stats = [
            'total' => $this->model->count(),
            'published' => $this->model->where('status', 'published')->count(),
            'draft' => $this->model->where('status', 'draft')->count(),
            'featured' => $this->model->where('is_featured', true)->count(),
            'upcoming' => $this->model->where('is_upcoming', true)->count(),
        ];

        // Car type breakdown
        $carTypes = $this->model->selectRaw('car_type, COUNT(*) as count')
            ->groupBy('car_type')
            ->pluck('count', 'car_type')
            ->toArray();

        $stats['by_type'] = $carTypes;

        return $stats;
    }
}