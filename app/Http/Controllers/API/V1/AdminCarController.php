<?php

namespace App\Http\Controllers\API\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Http\Requests\StoreCarRequest;
use App\Http\Requests\UpdateCarRequest;
use App\Models\NewCars as Car;
use App\Models\BodyType;
use App\Models\Brand;
use App\Models\Powertrain;
use App\Models\CarVarient;
use App\Models\Images;
use App\Models\CarDimension;
use App\Models\CarChassisSpec;
use App\Models\CarSafetyFeature;
use App\Models\CarComfortConvenience;
use App\Models\CarExteriorInterior;
use App\Models\CarTechnologyInfotainment;
use App\Models\IceEngineAndPerformance;
use App\Models\IceTransmissionAndDrivetrain;
use App\Models\IceFuelAndEmission;
use App\Models\IceWarrantyAndAssistance;
use App\Models\ElectricMotorPerformance;
use App\Models\ElectricBatteryRange;
use App\Models\ElectricWarrantyService;
use App\Models\HybridEngineMotorPerformance;
use App\Models\HybridBatteryRange;
use App\Models\HybridWarrantyService;
use App\Models\AdasFeature;
use App\Models\CarPremiumFeatureValue;
use App\Models\PremiumFeature;
use App\Models\CarContent;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;
use App\Http\Resources\CarResource;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class AdminCarController extends Controller
{
    /**
     * Clear all car-related caches
     */
    private function clearCarCaches()
    {
        $cacheKeys = [
            'distinct_body_type_ids_v1',
            'all_body_types_v1',
            'cars_by_body_type_v2',
            'cars_by_popularity_v3',
            'latest_cars_v3',
            'electric_cars_v3',
            'upcoming_cars_v3',
            'expo_sections_v1',
            'active_hero_sections_v1',
            'used_car_filters_v1',
            'featured_used_cars_v1',
            'latest_used_cars_v1',
            'used_car_stats_v1'
        ];

        foreach ($cacheKeys as $key) {
            Cache::forget($key);
        }
    }
    /**
     * GET /admin/cars/for-blogs
     * Get available cars for blog association
     */
    public function getCarsForBlog(Request $request)
    {
        $query = Car::with('brandRelation')
            ->select('id', 'brand_id', 'model', 'slug', 'status', 'manufacture_year')
            ->where('status', 'published')
            ->orderBy('model');

        // Search functionality
        if ($request->has('search') && !empty($request->search)) {
            $searchTerm = $request->search;
            $query->where(function ($q) use ($searchTerm) {
                $q->where('model', 'like', "%{$searchTerm}%")
                  ->orWhereHas('brandRelation', function ($br) use ($searchTerm) {
                      $br->where('name', 'like', "%{$searchTerm}%");
                  });
            });
        }

        // Pagination
        $perPage = min($request->get('per_page', 20), 50);
        $cars = $query->paginate($perPage);

        return response()->json([
            'cars' => $cars->getCollection()->map(function ($car) {
                $brandName = $car->brandRelation?->name ?? 'Unknown Brand';
                return [
                    'id' => $car->id,
                    'brand' => $brandName,
                    'model' => $car->model,
                    'display_name' => $brandName . ' ' . $car->model . ' (' . $car->manufacture_year . ')',
                    'slug' => $car->slug,
                    'year' => $car->manufacture_year,
                ];
            }),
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

    /**
     * GET /admin/cars
     * Return cars with optional filtering and pagination
     */
    public function index(Request $request)
    {
        // Optimized query with only necessary fields
        $query = Car::select('id', 'brand_id', 'model', 'slug', 'manufacture_year', 
                    'status', 'is_featured', 'popularity_score', 'body_type_id', 
                    'car_type', 'created_at', 'updated_at', 'manufacture_company', 
                    'warranty_period', 'is_upcoming', 'launch_date')
            ->with([
                'bodyType:id,type',
                'brandRelation:id,name',
                'primaryImages:id,car_id,url,is_primary'
            ]);

        // Filter by status
        if ($request->has('filter') && $request->filter !== 'all') {
            if ($request->filter === 'published') {
                $query->where('status', 'published');
            } elseif ($request->filter === 'editing') {
                $query->where('status', 'editing');
            }
        }

        // Search by brand or model (optimized with index)
        if ($request->has('search') && !empty($request->search)) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('model', 'like', "%{$search}%")
                    ->orWhereHas('brandRelation', function ($br) use ($search) {
                        $br->where('name', 'like', "%{$search}%");
                    });
            });
        }

        // Filter by brand
        if ($request->has('brand_id') && !empty($request->brand_id)) {
            $query->where('brand_id', $request->brand_id);
        }

        // Filter by car type
        if ($request->has('car_type') && !empty($request->car_type)) {
            $query->where('car_type', $request->car_type);
        }

        // Filter by year range
        if ($request->has('min_year') && !empty($request->min_year)) {
            $query->where('manufacture_year', '>=', $request->min_year);
        }
        if ($request->has('max_year') && !empty($request->max_year)) {
            $query->where('manufacture_year', '<=', $request->max_year);
        }

        // Filter by featured status
        if ($request->has('is_featured') && $request->is_featured === 'true') {
            $query->where('is_featured', true);
        }

        // Filter by upcoming status
        if ($request->has('is_upcoming') && $request->is_upcoming === 'true') {
            $query->where('is_upcoming', true);
        }

        // Sorting
        $sortBy = $request->input('sort_by', 'created_at');
        $sortOrder = $request->input('sort_order', 'desc');
        
        // Validate sort fields
        $allowedSortFields = ['created_at', 'model', 'manufacture_year'];
        if (!in_array($sortBy, $allowedSortFields)) {
            $sortBy = 'created_at';
        }
        
        if ($sortBy === 'brand') {
            // Sort by brand name through relationship
            $query->join('brands', 'new_cars.brand_id', '=', 'brands.id')
                  ->orderBy('brands.name', $sortOrder);
        } else {
            $query->orderBy($sortBy, $sortOrder);
        }
        // Pagination with optimized query
        $perPage = min($request->input('per_page', 8), 50);
        $cars = $query->paginate($perPage);

        // Transform data efficiently
        $transformedCars = $cars->getCollection()->map(function ($car) {
            $primaryImage = $car->primaryImages->first();
            return [
                'id' => $car->id,
                'brand_id' => $car->brand_id,
                'brand_name' => $car->brandRelation?->name ?? 'Unknown',
                'model' => $car->model,
                'slug' => $car->slug,
                'manufacture_year' => $car->manufacture_year,
                'status' => $car->status,
                'is_featured' => (bool) $car->is_featured,
                'is_upcoming' => (bool) $car->is_upcoming,
                'popularity_score' => $car->popularity_score,
                'body_type' => $car->bodyType?->type ?? null,
                'car_type' => $car->car_type,
                'cover_image' => $primaryImage ? asset('storage/' . $primaryImage->url) : null,
                'launch_date' => $car->launch_date,
                'warranty_period' => $car->warranty_period,
                'created_at' => $car->created_at,
                'updated_at' => $car->updated_at,
            ];
        });

        return response()->json([
            'data' => $transformedCars,
            'current_page' => $cars->currentPage(),
            'last_page' => $cars->lastPage(),
            'per_page' => $cars->perPage(),
            'total' => $cars->total()
        ]);
    }

    public function getBodyTypes(Request $request)
    {
        $query = BodyType::query();
        
        if ($request->has('include_counts') && $request->include_counts) {
            $bodyTypes = $query->withCount('cars')->get()->map(function ($bodyType) {
                return [
                    'id' => $bodyType->id,
                    'type' => $bodyType->type,
                    'icon' => $this->getBodyTypeIcon($bodyType->type),
                    'count' => $bodyType->cars_count ?? 0,
                ];
            });
        } else {
            $bodyTypes = $query->orderBy('type')->get();
        }
        
        return response()->json($bodyTypes);
    }

    /**
     * Helper method to get body type icons
     */
    private function getBodyTypeIcon($bodyType)
    {
        $icons = [
            'SUV' => '🚙',
            'Sedan' => '🚗',
            'Hatchback' => '🚐',
            'Coupe' => '🏎️',
            'Convertible' => '🚙',
            'Wagon' => '🚚',
            'Pickup' => '🛻',
            'Van' => '🚐',
            'Truck' => '🚛',
        ];
        
        return $icons[$bodyType] ?? '🚗';
    }

    /**
     * POST /admin/body-types
     * Create a new body type
     */
    public function storeBodyType(Request $request)
    {
        $validated = $request->validate([
            'type' => 'required|string|max:100|unique:body_types,type'
        ]);

        // Generate slug from body type name
        $slug = Str::slug($validated['type']);
        $originalSlug = $slug;
        $counter = 1;
        while (BodyType::where('slug', $slug)->exists()) {
            $slug = $originalSlug . '-' . $counter;
            $counter++;
        }

        $bodyType = BodyType::create([
            'type' => $validated['type'],
            'slug' => $slug
        ]);

        return response()->json([
            'message' => 'Body type created successfully.',
            'data' => $bodyType
        ], 201);
    }

    /**
     * GET /admin/brands
     * Get all brands with counts for filtering
     */
    public function getBrands(Request $request)
    {
        $query = Brand::query();
        
        if ($request->has('include_counts') && $request->include_counts) {
            $brands = $query->withCount('cars')->get()->map(function ($brand) {
                return [
                    'id' => $brand->id,
                    'name' => $brand->name,
                    'logo' => $brand->logo_path ? url('storage/' . $brand->logo_path) : null,
                    'count' => $brand->cars_count ?? 0,
                ];
            });
        } else {
            $brands = $query->orderBy('name')->get();
        }
        
        return response()->json($brands);
    }

    /**
     * GET /admin/models
     * Get all car models with counts for filtering
     */
    public function getModels(Request $request)
    {
        // Cache key based on request parameters
        $cacheKey = 'admin_models_' . md5(serialize($request->only(['brand_id', 'include_counts'])));
        
        return Cache::remember($cacheKey, 1800, function () use ($request) {
            if ($request->has('include_counts') && $request->include_counts) {
                // Single optimized query with JOIN and GROUP BY
                $modelsWithCounts = Car::select('new_cars.model', 'new_cars.brand_id', 'brands.name as brand_name')
                    ->selectRaw('COUNT(*) as count')
                    ->leftJoin('brands', 'new_cars.brand_id', '=', 'brands.id')
                    ->when($request->has('brand_id'), fn($query) => 
                        $query->where('new_cars.brand_id', $request->brand_id)
                    )
                    ->groupBy('new_cars.model', 'new_cars.brand_id', 'brands.name')
                    ->orderBy('new_cars.model')
                    ->get()
                    ->map(fn($car, $index) => [
                        'id' => $index + 1,
                        'name' => $car->model,
                        'brand_id' => $car->brand_id,
                        'brand_name' => $car->brand_name,
                        'count' => $car->count,
                    ]);
                
                return response()->json($modelsWithCounts);
            } else {
                // Optimized distinct query without loading relationships
                $models = Car::select('model', 'brand_id')
                    ->when($request->has('brand_id'), fn($query) => 
                        $query->where('brand_id', $request->brand_id)
                    )
                    ->with('brandRelation:id,name')
                    ->distinct('model', 'brand_id')
                    ->orderBy('model')
                    ->get()
                    ->map(fn($car) => [
                        'model' => $car->model,
                        'brand_id' => $car->brand_id,
                        'brand_name' => $car->brandRelation?->name,
                    ]);
                    
                return response()->json($models);
            }
        });
    }

    /**
     * GET /admin/fuel-types
     * Get all fuel types with counts for filtering
     */
    public function getFuelTypes(Request $request)
    {
        $cacheKey = 'admin_fuel_types_' . ($request->has('include_counts') ? 'with_counts' : 'simple');
        
        return Cache::remember($cacheKey, 3600, function () use ($request) {
            if ($request->has('include_counts') && $request->include_counts) {
                // Query car_variants.fuel_type directly
                $fuelTypeCounts = CarVarient::select('fuel_type')
                    ->selectRaw('COUNT(DISTINCT car_id) as count')
                    ->whereNotNull('fuel_type')
                    ->where('is_active', true)
                    ->groupBy('fuel_type')
                    ->orderBy('fuel_type')
                    ->get()
                    ->map(fn($item, $index) => [
                        'id' => $index + 1,
                        'type' => $item->fuel_type,
                        'icon' => $this->getFuelTypeIcon($item->fuel_type),
                        'count' => $item->count,
                    ]);
                
                return response()->json($fuelTypeCounts);
            } else {
                $fuelTypes = CarVarient::select('fuel_type')
                    ->distinct()
                    ->whereNotNull('fuel_type')
                    ->where('is_active', true)
                    ->orderBy('fuel_type')
                    ->pluck('fuel_type')
                    ->map(fn($type) => ['fuel_type' => $type]);
                
                return response()->json($fuelTypes);
            }
        });
    }

    /**
     * GET /admin/powertrain-names
     * Get all powertrain names with counts for filtering
     */
    public function getPowertrainNames(Request $request)
    {
        $cacheKey = 'admin_powertrain_names_' . ($request->has('include_counts') ? 'with_counts' : 'simple');
        
        return Cache::remember($cacheKey, 3600, function () use ($request) {
            if ($request->has('include_counts') && $request->include_counts) {
                $powertrainCounts = CarVarient::select('powertrain_name')
                    ->selectRaw('COUNT(DISTINCT car_id) as count')
                    ->whereNotNull('powertrain_name')
                    ->where('is_active', true)
                    ->groupBy('powertrain_name')
                    ->orderBy('powertrain_name')
                    ->get()
                    ->map(fn($item, $index) => [
                        'id' => $index + 1,
                        'name' => $item->powertrain_name,
                        'count' => $item->count,
                    ]);
                
                return response()->json($powertrainCounts);
            } else {
                $powertrainNames = CarVarient::select('powertrain_name')
                    ->distinct()
                    ->whereNotNull('powertrain_name')
                    ->where('is_active', true)
                    ->orderBy('powertrain_name')
                    ->pluck('powertrain_name')
                    ->map(fn($name) => ['powertrain_name' => $name]);
                
                return response()->json($powertrainNames);
            }
        });
    }

    /**
     * GET /admin/years
     * Get all manufacture years with counts for filtering
     */
    public function getYears(Request $request)
    {
        $cacheKey = 'admin_years_' . ($request->has('include_counts') ? 'with_counts' : 'simple');
        
        return Cache::remember($cacheKey, 3600, function () use ($request) {
            if ($request->has('include_counts') && $request->include_counts) {
                $yearCounts = Car::select('manufacture_year')
                    ->selectRaw('COUNT(*) as count')
                    ->whereNotNull('manufacture_year')
                    ->groupBy('manufacture_year')
                    ->orderBy('manufacture_year', 'desc')
                    ->get()
                    ->map(fn($item, $index) => [
                        'id' => $index + 1,
                        'year' => $item->manufacture_year,
                        'count' => $item->count,
                    ]);
                
                return response()->json($yearCounts);
            } else {
                $years = Car::distinct('manufacture_year')
                    ->whereNotNull('manufacture_year')
                    ->orderBy('manufacture_year', 'desc')
                    ->pluck('manufacture_year')
                    ->map(fn($year) => ['year' => $year]);
                
                return response()->json($years);
            }
        });
    }

    /**
     * GET /admin/features
     * Get all premium features for filtering
     */
    public function getFeatures(Request $request)
    {
        $features = PremiumFeature::select('id', 'feature_name', 'category', 'svg_image_location')
            ->orderBy('category')
            ->orderBy('feature_name')
            ->get()
            ->map(function ($feature) {
                return [
                    'id' => $feature->id,
                    'name' => $feature->feature_name,
                    'icon' => $feature->svg_image_location,
                    'category' => $feature->category,
                ];
            });
        
        return response()->json($features);
    }

    /**
     * Helper method to get fuel type icons
     */
    private function getFuelTypeIcon($fuelType)
    {
        $icons = [
            'Petrol' => '⛽',
            'Diesel' => '🚛',
            'Electric' => '🔋',
            'Hybrid' => '⚡',
            'CNG' => '💨',
            'LPG' => '🔥',
        ];
        
        return $icons[$fuelType] ?? '⛽';
    }

    /**
     * GET /admin/powertrains
     * Get all powertrains
     */
    public function getPowertrains()
    {
        $powertrains = Powertrain::active()->orderBy('fuel_type')->get();
        return response()->json($powertrains);
    }

    /**
     * POST /admin/powertrains
     * Create a new powertrain
     */
    public function storePowertrain(Request $request)
    {
        $validated = $request->validate([
            'fuel_type' => 'required|string|max:100',
            'display_name' => 'nullable|string|max:150',
            'engine_category' => 'nullable|in:ICE,Electric,Hybrid',
            'displacement' => 'nullable|string|max:50',
            'transmission_type' => 'nullable|in:Manual,Automatic,CVT,AMT,Single-Speed',
            'description' => 'nullable|string|max:500',
            'is_active' => 'boolean'
        ]);

        $powertrain = Powertrain::create($validated);

        return response()->json([
            'message' => 'Powertrain created successfully.',
            'data' => $powertrain
        ], 201);
    }

    /**
     * POST /admin/brands
     * Create a new brand
     */
    public function storeBrand(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:100|unique:brands,name',
            'description' => 'nullable|string',
            'country_of_origin' => 'nullable|string|max:100',
            'logo' => 'nullable|image|mimes:jpeg,png,jpg,gif,svg|max:2048',
            'is_active' => 'boolean'
        ]);

        // Handle logo upload
        $logoPath = null;
        if ($request->hasFile('logo')) {
            $logoPath = $request->file('logo')->store('brands/logos', 'public');
        }

        // Generate slug from brand name
        $slug = Str::slug($validated['name']);
        $originalSlug = $slug;
        $counter = 1;
        while (Brand::where('slug', $slug)->exists()) {
            $slug = $originalSlug . '-' . $counter;
            $counter++;
        }

        $brand = Brand::create([
            'name' => $validated['name'],
            'slug' => $slug,
            'description' => $validated['description'] ?? null,
            'country_of_origin' => $validated['country_of_origin'] ?? null,
            'logo_path' => $logoPath,
            'is_active' => $validated['is_active'] ?? true,
        ]);

        return response()->json([
            'message' => 'Brand created successfully.',
            'data' => $brand
        ], 201);
    }

    /**
     * PUT /admin/brands/{id}
     * Update a brand
     */
    public function updateBrand(Request $request, $id)
    {
        $brand = Brand::findOrFail($id);

        $validated = $request->validate([
            'name' => 'sometimes|required|string|max:100|unique:brands,name,' . $id,
            'description' => 'nullable|string',
            'country_of_origin' => 'nullable|string|max:100',
            'logo' => 'nullable|image|mimes:jpeg,png,jpg,gif,svg|max:2048',
            'is_active' => 'boolean'
        ]);

        // Handle logo upload
        if ($request->hasFile('logo')) {
            // Delete old logo if exists
            if ($brand->logo_path) {
                Storage::disk('public')->delete($brand->logo_path);
            }
            $validated['logo_path'] = $request->file('logo')->store('brands/logos', 'public');
        }

        // Generate slug from brand name if name is being updated
        if (isset($validated['name'])) {
            $slug = Str::slug($validated['name']);
            $originalSlug = $slug;
            $counter = 1;
            while (Brand::where('slug', $slug)->where('id', '!=', $id)->exists()) {
                $slug = $originalSlug . '-' . $counter;
                $counter++;
            }
            $validated['slug'] = $slug;
        }

        $brand->update($validated);

        return response()->json([
            'message' => 'Brand updated successfully.',
            'data' => $brand
        ]);
    }

    /**
     * DELETE /admin/brands/{id}
     * Delete a brand
     */
    public function deleteBrand($id)
    {
        $brand = Brand::findOrFail($id);
        
        // Check if brand has cars
        if ($brand->cars()->count() > 0) {
            return response()->json([
                'message' => 'Cannot delete brand with associated cars.'
            ], 400);
        }

        // Delete logo file if exists
        if ($brand->logo_path) {
            Storage::disk('public')->delete($brand->logo_path);
        }

        $brand->delete();

        return response()->json([
            'message' => 'Brand deleted successfully.'
        ]);
    }

    /**
     * POST /admin/cars
     * Create a new car with all related data
     */
    public function store(StoreCarRequest $request)
    {
        $validated = $request->validated();

        DB::beginTransaction();
        
        try {
            // Handle file uploads
            $brochurePath = null;
            if ($request->hasFile('brochure')) {
                $brochurePath = $request->file('brochure')->store('new-cars/brochures', 'public');
            }

            $coverImagePath = null;
            if ($request->hasFile('cover_image')) {
                $coverImagePath = $request->file('cover_image')->store('new-cars/covers', 'public');
            }

            // Get brand name for slug generation
            $brand = Brand::findOrFail($validated['brand_id']);
            $slug = Str::slug($brand->name . '-' . $validated['model']);
            $originalSlug = $slug;
            $counter = 1;
            while (Car::where('slug', $slug)->exists()) {
                $slug = $originalSlug . '-' . $counter;
                $counter++;
            }

            // Body types are now created via separate API endpoint

            // Create the car
            $car = Car::create([
                'model' => $validated['model'],
                'brand_id' => $validated['brand_id'],
                'slug' => $slug,
                'manufacture_year' => $validated['manufacture_year'],
                'manufacture_company' => $validated['manufacture_company'],
                'warranty_period' => $validated['warranty_period'],
                'payment_mode' => $validated['payment_mode'],
                'descriptions' => $validated['descriptions'],
                'car_type' => $validated['engine_type'],
                'body_type_id' => $validated['body_type_id'],
                'is_upcoming' => $validated['is_upcoming'] ?? false,
                'is_featured' => $validated['is_featured'] ?? false,
                'launch_date' => $validated['launch_date'],
                'status' => $validated['status'],
                'popularity_score' => $validated['popularity_score'] ?? 0,
                'brochure' => $brochurePath,
            ]);

            // Create variants with all related data
            if ($request->has('variants')) {
                $variants = json_decode($request->input('variants'), true);
                foreach ($variants as $variantIndex => $variantData) {
                    // Handle powertrain_id - find or create based on fuel_type and powertrain_name
                    $powertrainId = $variantData['powertrain_id'] ?? null;
                    
                    if (!$powertrainId && isset($variantData['fuel_type']) && isset($variantData['powertrain_name'])) {
                        // Try to find existing powertrain or create a default one
                        $powertrain = Powertrain::where('fuel_type', $variantData['fuel_type'])
                            ->where('transmission_type', $variantData['powertrain_name'])
                            ->first();
                        
                        if (!$powertrain) {
                            // Create a basic powertrain record
                            $powertrain = Powertrain::create([
                                'fuel_type' => $variantData['fuel_type'],
                                'transmission_type' => $variantData['powertrain_name'],
                                'display_name' => $variantData['fuel_type'] . ' ' . $variantData['powertrain_name'],
                                'engine_category' => $validated['engine_type'],
                                'is_active' => true
                            ]);
                        }
                        
                        $powertrainId = $powertrain->id;
                    }
                    
                    if (!$powertrainId) {
                        throw new \Exception("Could not determine powertrain for variant: {$variantData['variant_name']}");
                    }

                    // Create the main variant record with enhanced fields
                    $variant = CarVarient::create([
                        'car_id' => $car->id,
                        'variant_name' => $variantData['variant_name'],
                        'powertrain_id' => $powertrainId,
                        'fuel_type' => $variantData['fuel_type'] ?? null,
                        'powertrain_name' => $variantData['powertrain_name'] ?? null,
                        'price' => $variantData['price'],
                        'is_available_in_nepal' => (bool)$variantData['is_available_in_nepal'],
                        'sku' => $variantData['sku'] ?? null,
                        'sort_order' => $variantData['sort_order'] ?? 0,
                        'is_active' => $variantData['is_active'] ?? true,
                        'variant_description' => $variantData['variant_description'] ?? null,
                    ]);

                    // Create variant dimensions
                    if (isset($variantData['dimensions'])) {
                        $this->createVariantDimensions($variant->id, $variantData['dimensions']);
                    }

                    // Create chassis specs
                    if (isset($variantData['chassisSpecs'])) {
                        $this->createChassisSpecs($variant->id, $variantData['chassisSpecs']);
                    }

                    // Create safety features
                    if (isset($variantData['safetyFeatures'])) {
                        $this->createSafetyFeatures($variant->id, $variantData['safetyFeatures']);
                    }

                    // Create comfort & convenience features
                    if (isset($variantData['comfortConveniences'])) {
                        $this->createComfortFeatures($variant->id, $variantData['comfortConveniences']);
                    }

                    // Create exterior & interior features
                    if (isset($variantData['exteriorInteriors'])) {
                        $this->createExteriorInteriorFeatures($variant->id, $variantData['exteriorInteriors']);
                    }

                    // Create technology & infotainment
                    if (isset($variantData['technologyInfotainment'])) {
                        $this->createTechnologyFeatures($variant->id, $variantData['technologyInfotainment']);
                    }

                    // Create engine-type specific data
                    $this->createEngineSpecificData($variant->id, $validated['engine_type'], $variantData);

                    // Create ADAS features
                    if (isset($variantData['adas_features'])) {
                        $this->createAdasFeatures($variant->id, $variantData['adas_features']);
                    }

                    // Create premium features
                    if (isset($variantData['premiumFeatures'])) {
                        $this->createPremiumFeatures($variant->id, $variantData['premiumFeatures']);
                    }

                    // Handle color images for this variant
                    $this->handleVariantColorImages($variant->id, $request, $variantData, $brand->name, $car->model, $variantIndex);
                }
            }

            // Handle car images with proper categorization
            if ($request->has('image_metadata')) {
                $imageMetadata = json_decode($request->input('image_metadata'), true);
                foreach ($imageMetadata as $metadata) {
                    $index = $metadata['index'];
                    $fileKey = "car_images.{$index}";
                    
                    if ($request->hasFile($fileKey)) {
                        $file = $request->file($fileKey);
                        $imagePath = $file->store('new-cars/cars', 'public');
                        
                        $imageType = $metadata['type'];
                        
                        // Only exterior and interior images are connected to cars
                        if (in_array($imageType, ['exterior', 'interior'])) {
                            Images::create([
                                'car_id' => $car->id,
                                'variant_id' => null, // Explicitly null for car images
                                'url' => $imagePath,
                                'type' => $imageType,
                                'alt_text' => $metadata['alt_text'] ?? $brand->name . ' ' . $car->model,
                                'caption' => $metadata['caption'] ?? ucfirst($imageType) . ' View',
                                'is_primary' => false, // Only cover image should be primary
                            ]);
                        }
                        // Color images will be handled in variant processing
                    }
                }
            }

            // Set cover image as primary if provided
            if ($coverImagePath) {
                Images::create([
                    'car_id' => $car->id,
                    'variant_id' => null, // Cover image belongs to car, not variant
                    'url' => $coverImagePath,
                    'type' => 'exterior',
                    'alt_text' => $brand->name . ' ' . $car->model,
                    'caption' => 'Cover Image',
                    'is_primary' => true, // Cover image is the primary image
                ]);
            }

            // Create car contents
            if ($request->has('car_contents')) {
                $this->createCarContents($car->id, $request);
            }

            // Create warranty data at car level
            $this->createCarWarrantyData($car->id, $validated['engine_type'], $request);

            DB::commit();
            
            // Clear car-related caches
            $this->clearCarCaches();

            return response()->json([
                'message' => 'Car created successfully.',
                'data' => $car->load(['bodyType', 'carVarients', 'images'])
            ], 201);

        } catch (\Exception $e) {
            DB::rollBack();
            
            // Clean up uploaded files on error
            if ($brochurePath) {
                Storage::disk('public')->delete($brochurePath);
            }
            if ($coverImagePath) {
                Storage::disk('public')->delete($coverImagePath);
            }

            return response()->json([
                'message' => 'Error creating car: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * PUT /admin/cars/{id}
     * Update an existing car
     */
public function update(UpdateCarRequest $request, $id)
{
    $car = Car::findOrFail($id);

    $validated = $request->validated();

    DB::beginTransaction();
    
    try {
        // Handle file uploads
        if ($request->hasFile('brochure')) {
            // Delete old brochure if exists
            if ($car->brochure) {
                Storage::disk('public')->delete($car->brochure);
            }
            $validated['brochure'] = $request->file('brochure')->store('new-cars/brochures', 'public');
        }

        if ($request->hasFile('cover_image')) {
            // Handle cover image as primary image in images table
            $coverImagePath = $request->file('cover_image')->store('new-cars/covers', 'public');
            
            // Delete old primary image
            Images::where('car_id', $car->id)->where('is_primary', true)->delete();
            
            // Create new primary image
            Images::create([
                'car_id' => $car->id,
                'variant_id' => null,
                'url' => $coverImagePath,
                'type' => 'exterior',
                'alt_text' => $car->brandRelation?->name . ' ' . $car->model,
                'caption' => 'Cover Image',
                'is_primary' => true,
            ]);
        }

        // Update the car
        $car->update($validated);

        // Update variants if provided
        if ($request->has('variants')) {
            $variants = json_decode($request->input('variants'), true);
            foreach ($variants as $variantData) {
                if (isset($variantData['id'])) {
                    // Update existing variant
                    $variant = CarVarient::findOrFail($variantData['id']);
                    
                    // Handle powertrain_id for updates
                    $updateData = [
                        'variant_name' => $variantData['variant_name'],
                        'fuel_type' => $variantData['fuel_type'] ?? null,
                        'powertrain_name' => $variantData['powertrain_name'] ?? null,
                        'price' => $variantData['price'],
                        'is_available_in_nepal' => (bool)$variantData['is_available_in_nepal'],
                    ];
                    
                    // Update powertrain_id if fuel_type or powertrain_name changed
                    if (isset($variantData['fuel_type']) && isset($variantData['powertrain_name'])) {
                        $powertrain = Powertrain::where('fuel_type', $variantData['fuel_type'])
                            ->where('transmission_type', $variantData['powertrain_name'])
                            ->first();
                        
                        if (!$powertrain) {
                            $powertrain = Powertrain::create([
                                'fuel_type' => $variantData['fuel_type'],
                                'transmission_type' => $variantData['powertrain_name'],
                                'display_name' => $variantData['fuel_type'] . ' ' . $variantData['powertrain_name'],
                                'engine_category' => $car->car_type,
                                'is_active' => true
                            ]);
                        }
                        
                        $updateData['powertrain_id'] = $powertrain->id;
                    }
                    
                    $variant->update($updateData);
                } else {
                    // Create new variant (if needed)
                    $powertrainId = $variantData['powertrain_id'] ?? null;
                    
                    if (!$powertrainId && isset($variantData['fuel_type']) && isset($variantData['powertrain_name'])) {
                        $powertrain = Powertrain::where('fuel_type', $variantData['fuel_type'])
                            ->where('transmission_type', $variantData['powertrain_name'])
                            ->first();
                        
                        if (!$powertrain) {
                            $powertrain = Powertrain::create([
                                'fuel_type' => $variantData['fuel_type'],
                                'transmission_type' => $variantData['powertrain_name'],
                                'display_name' => $variantData['fuel_type'] . ' ' . $variantData['powertrain_name'],
                                'engine_category' => $car->car_type,
                                'is_active' => true
                            ]);
                        }
                        
                        $powertrainId = $powertrain->id;
                    }
                    
                    CarVarient::create([
                        'car_id' => $car->id,
                        'variant_name' => $variantData['variant_name'],
                        'powertrain_id' => $powertrainId,
                        'fuel_type' => $variantData['fuel_type'] ?? null,
                        'powertrain_name' => $variantData['powertrain_name'] ?? null,
                        'price' => $variantData['price'],
                        'is_available_in_nepal' => (bool)$variantData['is_available_in_nepal'],
                    ]);
                }
            }
        }

        // Handle existing images metadata updates
        if ($request->has('existing_images')) {
            $existingImages = json_decode($request->input('existing_images'), true);
            foreach ($existingImages as $imgData) {
                if (isset($imgData['id'])) {
                    Images::where('id', $imgData['id'])->update([
                        'type' => $imgData['type'],
                        'title' => $imgData['title'],
                        'alt_text' => $imgData['alt_text'],
                        'caption' => $imgData['caption'],
                        'descriptions' => $imgData['descriptions'],
                    ]);
                }
            }
        }

        // Handle new images
        if ($request->has('image_metadata')) {
            $imageMetadata = json_decode($request->input('image_metadata'), true);
            foreach ($imageMetadata as $metadata) {
                $index = $metadata['index'];
                $fileKey = "car_images.{$index}";
                
                if ($request->hasFile($fileKey)) {
                    $file = $request->file($fileKey);
                    $imagePath = $file->store('new-cars/cars', 'public');
                    
                    Images::create([
                        'car_id' => $car->id,
                        'variant_id' => null,
                        'url' => $imagePath,
                        'type' => $metadata['type'],
                        'alt_text' => $metadata['alt_text'],
                        'caption' => $metadata['caption'],
                        'descriptions' => $metadata['descriptions'],
                        'is_primary' => false,
                    ]);
                }
            }
        }

        // Update car contents if provided
        if ($request->has('car_contents')) {
            // Delete existing contents
            CarContent::where('car_id', $car->id)->delete();
            
            // Create new contents
            $carContents = json_decode($request->input('car_contents'), true);
            foreach ($carContents as $contentData) {
                CarContent::create([
                    'car_id' => $car->id,
                    'type' => $contentData['type'],
                    'title' => $contentData['title'],
                    'content' => $contentData['description'] ?? null,
                    'video_url' => $contentData['video_url'] ?? null,
                    'display_order' => $contentData['display_order'] ?? 0,
                ]);
            }
        }

        DB::commit();
        
        // Clear car-related caches
        $this->clearCarCaches();

        return response()->json([
            'message' => 'Car updated successfully.',
            'data' => $car->load(['brandRelation', 'carVarients', 'images', 'carContents'])
        ]);

    } catch (\Exception $e) {
        DB::rollBack();
        
        return response()->json([
            'message' => 'Error updating car: ' . $e->getMessage()
        ], 500);
    }
}

    /**
     * DELETE /admin/cars/{id}
     * Delete a car
     */
public function destroy($id)
{
    $car = Car::findOrFail($id);
    $car->delete();
    
    // Clear car-related caches
    $this->clearCarCaches();

    // Delete related images
    Images::where('car_id', $car->id)->delete();

    // Delete related contents
    CarContent::where('car_id', $car->id)->delete();

    // Delete related variants
    CarVarient::where('car_id', $car->id)->delete();

    return response()->json([
        'message' => 'Car deleted successfully.'
    ]);
}

    /**
     * GET /admin/cars/{id}
     * Get single car data (for editing form)
     */
public function show($id)
{
    try {
        // First try to find the car without relationships
        $car = Car::findOrFail($id);
        
        // Then load relationships that exist
        $car->load([
            'brandRelation',
            'bodyType',
            'images',
            'carContents',
            'carVarients.CarColors',
            'carVarients.CarDimension',
            'carVarients.CarChassisSpec',
            'carVarients.CarSafetyFeature',
            'carVarients.CarComfortConvenience',
            'carVarients.CarExteriorInterior',
            'carVarients.CarTechnologyInfotainment',
            'carVarients.AdasFeature',
            'carVarients.IceEngineAndPerformance',
            'carVarients.IceFuelAndEmission',
            'carVarients.IceTransmissionAndDrivetrain',
            'carVarients.ElectricBatteryRange',
            'carVarients.ElectricMotorPerformance',
            'carVarients.HybridBatteryRange',
            'carVarients.HybridEngineMotorPerformance',
            'carVarients.powertrain'
        ]);

        return response()->json([
            'data' => $car
        ]);
    } catch (\Exception $e) {
        \Log::error('Error in AdminCarController@show', [
            'car_id' => $id,
            'error' => $e->getMessage(),
            'trace' => $e->getTraceAsString()
        ]);
        
        return response()->json([
            'message' => 'Failed to fetch car data: ' . $e->getMessage()
        ], 500);
    }
}

    /**
     * Helper methods for creating variant-related data
     */
private function createVariantDimensions($variantId, $dimensions)
{
    $filteredDimensions = array_filter($dimensions, function($value) {
        return $value !== null && $value !== '';
    });

    if (!empty($filteredDimensions)) {
        CarDimension::create(array_merge(['variant_id' => $variantId], $filteredDimensions));
    }
}

private function createChassisSpecs($variantId, $chassisSpecs)
{
    $filteredSpecs = array_filter($chassisSpecs, function($value) {
        return $value !== null && $value !== '';
    });

    if (!empty($filteredSpecs)) {
        CarChassisSpec::create(array_merge(['variant_id' => $variantId], $filteredSpecs));
    }
}

    private function createSafetyFeatures($variantId, $safetyFeatures)
    {
        $filteredFeatures = array_filter($safetyFeatures, function($value) {
            return $value !== null && $value !== '';
        });

        if (!empty($filteredFeatures)) {
            CarSafetyFeature::create(array_merge(['variant_id' => $variantId], $filteredFeatures));
        }
    }

    private function createComfortFeatures($variantId, $comfortFeatures)
    {
        $filteredFeatures = array_filter($comfortFeatures, function($value) {
            return $value !== null && $value !== '';
        });

        if (!empty($filteredFeatures)) {
            CarComfortConvenience::create(array_merge(['variant_id' => $variantId], $filteredFeatures));
        }
    }

    private function createExteriorInteriorFeatures($variantId, $exteriorInterior)
    {
        $filteredFeatures = array_filter($exteriorInterior, function($value) {
            return $value !== null && $value !== '';
        });

        if (!empty($filteredFeatures)) {
            CarExteriorInterior::create(array_merge(['variant_id' => $variantId], $filteredFeatures));
        }
    }

    private function createTechnologyFeatures($variantId, $technologyFeatures)
    {
        $filteredFeatures = array_filter($technologyFeatures, function($value) {
            return $value !== null && $value !== '';
        });

        if (!empty($filteredFeatures)) {
            CarTechnologyInfotainment::create(array_merge(['variant_id' => $variantId], $filteredFeatures));
        }
    }

    private function createEngineSpecificData($variantId, $engineType, $variantData)
    {
        switch ($engineType) {
            case 'ICE':
                $this->createIceEngineData($variantId, $variantData);
                break;
            case 'Electric':
                $this->createElectricMotorData($variantId, $variantData);
                break;
            case 'Hybrid':
                $this->createHybridEngineData($variantId, $variantData);
                break;
        }
    }

    private function createIceEngineData($variantId, $variantData)
    {
        // ICE Engine Performance
        if (isset($variantData['iceFields']['engine_performance'])) {
            // Filter out only null values, but keep empty strings and whitespace
            $engineData = array_filter($variantData['iceFields']['engine_performance'], function($value) {
                return $value !== null;
            });
            if (!empty($engineData)) {
                IceEngineAndPerformance::create(array_merge(['variant_id' => $variantId], $engineData));
            }
        }

        // ICE Transmission & Drivetrain
        if (isset($variantData['iceFields']['transmission_drivetrain'])) {
            $transmissionData = array_filter($variantData['iceFields']['transmission_drivetrain'], function($value) {
                return $value !== null && $value !== '';
            });
            if (!empty($transmissionData)) {
                IceTransmissionAndDrivetrain::create(array_merge(['variant_id' => $variantId], $transmissionData));
            }
        }

        // ICE Fuel & Emissions
        if (isset($variantData['iceFields']['fuel_emissions'])) {
            $fuelData = array_filter($variantData['iceFields']['fuel_emissions'], function($value) {
                return $value !== null && $value !== '';
            });
            if (!empty($fuelData)) {
                IceFuelAndEmission::create(array_merge(['variant_id' => $variantId], $fuelData));
            }
        }



    }

    private function createElectricMotorData($variantId, $variantData)
    {
        // Electric Motor Performance
        if (isset($variantData['electricFields']['motor_performance'])) {
            $motorData = array_filter($variantData['electricFields']['motor_performance'], function($value) {
                return $value !== null && $value !== '';
            });
            if (!empty($motorData)) {
                ElectricMotorPerformance::create(array_merge(['variant_id' => $variantId], $motorData));
            }
        }

        // Electric Battery Range
        if (isset($variantData['electricFields']['battery_range'])) {
            $batteryData = array_filter($variantData['electricFields']['battery_range'], function($value) {
                return $value !== null && $value !== '';
            });
            if (!empty($batteryData)) {
                ElectricBatteryRange::create(array_merge(['variant_id' => $variantId], $batteryData));
            }
        }


    }

    private function createHybridEngineData($variantId, $variantData)
    {
        // Hybrid Engine Motor Performance
        if (isset($variantData['hybridFields']['engine_motor_performance'])) {
            $hybridData = array_filter($variantData['hybridFields']['engine_motor_performance'], function($value) {
                return $value !== null && $value !== '';
            });
            if (!empty($hybridData)) {
                HybridEngineMotorPerformance::create(array_merge(['variant_id' => $variantId], $hybridData));
            }
        }

        // Hybrid Battery Range
        if (isset($variantData['hybridFields']['battery_range'])) {
            $batteryData = array_filter($variantData['hybridFields']['battery_range'], function($value) {
                return $value !== null && $value !== '';
            });
            if (!empty($batteryData)) {
                HybridBatteryRange::create(array_merge(['variant_id' => $variantId], $batteryData));
            }
        }


    }

    private function createAdasFeatures($variantId, $adasFeatures)
    {
        $filteredFeatures = array_filter($adasFeatures, function($value) {
            return $value !== null && $value !== '';
        });

        if (!empty($filteredFeatures)) {
            AdasFeature::create(array_merge(['variant_id' => $variantId], $filteredFeatures));
        }
    }

    private function createPremiumFeatures($variantId, $premiumFeatures)
    {
        foreach ($premiumFeatures as $featureId => $value) {
            if ($value !== null && $value !== '') {
                // Convert feature name to ID if it's not numeric
                $actualFeatureId = $featureId;
                if (!is_numeric($featureId)) {
                    // Look up the feature by name to get its ID
                    $feature = PremiumFeature::where('feature_name', $featureId)->first();
                    if ($feature) {
                        $actualFeatureId = $feature->id;
                    } else {
                        // Skip this feature if we can't find it by name
                        continue;
                    }
                }
                
                CarPremiumFeatureValue::create([
                    'variant_id' => $variantId,
                    'premium_feature_id' => $actualFeatureId,
                    'value' => $value
                ]);
            }
        }
    }

    private function createCarContents($carId, $request)
    {
        $carContents = json_decode($request->input('car_contents'), true);
        
        foreach ($carContents as $contentIndex => $contentData) {
            $content = CarContent::create([
                'car_id' => $carId,
                'type' => $contentData['type'],
                'title' => $contentData['title'],
                'content' => $contentData['description'] ?? null,
                'video_url' => $contentData['video_url'] ?? null,
                'display_order' => $contentData['display_order'] ?? 0,
            ]);

            // Handle content images if any
            $contentImageKey = "content_images.{$contentIndex}";
            if ($request->has($contentImageKey)) {
                $contentImages = [];
                foreach ($request->file($contentImageKey) as $imageIndex => $imageFile) {
                    $imagePath = $imageFile->store('new-cars/car-content', 'public');
                    $contentImages[] = [
                        'url' => $imagePath,
                        'alt_text' => $contentData['title'] ?? 'Content image',
                    ];
                }
                
                // Update content with images
                $content->update([
                    'content' => array_merge($content->content ?? [], ['images' => $contentImages])
                ]);
            }
        }
    }
private function handleVariantColorImages($variantId, $request, $variantData, $brandName, $carModel, $variantIndex = 0)
{
    \Log::info("=== VARIANT COLOR IMAGES DEBUG ===");
    \Log::info("Processing variant index: {$variantIndex}, variant ID: {$variantId}");
    \Log::info("Variant data colors:", ['colors' => $variantData['colors'] ?? 'not set']);
    
    // Handle color images specific to this variant
    if (isset($variantData['colors']) && is_array($variantData['colors'])) {
        \Log::info("Found " . count($variantData['colors']) . " colors for variant {$variantIndex}");
        
        foreach ($variantData['colors'] as $colorImageIndex => $colorImageData) {
            \Log::info("Processing color {$colorImageIndex} for variant {$variantIndex}");
            \Log::info("Color data:", $colorImageData);
            
            // Create CarVarientColors record if color data is provided
            $colorId = null;
            if (isset($colorImageData['color_code'])) {
                $color = \App\Models\CarVarientColors::create([
                    'variant_id' => $variantId,
                    'color_code' => is_array($colorImageData['color_code']) ? $colorImageData['color_code'] : [$colorImageData['color_code']],
                ]);
                $colorId = $color->id;
                \Log::info("Created color record with ID: {$colorId} for variant {$variantId}");
            }
            
            // Handle color images sent as part of the color data structure
            if (isset($colorImageData['images']) && is_array($colorImageData['images'])) {
                \Log::info("Found " . count($colorImageData['images']) . " images for color {$colorImageIndex}");
                
                // The frontend sends files as arrays, so we need to access them as arrays
                $fileKey = "variant_{$variantIndex}_color_{$colorImageIndex}_images";
                \Log::info("Looking for file key: {$fileKey}");
                
                if ($request->hasFile($fileKey)) {
                    $files = $request->file($fileKey);
                    \Log::info("Found " . count($files) . " files for key: {$fileKey}");
                    
                    foreach ($files as $imageIndex => $file) {
                        $imagePath = $file->store('new-cars/variants/colors', 'public');
                        
                        $imageRecord = Images::create([
                            'car_id' => null,
                            'variant_id' => $variantId,
                            'color_id' => $colorId,
                            'url' => $imagePath,
                            'type' => 'color',
                            'alt_text' => $colorImageData['alt_text'] ?? $brandName . ' ' . $carModel . ' Color',
                            'caption' => $colorImageData['caption'] ?? 'Color Option',
                            'is_primary' => false,
                        ]);
                        
                        \Log::info("Created image record:", [
                            'id' => $imageRecord->id,
                            'variant_id' => $imageRecord->variant_id,
                            'color_id' => $imageRecord->color_id,
                            'url' => $imageRecord->url,
                            'file_key' => $fileKey,
                            'image_index' => $imageIndex
                        ]);
                    }
                } else {
                    \Log::warning("File not found for key: {$fileKey}");
                    \Log::info("Available files:", array_keys($request->allFiles()));
                }
            } else {
                \Log::warning("No images found in color data for color {$colorImageIndex}");
            }
        }
    } else {
        \Log::warning("No colors found in variant data for variant {$variantIndex}");
    }
    
    // Also handle general image_metadata that contains color type images for variants
    if ($request->has('image_metadata')) {
        $imageMetadata = json_decode($request->image_metadata, true);
        if (is_array($imageMetadata)) {
            foreach ($imageMetadata as $metadata) {
                if (isset($metadata['type']) && $metadata['type'] === 'color' && isset($metadata['variant_index']) && $metadata['variant_index'] == $variantIndex) {
                    // Create CarVarientColors record if color data is provided
                    $colorId = null;
                    if (isset($metadata['color_code'])) {
                        $color = \App\Models\CarVarientColors::create([
                            'variant_id' => $variantId,
                            'color_code' => is_array($metadata['color_code']) ? $metadata['color_code'] : [$metadata['color_code']],
                        ]);
                        $colorId = $color->id;
                    }
                    
                    $index = $metadata['index'] ?? 0;
                    $fileKey = "variant_{$variantIndex}_color_images.{$index}";
                    
                    if ($request->hasFile($fileKey)) {
                        $file = $request->file($fileKey);
                        $imagePath = $file->store('new-cars/variants/colors', 'public');
                        
                        Images::create([
                            'car_id' => null,
                            'variant_id' => $variantId,
                            'color_id' => $colorId,
                            'url' => $imagePath,
                            'type' => 'color',
                            'alt_text' => $metadata['alt_text'] ?? $brandName . ' ' . $carModel . ' Color',
                            'caption' => $metadata['caption'] ?? 'Color Option',
                            'is_primary' => false,
                        ]);
                    }
                }
            }
        }
    }
    
    \Log::info("=== END VARIANT COLOR IMAGES DEBUG ===");
}

    private function createCarWarrantyData($carId, $engineType, $request)
    {
        if (!$request->has('variants')) {
            return;
        }

        $variants = json_decode($request->input('variants'), true);
        $firstVariant = $variants[0] ?? null;
        
        if (!$firstVariant) {
            return;
        }

        switch ($engineType) {
            case 'ICE':
                if (isset($firstVariant['iceFields']['warranty_assistance'])) {
                    $warrantyData = array_filter($firstVariant['iceFields']['warranty_assistance'], function($value) {
                        return $value !== null && $value !== '';
                    });
                    if (!empty($warrantyData)) {
                        if (isset($warrantyData['roadside_assistance'])) {
                            if (is_string($warrantyData['roadside_assistance'])) {
                                $warrantyData['roadside_assistance'] = !empty($warrantyData['roadside_assistance']) && strtolower($warrantyData['roadside_assistance']) !== 'no' && strtolower($warrantyData['roadside_assistance']) !== 'false';
                            }
                        }
                        $warrantyData['car_id'] = $carId;
                        IceWarrantyAndAssistance::create($warrantyData);
                    }
                }
                break;
            case 'Electric':
                if (isset($firstVariant['electricFields']['warranty_services'])) {
                    $warrantyData = array_filter($firstVariant['electricFields']['warranty_services'], function($value) {
                        return $value !== null && $value !== '';
                    });
                    if (!empty($warrantyData)) {
                        $warrantyData['car_id'] = $carId;
                        ElectricWarrantyService::create($warrantyData);
                    }
                }
                break;
            case 'Hybrid':
                if (isset($firstVariant['hybridFields']['warranty_services'])) {
                    $warrantyData = array_filter($firstVariant['hybridFields']['warranty_services'], function($value) {
                        return $value !== null && $value !== '';
                    });
                    if (!empty($warrantyData)) {
                        $warrantyData['car_id'] = $carId;
                        HybridWarrantyService::create($warrantyData);
                    }
                }
                break;
        }
    }

    /**
     * Upload images for a car in chunks
     * POST /admin/cars/{id}/images
     */
    public function uploadImages(Request $request, $carId)
    {
        $car = Car::findOrFail($carId);
        
        $request->validate([
            'files.*' => 'required|image|mimes:jpeg,png,jpg,gif|max:10240', // 10MB per image
            'chunk_info' => 'sometimes|json'
        ]);

        $uploadedImages = [];
        
        // Process all uploaded files
        foreach ($request->allFiles() as $key => $file) {
            if (strpos($key, 'files[') === 0) {
                // Extract index from files[0], files[1], etc.
                preg_match('/files\[(\d+)\]/', $key, $matches);
                $index = $matches[1] ?? 0;
                
                $imagePath = $file->store('new-cars/showcase', 'public');
                
                $image = Images::create([
                    'car_id' => $car->id,
                    'variant_id' => null,
                    'url' => $imagePath,
                    'type' => 'showcase', // Default type for chunked uploads
                    'alt_text' => $car->brandRelation->name . ' ' . $car->model . ' Image',
                    'caption' => 'Car Showcase Image',
                    'is_primary' => false,
                ]);
                
                $uploadedImages[] = [
                    'id' => $image->id,
                    'index' => $index,
                    'url' => $image->url,
                    'full_url' => asset('storage/' . $imagePath)
                ];
            }
        }

        $this->clearCarCaches();

        return response()->json([
            'message' => 'Images uploaded successfully',
            'data' => [
                'car_id' => $car->id,
                'images' => $uploadedImages,
                'chunk_info' => $request->has('chunk_info') ? json_decode($request->chunk_info, true) : null
            ]
        ]);
    }

    /**
     * Upload content images for a car
     * POST /admin/cars/{id}/content-images
     */
    public function uploadContentImages(Request $request, $carId)
    {
        $car = Car::findOrFail($carId);
        
        $request->validate([
            'files.*' => 'required|image|mimes:jpeg,png,jpg,gif|max:10240',
            'content_index' => 'required|integer'
        ]);

        $contentIndex = $request->input('content_index');
        $uploadedImages = [];
        
        foreach ($request->allFiles() as $key => $file) {
            if (strpos($key, 'files[') === 0) {
                $imagePath = $file->store('new-cars/content', 'public');
                
                $image = Images::create([
                    'car_id' => $car->id,
                    'variant_id' => null,
                    'url' => $imagePath,
                    'type' => 'content',
                    'alt_text' => $car->brandRelation->name . ' ' . $car->model . ' Content Image',
                    'caption' => 'Content Section Image',
                    'is_primary' => false,
                    'meta' => json_encode(['content_index' => $contentIndex])
                ]);
                
                $uploadedImages[] = [
                    'id' => $image->id,
                    'url' => $image->url,
                    'full_url' => asset('storage/' . $imagePath),
                    'content_index' => $contentIndex
                ];
            }
        }

        return response()->json([
            'message' => 'Content images uploaded successfully',
            'data' => [
                'car_id' => $car->id,
                'content_index' => $contentIndex,
                'images' => $uploadedImages
            ]
        ]);
    }

    /**
     * Upload documents/PDFs for a car
     * POST /admin/cars/{id}/documents
     */
    public function uploadDocuments(Request $request, $carId)
    {
        $car = Car::findOrFail($carId);
        
        $request->validate([
            'files.*' => 'required|file|mimes:pdf,doc,docx|max:20480', // 20MB per document
        ]);

        $uploadedDocs = [];
        
        foreach ($request->allFiles() as $key => $file) {
            if (strpos($key, 'files[') === 0) {
                $docPath = $file->store('new-cars/documents', 'public');
                
                // You might want to store documents in a separate table
                // For now, storing in images table with type 'document'
                $doc = Images::create([
                    'car_id' => $car->id,
                    'variant_id' => null,
                    'url' => $docPath,
                    'type' => 'document',
                    'alt_text' => $file->getClientOriginalName(),
                    'caption' => 'Car Document',
                    'is_primary' => false,
                    'meta' => json_encode([
                        'original_name' => $file->getClientOriginalName(),
                        'file_size' => $file->getSize(),
                        'mime_type' => $file->getMimeType()
                    ])
                ]);
                
                $uploadedDocs[] = [
                    'id' => $doc->id,
                    'url' => $doc->url,
                    'full_url' => asset('storage/' . $docPath),
                    'original_name' => $file->getClientOriginalName(),
                    'size' => $file->getSize()
                ];
            }
        }

        return response()->json([
            'message' => 'Documents uploaded successfully',
            'data' => [
                'car_id' => $car->id,
                'documents' => $uploadedDocs
            ]
        ]);
    }

    /**
     * Upload brochure for a car separately
     * POST /admin/cars/{id}/brochure
     */
    public function uploadBrochure(Request $request, $carId)
    {
        $car = Car::findOrFail($carId);
        
        $request->validate([
            'brochure' => 'required|file|mimes:pdf,doc,docx|max:20480', // 20MB
        ]);

        $brochureFile = $request->file('brochure');
        $brochurePath = $brochureFile->store('new-cars/brochures', 'public');
        
        // Update the car record with the brochure path
        $car->update(['brochure' => $brochurePath]);

        $this->clearCarCaches();

        return response()->json([
            'message' => 'Brochure uploaded successfully',
            'data' => [
                'car_id' => $car->id,
                'brochure_path' => $brochurePath,
                'brochure_url' => asset('storage/' . $brochurePath),
                'original_name' => $brochureFile->getClientOriginalName(),
                'size' => $brochureFile->getSize()
            ]
        ]);
    }

    /**
     * Get upload configuration info
     * GET /admin/system/upload-config
     */
    public function getUploadConfig()
    {
        $convertToBytes = function($value) {
            $unit = strtolower(substr($value, -1));
            $value = (int) $value;
            
            switch ($unit) {
                case 'g': $value *= 1024;
                case 'm': $value *= 1024;
                case 'k': $value *= 1024;
            }
            
            return $value;
        };

        $config = [
            'upload_max_filesize' => ini_get('upload_max_filesize'),
            'post_max_size' => ini_get('post_max_size'),
            'max_execution_time' => ini_get('max_execution_time'),
            'max_input_time' => ini_get('max_input_time'),
            'memory_limit' => ini_get('memory_limit'),
            'max_file_uploads' => ini_get('max_file_uploads'),
            'max_input_vars' => ini_get('max_input_vars'),
        ];

        $postSizeBytes = $convertToBytes($config['post_max_size']);
        $uploadSizeBytes = $convertToBytes($config['upload_max_filesize']);

        return response()->json([
            'current_config' => $config,
            'analysis' => [
                'post_max_size_bytes' => $postSizeBytes,
                'upload_max_filesize_bytes' => $uploadSizeBytes,
                'post_max_size_mb' => round($postSizeBytes / 1024 / 1024, 1),
                'upload_max_filesize_mb' => round($uploadSizeBytes / 1024 / 1024, 1),
            ],
            'issues' => [
                'post_too_small' => $postSizeBytes < 50 * 1024 * 1024, // Less than 50MB
                'upload_too_small' => $uploadSizeBytes < 50 * 1024 * 1024,
            ],
            'recommendations' => [
                'use_smaller_chunks' => $postSizeBytes < 20 * 1024 * 1024,
                'max_safe_chunk_size_mb' => max(1, floor($postSizeBytes * 0.8 / 1024 / 1024)),
            ]
        ]);
    }
}
