<?php

namespace App\Http\Controllers\API\V1;

use App\Http\Controllers\Controller;
use App\Models\NewCars;
use App\Models\Brand;
use App\Models\BodyType;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use App\Http\Resources\OptimizedCarResource;
use App\Http\Resources\OptimizedCarDetailResource;

class OptimizedCarController extends Controller
{
    const CACHE_TTL = 3600; // 1 hour
    const CACHE_TAGS = ['cars', 'brands', 'body_types'];

    /**
     * Get optimized home page data with aggressive caching
     */
    public function getHomeData(): JsonResponse
    {
        $data = Cache::tags(self::CACHE_TAGS)->remember('optimized_home_data_v3', self::CACHE_TTL, function () {
            return [
                'featured_cars' => $this->getFeaturedCars(),
                'latest_cars' => $this->getLatestCars(),
                'popular_cars' => $this->getPopularCars(),
                'electric_cars' => $this->getElectricCars(),
                'brands' => $this->getBrandsWithCounts(),
                'body_types' => $this->getBodyTypesWithCounts(),
                'stats' => $this->getStatistics(),
            ];
        });

        return response()->json($data);
    }

    /**
     * Get optimized car listings with efficient filtering and pagination
     */
    public function getCars(Request $request): JsonResponse
    {
        $cacheKey = 'cars_' . md5(serialize($request->all()));
        
        $data = Cache::tags(['cars'])->remember($cacheKey, 1800, function () use ($request) {
            $query = $this->buildOptimizedQuery($request);
            
            $cars = $query->paginate(
                $request->get('per_page', 12),
                ['id', 'brand_id', 'model', 'slug', 'manufacture_year', 'car_type', 'body_type_id', 'is_featured', 'popularity_score']
            );

            return [
                'data' => OptimizedCarResource::collection($cars->items()),
                'meta' => [
                    'current_page' => $cars->currentPage(),
                    'last_page' => $cars->lastPage(),
                    'per_page' => $cars->perPage(),
                    'total' => $cars->total(),
                    'from' => $cars->firstItem(),
                    'to' => $cars->lastItem(),
                ],
                'filters' => $this->getAppliedFilters($request),
            ];
        });

        return response()->json($data);
    }

    /**
     * Get car details with optimized relationships
     */
    public function getCarDetails(string $brand, string $model): JsonResponse
    {
        $slug = "{$brand}-{$model}";
        $cacheKey = "car_details_{$slug}_v3";
        
        $data = Cache::tags(['cars'])->remember($cacheKey, self::CACHE_TTL, function () use ($slug) {
            $car = NewCars::with([
                'brandRelation:id,name,logo_path',
                'bodyType:id,type',
                'images:id,car_id,url,type,is_primary',
                'carVarients:id,car_id,varient_name,price,is_available_in_nepal',
                'carVarients.powertrain:id,fuel_type',
                'carContents:id,car_id,type,title,content,display_order'
            ])->where('slug', $slug)->firstOrFail();

            return new OptimizedCarDetailResource($car);
        });

        return response()->json($data);
    }

    /**
     * Get filter options for frontend
     */
    public function getFilterOptions(): JsonResponse
    {
        $data = Cache::tags(self::CACHE_TAGS)->remember('filter_options_v3', self::CACHE_TTL, function () {
            return [
                'brands' => Brand::active()
                    ->withCount('cars')
                    ->orderByName()
                    ->get(['id', 'name', 'cars_count']),
                'body_types' => BodyType::withCount(['cars' => function ($query) {
                        $query->whereNotNull('brand_id');
                    }])
                    ->having('cars_count', '>', 0)
                    ->orderBy('type')
                    ->get(['id', 'type', 'cars_count']),
                'fuel_types' => $this->getFuelTypesWithCounts(),
                'price_ranges' => $this->getPriceRanges(),
                'years' => $this->getManufactureYears(),
            ];
        });

        return response()->json($data);
    }

    /**
     * Get car comparison data
     */
    public function compareCars(Request $request): JsonResponse
    {
        $request->validate([
            'cars' => 'required|array|min:2|max:4',
            'cars.*' => 'required|string'
        ]);

        $slugs = $request->cars;
        $cacheKey = 'car_comparison_' . md5(implode(',', $slugs));
        
        $data = Cache::tags(['cars'])->remember($cacheKey, self::CACHE_TTL, function () use ($slugs) {
            $cars = NewCars::with([
                'brandRelation:id,name',
                'bodyType:id,type',
                'carVarients:id,car_id,varient_name,price',
                'carVarients.CarChassisSpec:id,variant_id,engine_displacement,power,torque',
                'carVarients.CarDimension:id,variant_id,length,width,height,wheelbase'
            ])->whereIn('slug', $slugs)->get();

            return OptimizedCarDetailResource::collection($cars);
        });

        return response()->json(['cars' => $data]);
    }

    /**
     * Search cars with optimized text search
     */
    public function searchCars(Request $request): JsonResponse
    {
        $request->validate([
            'q' => 'required|string|min:2|max:100'
        ]);

        $searchTerm = $request->q;
        $cacheKey = 'car_search_' . md5($searchTerm);
        
        $data = Cache::tags(['cars'])->remember($cacheKey, 900, function () use ($searchTerm) {
            return NewCars::with(['brandRelation:id,name', 'bodyType:id,type'])
                ->where(function ($query) use ($searchTerm) {
                    $query->where('model', 'LIKE', "%{$searchTerm}%")
                          ->orWhereHas('brandRelation', function ($q) use ($searchTerm) {
                              $q->where('name', 'LIKE', "%{$searchTerm}%");
                          });
                })
                ->select(['id', 'brand_id', 'model', 'slug', 'car_type', 'body_type_id'])
                ->limit(20)
                ->get()
                ->map(function ($car) {
                    return [
                        'id' => $car->id,
                        'brand' => $car->brandRelation?->name ?? 'Unknown Brand',
                        'model' => $car->model,
                        'slug' => $car->slug,
                        'type' => $car->car_type,
                        'body_type' => $car->bodyType?->type,
                        'display_name' => ($car->brandRelation?->name ?? 'Unknown Brand') . ' ' . $car->model,
                    ];
                });
        });

        return response()->json(['results' => $data]);
    }

    // Private helper methods
    private function buildOptimizedQuery(Request $request)
    {
        $query = NewCars::with(['brandRelation:id,name', 'bodyType:id,type'])
            ->select(['id', 'brand_id', 'model', 'slug', 'manufacture_year', 'car_type', 'body_type_id', 'is_featured', 'popularity_score']);

        // Apply filters efficiently
        if ($request->filled('brand_id')) {
            $query->where('brand_id', $request->brand_id);
        }

        if ($request->filled('body_type_id')) {
            $query->where('body_type_id', $request->body_type_id);
        }

        if ($request->filled('car_type')) {
            $query->where('car_type', $request->car_type);
        }

        if ($request->filled('year')) {
            $query->where('manufacture_year', $request->year);
        }

        if ($request->filled('featured')) {
            $query->where('is_featured', true);
        }

        // Price filtering with subquery for better performance
        if ($request->filled('min_price') || $request->filled('max_price')) {
            $query->whereExists(function ($subquery) use ($request) {
                $subquery->select(DB::raw(1))
                    ->from('car_variants')
                    ->whereRaw('car_variants.car_id = new_cars.id');
                
                if ($request->filled('min_price')) {
                    $subquery->where('price', '>=', $request->min_price);
                }
                if ($request->filled('max_price')) {
                    $subquery->where('price', '<=', $request->max_price);
                }
            });
        }

        // Sorting
        switch ($request->get('sort', 'popularity')) {
            case 'price_asc':
                $query->join('car_variants', 'new_cars.id', '=', 'car_variants.car_id')
                      ->orderBy('car_variants.price', 'asc')
                      ->groupBy('new_cars.id');
                break;
            case 'price_desc':
                $query->join('car_variants', 'new_cars.id', '=', 'car_variants.car_id')
                      ->orderBy('car_variants.price', 'desc')
                      ->groupBy('new_cars.id');
                break;
            case 'year_desc':
                $query->orderBy('manufacture_year', 'desc');
                break;
            case 'name_asc':
                $query->orderBy('model', 'asc');
                break;
            default:
                $query->orderByDesc('popularity_score')
                      ->orderByDesc('created_at');
        }

        return $query;
    }

    private function getFeaturedCars()
    {
        return NewCars::with(['brandRelation:id,name', 'bodyType:id,type', 'primaryImages:id,car_id,url,is_primary'])
            ->where('is_featured', true)
            ->select(['id', 'brand_id', 'model', 'slug', 'car_type', 'body_type_id'])
            ->limit(8)
            ->get()
            ->map(fn($car) => [
                'id' => $car->id,
                'brand' => $car->brandRelation?->name ?? 'Unknown Brand',
                'model' => $car->model,
                'slug' => $car->slug,
                'type' => $car->car_type,
                'body_type' => $car->bodyType?->type,
                'image_path' => $car->primaryImages->first() ? asset('storage/' . $car->primaryImages->first()->url) : null,
            ]);
    }

    private function getLatestCars()
    {
        return NewCars::with(['brandRelation:id,name', 'bodyType:id,type', 'primaryImages:id,car_id,url,is_primary'])
            ->select(['id', 'brand_id', 'model', 'slug', 'car_type', 'body_type_id', 'created_at'])
            ->orderBy('created_at', 'desc')
            ->limit(8)
            ->get()
            ->map(fn($car) => [
                'id' => $car->id,
                'brand' => $car->brandRelation?->name ?? 'Unknown Brand',
                'model' => $car->model,
                'slug' => $car->slug,
                'type' => $car->car_type,
                'body_type' => $car->bodyType?->type,
                'image_path' => $car->primaryImages->first() ? asset('storage/' . $car->primaryImages->first()->url) : null,
            ]);
    }

    private function getPopularCars()
    {
        return NewCars::with(['brandRelation:id,name', 'bodyType:id,type', 'primaryImages:id,car_id,url,is_primary'])
            ->select(['id', 'brand_id', 'model', 'slug', 'car_type', 'body_type_id', 'popularity_score'])
            ->orderByDesc('popularity_score')
            ->limit(8)
            ->get()
            ->map(fn($car) => [
                'id' => $car->id,
                'brand' => $car->brandRelation?->name ?? 'Unknown Brand',
                'model' => $car->model,
                'slug' => $car->slug,
                'type' => $car->car_type,
                'body_type' => $car->bodyType?->type,
                'image_path' => $car->primaryImages->first() ? asset('storage/' . $car->primaryImages->first()->url) : null,
            ]);
    }

    private function getElectricCars()
    {
        return NewCars::with(['brandRelation:id,name', 'bodyType:id,type', 'primaryImages:id,car_id,url,is_primary'])
            ->where('car_type', 'Electric')
            ->select(['id', 'brand_id', 'model', 'slug', 'car_type', 'body_type_id'])
            ->limit(8)
            ->get()
            ->map(fn($car) => [
                'id' => $car->id,
                'brand' => $car->brandRelation?->name ?? 'Unknown Brand',
                'model' => $car->model,
                'slug' => $car->slug,
                'type' => $car->car_type,
                'body_type' => $car->bodyType?->type,
                'image_path' => $car->primaryImages->first() ? asset('storage/' . $car->primaryImages->first()->url) : null,
            ]);
    }

    private function getBrandsWithCounts()
    {
        return Brand::withCount('cars')
            ->having('cars_count', '>', 0)
            ->orderByName()
            ->get(['id', 'name', 'cars_count']);
    }

    private function getBodyTypesWithCounts()
    {
        return BodyType::withCount('cars')
            ->having('cars_count', '>', 0)
            ->orderBy('type')
            ->get(['id', 'type', 'cars_count']);
    }

    private function getStatistics()
    {
        return [
            'total_cars' => NewCars::count(),
            'total_brands' => Brand::whereHas('cars')->count(),
            'total_electric' => NewCars::where('car_type', 'Electric')->count(),
            'total_hybrid' => NewCars::where('car_type', 'Hybrid')->count(),
        ];
    }

    private function getFuelTypesWithCounts()
    {
        return DB::table('car_variants')
            ->join('powertrains', 'car_variants.powertrain_id', '=', 'powertrains.id')
            ->select('powertrains.fuel_type', DB::raw('count(*) as count'))
            ->groupBy('powertrains.fuel_type')
            ->orderBy('count', 'desc')
            ->get();
    }

    private function getPriceRanges()
    {
        $minPrice = DB::table('car_variants')->min('price');
        $maxPrice = DB::table('car_variants')->max('price');
        
        return [
            'min' => $minPrice,
            'max' => $maxPrice,
            'ranges' => [
                ['label' => 'Under 5 Lakh', 'min' => 0, 'max' => 500000],
                ['label' => '5 - 10 Lakh', 'min' => 500000, 'max' => 1000000],
                ['label' => '10 - 20 Lakh', 'min' => 1000000, 'max' => 2000000],
                ['label' => '20 - 50 Lakh', 'min' => 2000000, 'max' => 5000000],
                ['label' => 'Above 50 Lakh', 'min' => 5000000, 'max' => $maxPrice],
            ]
        ];
    }

    private function getManufactureYears()
    {
        return NewCars::distinct()
            ->orderByDesc('manufacture_year')
            ->pluck('manufacture_year')
            ->filter()
            ->values();
    }

    private function getAppliedFilters(Request $request)
    {
        $filters = [];
        
        if ($request->filled('brand_id')) {
            $brand = Brand::find($request->brand_id);
            $filters['brand'] = $brand?->name;
        }
        
        if ($request->filled('body_type_id')) {
            $bodyType = BodyType::find($request->body_type_id);
            $filters['body_type'] = $bodyType?->type;
        }
        
        if ($request->filled('car_type')) {
            $filters['car_type'] = $request->car_type;
        }
        
        if ($request->filled('year')) {
            $filters['year'] = $request->year;
        }
        
        if ($request->filled('min_price') || $request->filled('max_price')) {
            $filters['price_range'] = [
                'min' => $request->min_price,
                'max' => $request->max_price
            ];
        }
        
        return $filters;
    }
}