<?php

namespace App\Http\Controllers\API\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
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

class AdminCarController extends Controller
{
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
        $query = Car::with(['bodyType', 'brandRelation'])
            ->select('id', 'brand_id', 'model', 'slug', 'manufacture_year', 
                    'status', 'is_featured', 'popularity_score', 'body_type_id', 
                    'car_type', 'created_at', 'updated_at');

        // Filter by status
        if ($request->has('filter')) {
            if ($request->filter === 'published') {
                $query->where('status', 'published');
            } elseif ($request->filter === 'editing' || $request->filter === 'draft') {
                $query->where('status', 'draft');
            }
        }

        // Search by brand or model (optimized with index)
        if ($request->has('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('model', 'like', "%{$search}%")
                    ->orWhereHas('brandRelation', function ($br) use ($search) {
                        $br->where('name', 'like', "%{$search}%");
                    });
            });
        }

        // Pagination
        $perPage = min($request->input('per_page', 30), 100); // Limit max per page
        $cars = $query->orderBy('created_at', 'desc')->paginate($perPage);

        return CarResource::collection($cars);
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

        $bodyType = BodyType::create($validated);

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
        $baseQuery = Car::select('model', 'brand_id');
            
        if ($request->has('brand_id')) {
            $baseQuery->where('brand_id', $request->brand_id);
        }
        
        if ($request->has('include_counts') && $request->include_counts) {
            // Optimized: Use single query with GROUP BY and JOIN to get counts with brand names
            $modelsWithCounts = Car::select('new_cars.model', 'new_cars.brand_id', 'brands.name as brand_name')
                ->selectRaw('COUNT(*) as count')
                ->leftJoin('brands', 'new_cars.brand_id', '=', 'brands.id')
                ->when($request->has('brand_id'), function ($query) use ($request) {
                    return $query->where('new_cars.brand_id', $request->brand_id);
                })
                ->groupBy('new_cars.model', 'new_cars.brand_id', 'brands.name')
                ->get()
                ->map(function ($car, $index) {
                    return [
                        'id' => $index + 1,
                        'name' => $car->model,
                        'brand_id' => $car->brand_id,
                        'brand_name' => $car->brand_name,
                        'count' => $car->count,
                    ];
                });
            
            return response()->json($modelsWithCounts);
        } else {
            $models = $baseQuery->with('brand:id,name')->distinct()->get()->map(function ($car) {
                return [
                    'model' => $car->model,
                    'brand_id' => $car->brand_id,
                    'brand_name' => $car->brand ? $car->brand->name : null,
                ];
            });
            return response()->json($models);
        }
    }

    /**
     * GET /admin/fuel-types
     * Get all fuel types with counts for filtering
     */
    public function getFuelTypes(Request $request)
    {
        if ($request->has('include_counts') && $request->include_counts) {
            // Optimized: Use single JOIN query to get counts
            $fuelTypeCounts = DB::table('new_cars')
                ->join('car_varients', 'new_cars.id', '=', 'car_varients.car_id')
                ->join('powertrains', 'car_varients.powertrain_id', '=', 'powertrains.id')
                ->select('powertrains.fuel_type')
                ->selectRaw('COUNT(DISTINCT new_cars.id) as count')
                ->whereNotNull('powertrains.fuel_type')
                ->groupBy('powertrains.fuel_type')
                ->get()
                ->map(function ($item, $index) {
                    return [
                        'id' => $index + 1,
                        'type' => $item->fuel_type,
                        'icon' => $this->getFuelTypeIcon($item->fuel_type),
                        'count' => $item->count,
                    ];
                });
            
            return response()->json($fuelTypeCounts);
        } else {
            $fuelTypes = Powertrain::select('fuel_type')
                ->distinct()
                ->whereNotNull('fuel_type')
                ->orderBy('fuel_type')
                ->get();
            
            return response()->json($fuelTypes);
        }
    }

    /**
     * GET /admin/years
     * Get all manufacture years with counts for filtering
     */
    public function getYears(Request $request)
    {
        if ($request->has('include_counts') && $request->include_counts) {
            // Optimized: Use single query to get counts
            $yearCounts = Car::select('manufacture_year')
                ->selectRaw('COUNT(*) as count')
                ->whereNotNull('manufacture_year')
                ->groupBy('manufacture_year')
                ->orderBy('manufacture_year', 'desc') // Show newest years first
                ->get()
                ->map(function ($item, $index) {
                    return [
                        'id' => $index + 1,
                        'year' => $item->manufacture_year,
                        'count' => $item->count,
                    ];
                });
            
            return response()->json($yearCounts);
        } else {
            $years = Car::select('manufacture_year')
                ->distinct()
                ->whereNotNull('manufacture_year')
                ->orderBy('manufacture_year', 'desc')
                ->get()
                ->map(function ($item) {
                    return ['year' => $item->manufacture_year];
                });
            
            return response()->json($years);
        }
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
        $powertrains = Powertrain::orderBy('fuel_type')->get();
        return response()->json($powertrains);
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

        $brand = Brand::create([
            'name' => $validated['name'],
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
    public function store(Request $request)
    {
        $validated = $request->validate([
            'model' => 'required|string|max:191',
            'brand_id' => 'required|exists:brands,id',
            'manufacture_year' => 'required|integer|min:1900|max:' . (date('Y') + 5),
            'manufacture_company' => 'required|string|max:191',
            'warranty_period' => 'nullable|string|max:100',
            'payment_mode' => 'nullable|string|max:100',
            'descriptions' => 'nullable|string',
            'is_upcoming' => 'boolean',
            'launch_date' => 'nullable|date',
            'is_featured' => 'boolean',
            'status' => 'required|in:published,editing',
            'popularity_score' => 'integer|min:0',
            'body_type_id' => 'required|exists:body_types,id',
            'engine_type' => 'required|in:ICE,Electric,Hybrid',
            'variants' => 'required|json',
            'powertrains' => 'nullable|json', // Array of powertrain data if needed
            'brochure' => 'nullable|file|mimes:pdf,doc,docx|max:10240',
            'cover_image' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:5120',
            'image_metadata' => 'nullable|json',
            'car_contents' => 'nullable|json',
        ]);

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
                'launch_date' => $validated['launch_date'],
                'is_featured' => $validated['is_featured'] ?? false,
                'status' => $validated['status'],
                'popularity_score' => $validated['popularity_score'] ?? 0,
                'brochure' => $brochurePath,
            ]);

            // Create variants with all related data
            if ($request->has('variants')) {
                $variants = json_decode($request->variants, true);
                foreach ($variants as $variantData) {
                    // Ensure powertrain_id is provided (required by database)
                    if (empty($variantData['powertrain_id'])) {
                        throw new \Exception("Powertrain ID is required for variant: {$variantData['variant_name']}");
                    }

                    // Create the main variant record
                    $variant = CarVarient::create([
                        'car_id' => $car->id,
                        'variant_name' => $variantData['variant_name'],
                        'powertrain_id' => $variantData['powertrain_id'], // Required field
                        'price' => $variantData['price'],
                        'is_available_in_nepal' => (bool)$variantData['is_available_in_nepal'],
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
                    $this->handleVariantColorImages($variant->id, $request, $variantData, $brand->name, $car->model);
                }
            }

            // Handle car images with proper categorization
            if ($request->has('image_metadata')) {
                $imageMetadata = json_decode($request->image_metadata, true);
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

            DB::commit();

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
    public function update(Request $request, $id)
    {
        $car = Car::findOrFail($id);

        $validated = $request->validate([
            'model' => 'sometimes|required|string|max:191',
            'brand_id' => 'sometimes|required|exists:brands,id',
            'status' => 'sometimes|required|in:published,draft',
            // Add other fields you allow editing
        ]);

        $car->update($validated);

        return response()->json([
            'message' => 'Car updated successfully.',
            'data' => $car
        ]);
    }

    /**
     * DELETE /admin/cars/{id}
     * Delete a car
     */
    public function destroy($id)
    {
        $car = Car::findOrFail($id);
        $car->delete();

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
        $car = Car::findOrFail($id);

        return response()->json([
            'data' => $car
        ]);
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
            $engineData = array_filter($variantData['iceFields']['engine_performance'], function($value) {
                return $value !== null && $value !== '';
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

        // ICE Warranty & Assistance
        if (isset($variantData['iceFields']['warranty_assistance'])) {
            $warrantyData = array_filter($variantData['iceFields']['warranty_assistance'], function($value) {
                return $value !== null && $value !== '';
            });
            if (!empty($warrantyData)) {
                IceWarrantyAndAssistance::create(array_merge(['variant_id' => $variantId], $warrantyData));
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

        // Electric Warranty Services
        if (isset($variantData['electricFields']['warranty_services'])) {
            $warrantyData = array_filter($variantData['electricFields']['warranty_services'], function($value) {
                return $value !== null && $value !== '';
            });
            if (!empty($warrantyData)) {
                ElectricWarrantyService::create(array_merge(['variant_id' => $variantId], $warrantyData));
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

        // Hybrid Warranty Services
        if (isset($variantData['hybridFields']['warranty_services'])) {
            $warrantyData = array_filter($variantData['hybridFields']['warranty_services'], function($value) {
                return $value !== null && $value !== '';
            });
            if (!empty($warrantyData)) {
                HybridWarrantyService::create(array_merge(['variant_id' => $variantId], $warrantyData));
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
                CarPremiumFeatureValue::create([
                    'variant_id' => $variantId,
                    'premium_feature_id' => $featureId,
                    'value' => $value
                ]);
            }
        }
    }

    private function createCarContents($carId, $request)
    {
        $carContents = json_decode($request->car_contents, true);
        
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

    private function handleVariantColorImages($variantId, $request, $variantData, $brandName, $carModel)
    {
        // Handle color images specific to this variant
        if (isset($variantData['color_images']) && is_array($variantData['color_images'])) {
            foreach ($variantData['color_images'] as $colorImageIndex => $colorImageData) {
                $fileKey = "variant_color_images.{$variantId}.{$colorImageIndex}";
                
                if ($request->hasFile($fileKey)) {
                    $file = $request->file($fileKey);
                    $imagePath = $file->store('new-cars/variants/colors', 'public');
                    
                    Images::create([
                        'car_id' => null, // Color images are NOT connected to car
                        'variant_id' => $variantId, // Color images are connected to variant only
                        'url' => $imagePath,
                        'type' => 'color',
                        'alt_text' => $colorImageData['alt_text'] ?? $brandName . ' ' . $carModel . ' Color',
                        'caption' => $colorImageData['caption'] ?? 'Color Option',
                        'is_primary' => false, // Color images are never primary
                    ]);
                }
            }
        }

        // Also handle general image_metadata that contains color type images for variants
        if ($request->has('image_metadata')) {
            $imageMetadata = json_decode($request->image_metadata, true);
            foreach ($imageMetadata as $metadata) {
                if ($metadata['type'] === 'color' && isset($metadata['variant_id']) && $metadata['variant_id'] == $variantId) {
                    $index = $metadata['index'];
                    $fileKey = "car_images.{$index}";
                    
                    if ($request->hasFile($fileKey)) {
                        $file = $request->file($fileKey);
                        $imagePath = $file->store('new-cars/variants/colors', 'public');
                        
                        Images::create([
                            'car_id' => null, // Color images are NOT connected to car
                            'variant_id' => $variantId, // Color images are connected to variant only
                            'url' => $imagePath,
                            'type' => 'color',
                            'alt_text' => $metadata['alt_text'] ?? $brandName . ' ' . $carModel . ' Color',
                            'caption' => $metadata['caption'] ?? 'Color Option',
                            'is_primary' => false, // Color images are never primary
                        ]);
                    }
                }
            }
        }
    }
}
