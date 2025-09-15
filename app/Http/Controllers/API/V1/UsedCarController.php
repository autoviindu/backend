<?php

namespace App\Http\Controllers\API\V1;

use App\Http\Controllers\Controller;
use App\Models\UsedCars;
use App\Models\BodyType;
use App\Models\Brand;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\DB;
use App\Services\CacheConfigService;
use App\Services\UsedCar\Filters\UsedCarFilterService;
use App\Services\UsedCar\UsedCarTransformerService;

class UsedCarController extends Controller
{
    protected UsedCarFilterService $filterService;
    protected UsedCarTransformerService $transformerService;

    public function __construct(
        UsedCarFilterService $filterService,
        UsedCarTransformerService $transformerService
    ) {
        $this->filterService = $filterService;
        $this->transformerService = $transformerService;
    }

    public function index(Request $request): JsonResponse
    {
        // Build base query with optimized relationships
        $query = UsedCars::select([
                'id', 'slug', 'brand_id', 'body_type_id', 'model', 'variant', 
                'manufacture_year', 'asking_price', 'odometer_reading', 'fuel_type', 
                'transmission_type', 'registration_province', 'created_at', 'updated_at'
            ])
            ->with([
                'bodyType:id,type',
                'brandRelation:id,name',
                'primaryPhoto:id,used_car_id,file_path,sort_order',
                'photos:id,used_car_id,file_path,sort_order,is_primary'
            ])->published();

        // Apply all filters using the filter service
        $query = $this->filterService->applyFiltersFromRequest($query, $request);

        // Pagination
        $perPage = min($request->get('per_page', 12), 50);
        $page = $request->get('page', 1);
        $cars = $query->paginate($perPage, ['*'], 'page', $page);

        // Transform car data efficiently with consistent structure
        $formattedCars = $cars->getCollection()->map(function ($car) {
            return [
                'id' => $car->id,
                'slug' => $car->slug,
                'brand' => [
                    'id' => $car->brandRelation?->id,
                    'name' => $car->brandRelation?->name ?? 'Unknown Brand',
                    'logo_path' => $car->brandRelation?->logo_path,
                ],
                'model' => $car->model,
                'variant' => $car->variant,
                'manufacture_year' => $car->manufacture_year,
                'asking_price' => $car->asking_price,
                'formatted_price' => 'NPR ' . number_format($car->asking_price),
                'odometer_reading' => $car->odometer_reading,
                'mileage' => $car->odometer_reading,
                'fuel_type' => $car->fuel_type,
                'transmission_type' => $car->transmission_type,
                'registration_province' => $car->registration_province,
                'body_type' => [
                    'type' => $car->bodyType?->type ?? 'Unknown'
                ],
                'deal_quality' => 'Fair Deal', // Default value
                'age_in_years' => now()->year - $car->manufacture_year,
                'is_featured' => false, // Column doesn't exist, default to false
                'primary_image' => $this->getCarPrimaryImage($car),
                'primary_image_url' => $this->getCarPrimaryImage($car),
                'images' => $this->getCarImages($car),
                'image_url' => $this->getCarPrimaryImage($car),
                // Additional fields for frontend compatibility
                'location' => $car->registration_province,
                'province' => $car->registration_province,
                'odometerText' => $car->odometer_reading ? $car->odometer_reading . ' km' : '0 km',
                'ownersText' => ($car->number_of_owners ?? 1) . ' Owner' . (($car->number_of_owners ?? 1) > 1 ? 's' : ''),
                'owner_count' => $car->number_of_owners ?? 1,
                'owners' => $car->number_of_owners ?? 1,
                'price' => $car->asking_price,
                'year' => $car->manufacture_year,
                'negotiable' => $car->negotiable ?? true,
                'verified_seller' => false, // Default value
                'autoviindu_verified' => false, // Default value
                'test_drive_available' => false, // Default value
                'loan_available' => false, // Default value
                'exchange_offer' => false, // Default value
                'seller_type' => 'individual', // Default value
            ];
        });

        // Generate filter options with counts (if requested)
        $filterOptions = null;
        if ($request->get('include_counts', false)) {
            $filterOptions = $this->filterService->getFilterOptions();
        }

        $response = response()->json([
            'success' => true,
            'data' => $formattedCars->values(),
            'cars' => $formattedCars->values(), // Backward compatibility
            'pagination' => [
                'current_page' => $cars->currentPage(),
                'last_page' => $cars->lastPage(),
                'per_page' => $cars->perPage(),
                'total' => $cars->total(),
                'from' => $cars->firstItem(),
                'to' => $cars->lastItem(),
            ],
            'total' => $cars->total(),
            'page' => $cars->currentPage(),
            'totalPages' => $cars->lastPage(),
            'filters' => [
                'appliedCount' => $this->filterService->countAppliedFilters($request),
                'availableOptions' => $filterOptions,
            ],
        ]);

        // Add cache headers
        $headers = CacheConfigService::getResponseHeaders('used_cars_list');
        foreach ($headers as $key => $value) {
            $response->header($key, $value);
        }

        return $response;
    }

    public function show($slug): JsonResponse
    {
        // Load car with all comprehensive relationships
        $car = UsedCars::with([
            'bodyType:id,type,icon',
            'brandRelation:id,name,logo_path,description,country_of_origin',
            'photos' => fn($query) => $query->orderBy('sort_order'),
            'media' => fn($query) => $query->orderBy('sort_order'),
            'seller',
            'latestInspection',
            'activeWarranty',
            'features',
            'warranties',
            'inspections'
        ])
        ->where('slug', $slug)
        ->published()
        ->first();

        if (!$car) {
            return response()->json([
                'success' => false,
                'message' => 'Used car not found'
            ], 404);
        }

        // Increment view count
        $car->incrementViewCount();

        // Use comprehensive transformer service
        $formattedCar = $this->transformerService->transformForDetails($car);
        
        // Add missing fields for frontend compatibility
        $formattedCar['deal_quality'] = $car->deal_quality ?? 'Fair Deal';
        $formattedCar['age_in_years'] = $car->age_in_years ?? (now()->year - $car->manufacture_year);
        $formattedCar['formatted_price'] = $car->formatted_price ?? 'NPR ' . number_format($car->asking_price);
        $formattedCar['transmission'] = $car->transmission_type;
        $formattedCar['transmission_type'] = $car->transmission_type;
        $formattedCar['registration_number'] = $car->registration_number;
        $formattedCar['accident_free'] = (bool) $car->accident_free;
        $formattedCar['negotiable'] = (bool) ($car->negotiable ?? true);
        $formattedCar['number_of_owners'] = $car->number_of_owners ?? 1;
        $formattedCar['exterior_color'] = $car->exterior_color ?? 'Not specified';
        
        // Ensure media array is properly formatted for frontend
        if ($car->media && $car->media->isNotEmpty()) {
            $formattedCar['media'] = $car->media->map(function($media) {
                return [
                    'id' => $media->id,
                    'media_type' => $media->media_type,
                    'file_path' => $media->file_path,
                    'title' => $media->title,
                    'view_angle' => $media->view_angle,
                    'is_primary' => $media->is_primary,
                    'sort_order' => $media->sort_order,
                    'full_url' => $media->full_url,
                ];
            })->toArray();
        } else {
            $formattedCar['media'] = [];
        }
        
        // Ensure seller information is complete
        if ($formattedCar['seller']) {
            $formattedCar['seller']['display_name'] = $formattedCar['seller']['business_name'] ?: $formattedCar['seller']['primary_contact_person'];
        }
        
        // Get similar cars and add to response
        $similarCars = $this->getSimilarCars($car);
        $formattedCar['similar_cars'] = $similarCars;

        return response()->json([
            'success' => true,
            'data' => $formattedCar
        ]);
    }
    
    /**
     * Get similar cars for the given car
     */
    private function getSimilarCars(UsedCars $car, int $limit = 6): array
    {
        $cacheKey = "similar_cars_{$car->id}_{$limit}";
        
        return Cache::remember($cacheKey, 1800, function () use ($car, $limit) {
            return UsedCars::select([
                    'id', 'slug', 'brand_id', 'body_type_id', 'model', 'variant',
                    'manufacture_year', 'asking_price', 'odometer_reading', 'fuel_type'
                ])
                ->with([
                    'bodyType:id,type',
                    'brandRelation:id,name',
                    'primaryPhoto:id,used_car_id,file_path'
                ])
                ->published()
                ->where('id', '!=', $car->id)
                ->where(function ($query) use ($car) {
                    $query->where('brand_id', $car->brand_id)
                          ->orWhere('body_type_id', $car->body_type_id);
                })
                ->whereBetween('asking_price', [
                    $car->asking_price * 0.7,
                    $car->asking_price * 1.3
                ])
                ->orderBy('created_at', 'desc')
                ->limit($limit)
                ->get()
                ->map(fn($similarCar) => [
                    'id' => $similarCar->id,
                    'slug' => $similarCar->slug,
                    'brand' => [
                        'id' => $similarCar->brandRelation?->id,
                        'name' => $similarCar->brandRelation?->name ?? 'Unknown Brand',
                    ],
                    'model' => $similarCar->model,
                    'variant' => $similarCar->variant,
                    'manufacture_year' => $similarCar->manufacture_year,
                    'asking_price' => $similarCar->asking_price,
                    'formatted_price' => 'NPR ' . number_format($similarCar->asking_price),
                    'body_type' => [
                        'type' => $similarCar->bodyType?->type ?? 'Unknown'
                    ],
                    'fuel_type' => $similarCar->fuel_type,
                    'transmission_type' => $similarCar->transmission_type,
                    'media' => $similarCar->primaryPhoto ? [[
                        'id' => $similarCar->primaryPhoto->id,
                        'media_type' => 'photo',
                        'file_path' => $similarCar->primaryPhoto->file_path,
                        'is_primary' => true,
                    ]] : [],
                    'primary_image' => $similarCar->primaryPhoto ? 
                        asset('storage/' . $similarCar->primaryPhoto->file_path) : null,
                ])
                ->toArray();
        });
    }

    public function similar($slug): JsonResponse
    {
        $car = UsedCars::where('slug', $slug)->published()->first();

        if (!$car) {
            return response()->json([
                'success' => false,
                'message' => 'Car not found'
            ], 404);
        }

        $similarCars = $this->getSimilarCars($car);

        return response()->json([
            'success' => true,
            'data' => $similarCars
        ]);
    }

    public function featured(): JsonResponse
    {
        $cacheKey = CacheConfigService::getVersionedKey('featured_used_cars', 1);
        $cacheDuration = CacheConfigService::getDuration('used_cars_featured');
        
        $featuredCars = Cache::remember($cacheKey, $cacheDuration, function () {
            return UsedCars::with(['bodyType', 'brandRelation', 'primaryImage'])
                ->published()
                ->featured()
                ->limit(8)
                ->get();
        });

        return response()->json([
            'success' => true,
            'data' => $featuredCars
        ]);
    }

    public function latest(): JsonResponse
    {
        $cacheKey = CacheConfigService::getVersionedKey('latest_used_cars', 1);
        $cacheDuration = CacheConfigService::getDuration('used_cars_list');
        
        $latestCars = Cache::remember($cacheKey, $cacheDuration, function () {
            return UsedCars::with(['bodyType', 'brandRelation', 'primaryImage'])
                ->published()
                ->orderBy('published_at', 'desc')
                ->limit(8)
                ->get();
        });

        return response()->json([
            'success' => true,
            'data' => $latestCars
        ]);
    }


    public function filters(): JsonResponse
    {
        $cacheKey = CacheConfigService::getVersionedKey('used_car_filters', 1);
        $cacheDuration = CacheConfigService::getDuration('filter_options');
        
        $filters = Cache::remember($cacheKey, $cacheDuration, function () {
            return [
                'brands' => Brand::select('id', 'name', 'slug')
                    ->withCount(['usedCars' => function ($query) {
                        $query->published();
                    }])
                    ->whereHas('usedCars', function ($query) {
                        $query->published();
                    })
                    ->orderBy('name')
                    ->get()
                    ->map(function ($brand) {
                        return [
                            'id' => $brand->id,
                            'name' => $brand->name,
                            'slug' => $brand->slug,
                            'count' => $brand->used_cars_count
                        ];
                    }),

                'bodyTypes' => BodyType::select('id', 'type')
                    ->withCount(['usedCars' => function ($query) {
                        $query->published();
                    }])
                    ->whereHas('usedCars', function ($query) {
                        $query->published();
                    })
                    ->orderBy('type')
                    ->get()
                    ->map(function ($bodyType) {
                        return [
                            'id' => $bodyType->id,
                            'type' => $bodyType->type,
                            'count' => $bodyType->used_cars_count
                        ];
                    }),

                'fuelTypes' => UsedCars::published()
                    ->select('fuel_type as type', DB::raw('count(*) as count'))
                    ->whereNotNull('fuel_type')
                    ->groupBy('fuel_type')
                    ->orderBy('fuel_type')
                    ->get()
                    ->map(function ($fuel) {
                        return [
                            'id' => $fuel->type,
                            'type' => $fuel->type,
                            'count' => $fuel->count
                        ];
                    }),

                'transmissions' => UsedCars::published()
                    ->select('transmission_type as type', DB::raw('count(*) as count'))
                    ->whereNotNull('transmission_type')
                    ->groupBy('transmission_type')
                    ->orderBy('transmission_type')
                    ->get()
                    ->map(function ($transmission) {
                        return [
                            'id' => $transmission->type,
                            'type' => $transmission->type,
                            'count' => $transmission->count
                        ];
                    }),

                'years' => UsedCars::published()
                    ->select('manufacture_year as year', DB::raw('count(*) as count'))
                    ->whereNotNull('manufacture_year')
                    ->groupBy('manufacture_year')
                    ->orderBy('manufacture_year', 'desc')
                    ->get()
                    ->map(function ($year) {
                        return [
                            'year' => $year->year,
                            'count' => $year->count
                        ];
                    }),

                'provinces' => UsedCars::published()
                    ->select('registration_province as name', DB::raw('count(*) as count'))
                    ->whereNotNull('registration_province')
                    ->groupBy('registration_province')
                    ->orderBy('registration_province')
                    ->get()
                    ->map(function ($province) {
                        return [
                            'name' => $province->name,
                            'count' => $province->count
                        ];
                    }),

                'priceRanges' => [
                    'min' => UsedCars::published()->min('asking_price') ?? 0,
                    'max' => UsedCars::published()->max('asking_price') ?? 5000000,
                    'popular' => [
                        ['label' => 'Under 10L', 'min' => 0, 'max' => 1000000],
                        ['label' => '10L - 20L', 'min' => 1000000, 'max' => 2000000],
                        ['label' => '20L - 30L', 'min' => 2000000, 'max' => 3000000],
                        ['label' => 'Above 30L', 'min' => 3000000, 'max' => 10000000],
                    ]
                ]
            ];
        });

        return response()->json([
            'success' => true,
            'data' => $filters
        ]);
    }

    public function provinces(): JsonResponse
    {
        $cacheKey = CacheConfigService::getVersionedKey('used_car_provinces', 1);
        $cacheDuration = CacheConfigService::getDuration('filter_options');
        
        $provinces = Cache::remember($cacheKey, $cacheDuration, function () {
            return UsedCars::published()
                ->selectRaw('registration_province, COUNT(*) as count')
                ->whereNotNull('registration_province')
                ->groupBy('registration_province')
                ->orderBy('registration_province')
                ->get()
                ->map(function ($item) {
                    return [
                        'name' => $item->registration_province,
                        'count' => $item->count,
                    ];
                });
        });

        return response()->json([
            'success' => true,
            'data' => $provinces
        ]);
    }

    public function search(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'query' => 'required|string|min:2|max:100',
            'per_page' => 'integer|min:1|max:50'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        $searchQuery = $request->get('query');
        $perPage = $request->get('per_page', 12);

        $cars = UsedCars::with(['bodyType', 'brandRelation', 'primaryImage'])
            ->published()
            ->where(function ($query) use ($searchQuery) {
                $query->where('model', 'LIKE', "%{$searchQuery}%")
                      ->orWhere('variant', 'LIKE', "%{$searchQuery}%")
                      ->orWhere('description', 'LIKE', "%{$searchQuery}%")
                      ->orWhereHas('brandRelation', function ($br) use ($searchQuery) {
                          $br->where('name', 'LIKE', "%{$searchQuery}%");
                      })
                      ->orWhereHas('brandRelation', function ($q) use ($searchQuery) {
                          $q->where('name', 'LIKE', "%{$searchQuery}%");
                      })
                      ->orWhereHas('bodyType', function ($q) use ($searchQuery) {
                          $q->where('type', 'LIKE', "%{$searchQuery}%");
                      });
            })
            ->orderBy('created_at', 'desc')
            ->paginate($perPage);

        return response()->json([
            'success' => true,
            'data' => $cars->items(),
            'pagination' => [
                'current_page' => $cars->currentPage(),
                'last_page' => $cars->lastPage(),
                'per_page' => $cars->perPage(),
                'total' => $cars->total(),
                'from' => $cars->firstItem(),
                'to' => $cars->lastItem(),
            ]
        ]);
    }

    public function inquire(Request $request, $slug): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255',
            'phone' => 'required|string|max:20',
            'message' => 'nullable|string|max:1000',
            'inquiry_type' => 'required|in:general,test_drive,finance,exchange'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        $car = UsedCars::where('slug', $slug)->published()->first();

        if (!$car) {
            return response()->json([
                'success' => false,
                'message' => 'Car not found'
            ], 404);
        }

        // Create inquiry record (assuming CarInquiry model exists)
        // CarInquiry::create([
        //     'car_id' => $car->id,
        //     'car_type' => 'used',
        //     'name' => $request->name,
        //     'email' => $request->email,
        //     'phone' => $request->phone,
        //     'message' => $request->message,
        //     'inquiry_type' => $request->inquiry_type,
        // ]);

        $car->incrementInquiryCount();

        return response()->json([
            'success' => true,
            'message' => 'Inquiry submitted successfully. We will contact you soon.'
        ]);
    }

    public function stats(): JsonResponse
    {
        $cacheKey = CacheConfigService::getVersionedKey('used_car_stats', 1);
        $cacheDuration = CacheConfigService::getDuration('stats_public');
        
        $stats = Cache::remember($cacheKey, $cacheDuration, function () {
            return [
                'total_cars' => UsedCars::published()->count(),
                'total_brands' => UsedCars::published()->distinct('brand_id')->count(),
                'average_price' => UsedCars::published()->avg('asking_price'),
                'latest_car' => UsedCars::with(['brandRelation', 'primaryImage'])
                    ->published()
                    ->orderBy('published_at', 'desc')
                    ->first(),
                'price_ranges' => [
                    'under_10_lakh' => UsedCars::published()->where('asking_price', '<', 1000000)->count(),
                    '10_to_25_lakh' => UsedCars::published()->whereBetween('asking_price', [1000000, 2500000])->count(),
                    '25_to_50_lakh' => UsedCars::published()->whereBetween('asking_price', [2500000, 5000000])->count(),
                    'above_50_lakh' => UsedCars::published()->where('asking_price', '>', 5000000)->count(),
                ]
            ];
        });

        return response()->json([
            'success' => true,
            'data' => $stats
        ]);
    }

    /**
     * Get primary image URL for a car with fallbacks
     */
    private function getCarPrimaryImage(UsedCars $car): ?string
    {
        // Try primary photo first
        if ($car->primaryPhoto) {
            return asset('storage/' . $car->primaryPhoto->file_path);
        }
        
        // Fallback to first photo
        if ($car->photos && $car->photos->isNotEmpty()) {
            $firstPhoto = $car->photos->first();
            return asset('storage/' . $firstPhoto->file_path);
        }
        
        // Return null if no images
        return null;
    }

    /**
     * Get array of image URLs for a car
     */
    private function getCarImages(UsedCars $car): array
    {
        $images = [];
        
        // Add primary photo first if exists
        if ($car->primaryPhoto) {
            $images[] = asset('storage/' . $car->primaryPhoto->file_path);
        }
        
        // Add other photos
        if ($car->photos && $car->photos->isNotEmpty()) {
            foreach ($car->photos as $photo) {
                $imageUrl = asset('storage/' . $photo->file_path);
                // Avoid duplicates if primary photo is already in photos
                if (!in_array($imageUrl, $images)) {
                    $images[] = $imageUrl;
                }
            }
        }
        
        // Return array with at least one placeholder if no images
        return !empty($images) ? $images : ['/images/default-car.jpg'];
    }

}