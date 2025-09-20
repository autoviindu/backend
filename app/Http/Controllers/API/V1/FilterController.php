<?php

namespace App\Http\Controllers\API\V1;

use App\Http\Controllers\Controller;
use App\Models\NewCars;
use App\Models\UsedCars;
use App\Models\Brand;
use App\Models\BodyType;
use App\Models\Blog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;

class FilterController extends Controller
{
    private function getVariantPrices($car, $minPrice = null, $maxPrice = null)
    {
        $variants = $car->carVarients;
        
        // Apply price filtering if specified
        if ($minPrice !== null || $maxPrice !== null) {
            $variants = $variants->filter(function ($variant) use ($minPrice, $maxPrice) {
                $price = $variant->price;
                if ($minPrice !== null && $price < $minPrice) return false;
                if ($maxPrice !== null && $price > $maxPrice) return false;
                return true;
            });
        }
        
        $variantPrices = $variants->pluck('price')->filter()->toArray();
        $highestPrice = count($variantPrices) ? max($variantPrices) : null;
        $lowestPrice = count($variantPrices) > 1 ? min($variantPrices) : null;
        return [$highestPrice, $lowestPrice];
    }

    private function mapVariant($variant, $carType)
    {
        return [
            'id' => $variant->id,
            'car_id' => $variant->car_id,
            'variant_name' => $variant->variant_name,
            'varient_name' => $variant->variant_name, // Keep for backward compatibility
            'price' => $variant->price,
            'is_available_in_nepal' => $variant->is_available_in_nepal,
            'chassis_spec' => optional($variant->CarChassisSpec)?->makeHidden(['created_at', 'updated_at']),
            'comfort_convenience' => optional($variant->CarComfortConvenience)?->makeHidden(['created_at', 'updated_at']),
            'dimension' => optional($variant->CarDimension)?->makeHidden(['created_at', 'updated_at']),
            'exterior_interior' => optional($variant->CarExteriorInterior)?->makeHidden(['created_at', 'updated_at']),
            'safety_feature' => optional($variant->CarSafetyFeature)?->makeHidden(['created_at', 'updated_at']),
            'infotainment' => optional($variant->CarTechnologyInfotainment)?->makeHidden(['created_at', 'updated_at']),
            'adas_feature' => optional($variant->AdasFeature)?->makeHidden(['created_at', 'updated_at']),
            'colors' => $variant->CarColors->map(function ($color) {
                return [
                    'id' => $color->id,
                    'color_code' => $color->color_code,
                    'images' => $color->images->map(function ($img) {
                        return [
                            'image_path' => $img->url ? url('storage/' . $img->url) : null,
                            'type' => $img->type,
                            'alt_text' => $img->alt_text,
                        ];
                    })->values(),
                ];
            })->values(),
            'fuel_type' => $variant->fuel_type ?? optional($variant->powertrain)?->fuel_type, // Use separate field first, fallback to powertrain
            'powertrain_name' => $variant->powertrain_name ?? optional($variant->powertrain)?->transmission_type, // Use separate field first, fallback to powertrain
            'premium_features' => collect($variant->CarPremiumFeatureValue)->map(function ($pfv) {
                $pf = $pfv->premiumFeature;
                return [
                    'value' => $pfv->value,
                    'category' => $pf?->category,
                    'feature_name' => $pf?->feature_name,
                    'data_type' => $pf?->data_type,
                    'svg_image_location' => $pf?->svg_image_location,
                ];
            })->values(),
            'ice_engine' => $carType === 'ICE' ? optional($variant->IceEngineAndPerformance)?->makeHidden(['created_at', 'updated_at']) : null,
            'ice_fuel' => $carType === 'ICE' ? optional($variant->IceFuelAndEmission)?->makeHidden(['created_at', 'updated_at']) : null,
            'ice_transmission' => $carType === 'ICE' ? optional($variant->IceTransmissionAndDrivetrain)?->makeHidden(['created_at', 'updated_at']) : null,
            'ev_motor' => $carType === 'Electric' ? optional($variant->ElectricMotorPerformance)?->makeHidden(['created_at', 'updated_at']) : null,
            'ev_battery' => $carType === 'Electric' ? optional($variant->ElectricBatteryRange)?->makeHidden(['created_at', 'updated_at']) : null,
            'hybrid_motor' => $carType === 'Hybrid' ? optional($variant->HybridEngineMotorPerformance)?->makeHidden(['created_at', 'updated_at']) : null,
            'hybrid_battery' => $carType === 'Hybrid' ? optional($variant->HybridBatteryRange)?->makeHidden(['created_at', 'updated_at']) : null,
        ];
    }

    private function mapSimpleCar($car)
    {
        [$highestPrice, $lowestPrice] = $this->getVariantPrices($car);

        $image = collect($car->images)->where('type', 'exterior')->first();

        return [
            'id' => $car->id,
            'body_type' => optional($car->bodyType)->type ?? '',
            'brand' => $car->brandRelation?->name ?? 'Unknown Brand',
            'model' => $car->model,
            'car_type' => $car->car_type,
            'highestPrice' => $highestPrice,
            'lowestPrice' => $lowestPrice,
            'image_path' => $image ? url('storage/' . $image->url) : null,
        ];
    }

    private function mapBlog($blog)
    {
        // Get the categories collection (should already be eager loaded for best performance)
        $categories = $blog->categories;
        $tags = $blog->tags;

        // Pick primary category: news > reviews > any
        $mainCategory = $categories->first(function ($cat) {
            return strtolower($cat->slug) === 'news';
        }) ?: $categories->first(function ($cat) {
            return strtolower($cat->slug) === 'reviews';
        }) ?: $categories->first();

        $blogCategory = null;
        if ($mainCategory) {
            $blogCategory = [
                'id' => $mainCategory->id,
                'name' => $mainCategory->name,
                'slug' => $mainCategory->slug,
                'color' => $mainCategory->color,
            ];
        }

        // Map all categories
        $allCategories = $categories->map(function ($cat) {
            return [
                'id' => $cat->id,
                'name' => $cat->name,
                'slug' => $cat->slug,
                'color' => $cat->color,
            ];
        })->values();

        // Map all tags
        $allTags = $tags->map(function ($tag) {
            return [
                'id' => $tag->id,
                'name' => $tag->name,
                'slug' => $tag->slug,
                'color' => $tag->color,
            ];
        })->values();

        return [
            'id' => $blog->id,
            'title' => $blog->title,
            'slug' => $blog->slug,
            'excerpt' => $blog->excerpt ?: $blog->getExcerptOrContentAttribute(),
            'cover_image' => $blog->cover_image ? url('storage/' . $blog->cover_image) : null,
            'type' => $blog->type, // article, review, news, guide, video
            'status' => $blog->status,
            'featured' => $blog->featured,
            'view_count' => $blog->view_count,
            'reading_time' => $blog->reading_time,
            'author_name' => $blog->author_name ?? $blog->user?->name ?? 'Unknown',
            'published_at' => $blog->published_at ? $blog->published_at->format('M d, Y') : ($blog->created_at ? $blog->created_at->format('M d, Y') : null),
            'created_at' => $blog->created_at ? $blog->created_at->format('M d, Y') : null,
            'external_url' => $blog->external_url,
            'category' => $blogCategory, // Primary category for compatibility
            'categories' => $allCategories, // All categories
            'tags' => $allTags, // All tags
            'seo_title' => $blog->seo_title,
            'seo_description' => $blog->seo_description,
        ];
    }

    public function fetchNewCarDetails(string $brand, string $model): JsonResponse
    {
        $car = NewCars::with([
            'bodyType:id,type',
            'brandRelation:id,name',
            'images:id,car_id,type,alt_text,url',
            'carContents' => function ($q) {
                $q->orderBy('display_order');
            },
            // Eager load only necessary fields for performance!
            'carVarients.CarChassisSpec',
            'carVarients.CarComfortConvenience',
            'carVarients.CarDimension',
            'carVarients.CarExteriorInterior',
            'carVarients.CarSafetyFeature',
            'carVarients.CarTechnologyInfotainment',
            'carVarients.ElectricBatteryRange',
            'carVarients.ElectricMotorPerformance',
            'carVarients.HybridBatteryRange',
            'carVarients.HybridEngineMotorPerformance',
            'carVarients.IceEngineAndPerformance',
            'carVarients.IceFuelAndEmission',
            'carVarients.IceTransmissionAndDrivetrain',
            'carVarients.powertrain',
            'carVarients.AdasFeature',
            'carVarients.CarColors.images',
            'carVarients.CarPremiumFeatureValue.premiumFeature',
            'hybridWarrantyService',
            'electricWarrantyService',
            'iceWarrantyAndAssistance',
            'blogs' => function ($q) {
                $q->where('status', 'published')
                    ->with(['categories', 'tags', 'user'])
                    ->orderBy('created_at', 'desc');
            }
        ])
            ->where('slug', "{$brand}-{$model}")
            ->first();

        if (!$car) {
            return response()->json(['message' => 'Car not found'], 404);
        }

        
                // Debug: Log car data to see if colors are loaded
                \Log::info('Car data with variants', [
                    'car_id' => $car->id,
                    'car_model' => $car->model,
                    'variants_count' => $car->carVarients->count(),
                    'variants' => $car->carVarients->map(function ($variant) {
                        return [
                            'variant_id' => $variant->id,
                            'colors_count' => $variant->CarColors->count(),
                            'colors' => $variant->CarColors->map(function ($color) {
                                return [
                                    'color_id' => $color->id,
                                    'color_code' => $color->color_code,
                                    'images_count' => $color->images->count(),
                                    'images' => $color->images->pluck('url'),
                                ];
                            }),
                        ];
                    }),
                ]);
        $carType = $car->car_type;
        $body_type_id = $car->body_type_id;

        $warranty_and_services = match ($carType) {
            'ICE' => $car->iceWarrantyAndAssistance?->makeHidden(['created_at', 'updated_at']),
            'Hybrid' => $car->hybridWarrantyService?->makeHidden(['created_at', 'updated_at']),
            'Electric' => $car->electricWarrantyService?->makeHidden(['created_at', 'updated_at']),
            default => null,
        };

        $carVariants = $car->carVarients->map(fn($v) => $this->mapVariant($v, $carType))->values();

        [$highestPrice, $lowestPrice] = $this->getVariantPrices($car);

        $featuredCars = NewCars::with(['bodyType:id,type', 'brandRelation:id,name', 'images:id,car_id,url,type', 'carVarients:id,car_id,price'])
            ->orderBy('created_at', 'desc')
            ->limit(3)
            ->get()
            ->map(fn($c) => $this->mapSimpleCar($c))->values();

        $similarCars = NewCars::with(['bodyType:id,type', 'brandRelation:id,name', 'images:id,car_id,url,type', 'carVarients:id,car_id,price'])
            ->where('id', '!=', $car->id)
            ->where('car_type', $carType)
            ->where('body_type_id', $body_type_id)
            ->orderBy('created_at', 'desc')
            ->limit(3)
            ->get()
            ->map(fn($c) => $this->mapSimpleCar($c))->values();

        $blogs = $car->blogs->map(fn($blog) => $this->mapBlog($blog))->values();

        // Images
        $images = $car->images->map(function ($image) {
            return [
                'image_path' => $image->url ? url('storage/' . $image->url) : null,
                'type' => $image->type,
                'alt_text' => $image->alt_text,
            ];
        })->values();

        // Robust car content sections
        $carContents = $car->carContents->map(function ($content) {
            return [
                'type' => $content->type,
                'title' => $content->title,
                'content' => $content->content,
                'video_url' => $content->video_url,
                'display_order' => $content->display_order,
            ];
        });

        // Main API response
        return response()->json([
            'id' => $car->id,
            'brand' => $car->brandRelation?->name ?? 'Unknown Brand',
            'model' => $car->model,
            'manufacture_year' => $car->manufacture_year,
            'manufacture_company' => $car->manufacture_company,
            'warranty_period' => $car->warranty_period,
            'brochure' => $car->brochure,
            'descriptions' => $car->descriptions,
            'car_type' => $car->car_type,
            'body_type' => $car->bodyType?->type ?? null,
            'images' => $images,
            'highestPrice' => $highestPrice,
            'lowestPrice' => $lowestPrice,
            'car_variants' => $carVariants,
            'variant_selection_enabled' => $carVariants->count() > 1, // Enable selection only if multiple variants
            'default_variant_id' => $carVariants->first()['id'] ?? null, // Default to first variant
            'warranty_and_services' => $warranty_and_services,
            'featured_cars' => $featuredCars,
            'similar_cars' => $similarCars,
            'blogs' => $blogs,
            'car_contents' => $carContents, // sorted by display_order

        ]);
    }


    public function postCarComparison(Request $request): JsonResponse
    {
        $left = $request->input('left');
        $right = $request->input('right');

        if (!$left || !$right) {
            return response()->json(['error' => 'Both cars required.'], 400);
        }

        // Get cars
        $leftCar = NewCars::with([
            'bodyType',
            'brandRelation',
            'carVarients.CarChassisSpec',
            'carVarients.CarComfortConvenience',
            'carVarients.CarDimension',
            'carVarients.CarExteriorInterior',
            'carVarients.CarSafetyFeature',
            'carVarients.CarTechnologyInfotainment',
            'carVarients.ElectricBatteryRange',
            'carVarients.ElectricMotorPerformance',
            'carVarients.HybridBatteryRange',
            'carVarients.HybridEngineMotorPerformance',
            'carVarients.IceEngineAndPerformance',
            'carVarients.IceFuelAndEmission',
            'carVarients.IceTransmissionAndDrivetrain',
            'carVarients.powertrain',
            'carVarients.AdasFeature',
            'carVarients.CarColors.images',
            'carVarients.CarPremiumFeatureValue.premiumFeature',
            'iceWarrantyAndAssistance',
            'electricWarrantyService',
            'hybridWarrantyService',
        ])->where('slug', $left['car_slug'] ?? '')->first();

        $rightCar = NewCars::with([
            'bodyType',
            'brandRelation',
            'carVarients.CarChassisSpec',
            'carVarients.CarComfortConvenience',
            'carVarients.CarDimension',
            'carVarients.CarExteriorInterior',
            'carVarients.CarSafetyFeature',
            'carVarients.CarTechnologyInfotainment',
            'carVarients.ElectricBatteryRange',
            'carVarients.ElectricMotorPerformance',
            'carVarients.HybridBatteryRange',
            'carVarients.HybridEngineMotorPerformance',
            'carVarients.IceEngineAndPerformance',
            'carVarients.IceFuelAndEmission',
            'carVarients.IceTransmissionAndDrivetrain',
            'carVarients.powertrain',
            'carVarients.AdasFeature',
            'carVarients.CarColors.images',
            'carVarients.CarPremiumFeatureValue.premiumFeature',
            'iceWarrantyAndAssistance',
            'electricWarrantyService',
            'hybridWarrantyService',
        ])->where('slug', $right['car_slug'] ?? '')->first();

        if (!$leftCar || !$rightCar) {
            return response()->json(['error' => 'Car not found'], 404);
        }

        $makeCleanData = function ($car, $variantId = null) {
            $carType = $car->car_type;
            $carVariants = $car->carVarients->map(fn($v) => $this->mapVariant($v, $carType))->values();
            return [
                'brand' => $car->brandRelation?->name ?? 'Unknown Brand',
                'model' => $car->model,
                'manufacture_year' => $car->manufacture_year,
                'manufacture_company' => $car->manufacture_company,
                'warranty_period' => $car->warranty_period,
                'brochure' => $car->brochure,
                'descriptions' => $car->descriptions,
                'car_type' => $car->car_type,
                'body_type' => $car->bodyType?->type ?? null,
                'body_type_id' => $car->body_type_id,
                'highestPrice' => $carVariants->max('price'),
                'lowestPrice' => $carVariants->min('price'),
                'car_variants' => $carVariants,
                'warranty_and_services' => match ($carType) {
                    'ICE' => $car->iceWarrantyAndAssistance?->makeHidden(['created_at', 'updated_at']),
                    'Hybrid' => $car->hybridWarrantyService?->makeHidden(['created_at', 'updated_at']),
                    'Electric' => $car->electricWarrantyService?->makeHidden(['created_at', 'updated_at']),
                    default => null,
                },
            ];
        };

        $leftData = $makeCleanData($leftCar, $left['variant_id'] ?? null);
        $rightData = $makeCleanData($rightCar, $right['variant_id'] ?? null);

        if (!$leftData || !$rightData) {
            return response()->json(['error' => 'Variant not found'], 404);
        }

        return response()->json([
            'left' => $leftData,
            'right' => $rightData,
        ]);
    }

    public function getCarList(): JsonResponse
    {
        $cars = NewCars::with([
            'images' => function ($query) {
                $query->where('type', 'exterior');
            },
            'carVarients',
            'brandRelation'
        ])->get();

        $list = $cars->map(function ($car) {
            $image = $car->images->first()
                ?: $car->images()->first();

            $coverImage = $image
                ? url('storage/' . $image->url)
                : url('/images/fallback.jpg');

            return [
                'id' => $car->id,
                'brand' => $car->brandRelation?->name ?? 'Unknown Brand',
                'model' => $car->model,
                'slug' => $car->slug,
                'cover_image' => $coverImage,
                'variants' => $car->carVarients->map(function ($variant) {
                    return [
                        'id' => $variant->id,
                        'name' => $variant->variant_name,
                        'price' => $variant->price,
                    ];
                })->values(),
            ];
        })->values();

        return response()->json($list);
    }


    public function GetFilteredCarsDetails(Request $request): JsonResponse
    {
        // Generate robust cache key based on all filter parameters
        $cacheKey = $this->generateCacheKey($request);
        
        return Cache::remember($cacheKey, 300, function () use ($request) {
            // Build the base query with optimized relationships
            $query = $this->buildOptimizedBaseQuery();
            
            // Apply all filters
            $query = $this->applyFilters($query, $request);
            
            // Apply sorting
            $query = $this->applySorting($query, $request);
            
            // Get paginated results
            $perPage = min($request->get('limit', $request->get('per_page', 12)), 50);
            $page = $request->get('page', 1);
            $cars = $query->paginate($perPage, ['*'], 'page', $page);
            
            // Format the results efficiently
            $formattedCars = $this->formatCarsForResponse($cars->getCollection(), $request);
            
            // Generate filter options if requested
            $filterOptions = $this->generateFilterOptions($request);
            
            return response()->json([
                'cars' => $formattedCars,
                'total' => $cars->total(),
                'current_page' => $cars->currentPage(),
                'last_page' => $cars->lastPage(),
                'per_page' => $cars->perPage(),
                'from' => $cars->firstItem(),
                'to' => $cars->lastItem(),
                'page' => $cars->currentPage(),
                'totalPages' => $cars->lastPage(),
                'filters' => [
                    'appliedCount' => $this->countAppliedFilters($request),
                    'availableOptions' => $filterOptions,
                ],
            ]);
        });
    }

    /**
     * Build optimized base query with selective field loading
     */
    private function buildOptimizedBaseQuery()
    {
        return NewCars::select([
            'id', 'brand_id', 'body_type_id', 'model', 'slug', 'manufacture_year',
            'car_type', 'is_featured', 'is_upcoming', 'popularity_score', 'created_at'
        ])
        ->with([
            'carVarients:id,car_id,price,powertrain_id',
            'carVarients.powertrain:id,fuel_type',
            'bodyType:id,type',
            'brandRelation:id,name',
            'images' => function ($q) {
                $q->select('id', 'car_id', 'url', 'type', 'is_primary')
                  ->where(function ($query) {
                      $query->where('is_primary', true)->orWhere('type', 'exterior');
                  })
                  ->limit(1);
            }
        ]);
    }

    /**
     * Apply all filters to the query
     */
    private function applyFilters($query, Request $request)
    {
        $query = $this->applySearchFilter($query, $request);
        $query = $this->applyBasicFilters($query, $request);
        $query = $this->applyPriceFilters($query, $request);
        $query = $this->applyAdvancedFilters($query, $request);
        
        return $query;
    }

    /**
     * Apply search filter
     */
    private function applySearchFilter($query, Request $request)
    {
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('model', 'like', "%{$search}%")
                  ->orWhereHas('brandRelation', function ($br) use ($search) {
                      $br->where('name', 'like', "%{$search}%");
                  })
                  ->orWhere('model', 'like', "%{$search}%")
                  ->orWhere('manufacture_company', 'like', "%{$search}%");
            });
        }
        
        return $query;
    }

    /**
     * Apply basic filters (brand, model, body_type, fuel_type, year, transmission)
     */
    private function applyBasicFilters($query, Request $request)
    {
        // Brand filter
        if ($request->filled('brand')) {
            $brands = $this->parseFilterParam($request->brand);
            if (!empty($brands)) {
                $query->whereHas('brandRelation', function ($br) use ($brands) {
                    $br->whereIn('name', $brands);
                });
            }
        }
        
        // Model filter
        if ($request->filled('model')) {
            $models = $this->parseFilterParam($request->model);
            if (!empty($models)) {
                $query->whereIn('model', $models);
            }
        }
        
        // Body type filter
        if ($request->filled('body_type')) {
            $bodyTypes = $this->parseFilterParam($request->body_type);
            if (!empty($bodyTypes)) {
                $allNumeric = collect($bodyTypes)->every(fn($value) => is_numeric($value));
                
                if ($allNumeric) {
                    $query->whereIn('body_type_id', $bodyTypes);
                } else {
                    $query->whereHas('bodyType', function ($q) use ($bodyTypes) {
                        $q->whereIn('type', $bodyTypes);
                    });
                }
            }
        }
        
        // Car type filter (ICE, Electric, Hybrid)
        if ($request->filled('car_type')) {
            $carTypes = $this->parseFilterParam($request->car_type);
            if (!empty($carTypes)) {
                $query->whereIn('car_type', $carTypes);
            }
        }
        
        // Fuel type filter (separate from car_type)
        if ($request->filled('fuel_type')) {
            $fuelTypes = $this->parseFilterParam($request->fuel_type);
            if (!empty($fuelTypes)) {
                $query->whereHas('carVarients', function ($q) use ($fuelTypes) {
                    $q->where(function ($subQ) use ($fuelTypes) {
                        $subQ->whereIn('fuel_type', $fuelTypes)
                             ->orWhereHas('powertrain', function ($pq) use ($fuelTypes) {
                                 $pq->whereIn('fuel_type', $fuelTypes);
                             });
                    });
                });
            }
        }
        
        // Powertrain filter (new separate field)
        if ($request->filled('powertrain')) {
            $powertrains = $this->parseFilterParam($request->powertrain);
            if (!empty($powertrains)) {
                $query->whereHas('carVarients', function ($q) use ($powertrains) {
                    $q->whereIn('powertrain_name', $powertrains);
                });
            }
        }
        
        // Year filter
        if ($request->filled('year') || $request->filled('manufacture_year')) {
            $years = $this->parseFilterParam($request->year ?? $request->manufacture_year);
            if (!empty($years)) {
                $query->whereIn('manufacture_year', $years);
            }
        }
        
        // Transmission filter
        if ($request->filled('transmission')) {
            $transmissions = $this->parseFilterParam($request->transmission);
            if (!empty($transmissions)) {
                $query->whereHas('carVarients.powertrain', function ($q) use ($transmissions) {
                    $q->whereIn('transmission_type', $transmissions);
                });
            }
        }
        
        // Condition filter
        if ($request->filled('condition') && $request->condition === 'used') {
            $query->where('condition', 'used');
        }
        
        return $query;
    }

    /**
     * Apply price filters
     */
    private function applyPriceFilters($query, Request $request)
    {
        if ($request->filled('min_price')) {
            $query->whereHas('carVarients', function ($q) use ($request) {
                $q->where('price', '>=', $request->min_price);
            });
        }
        
        if ($request->filled('max_price')) {
            $query->whereHas('carVarients', function ($q) use ($request) {
                $q->where('price', '<=', $request->max_price);
            });
        }
        
        return $query;
    }

    /**
     * Apply advanced filters (featured, upcoming, features)
     */
    private function applyAdvancedFilters($query, Request $request)
    {
        // Featured filter
        if ($request->filled('featured') || $request->filled('is_featured')) {
            $featured = $request->filled('featured') ? $request->featured : ($request->filled('is_featured') ? $request->is_featured : false);
            if ($featured === 'true' || $featured === true || $featured === 1) {
                $query->where('is_featured', true);
            } else {
                $query->where('is_featured', false);
            }
        }
        // If no featured parameter is provided, show all cars (both featured and non-featured)

        // Upcoming filter
        if ($request->filled('is_upcoming')) {
            if ($request->is_upcoming === 'true' || $request->is_upcoming === true || $request->is_upcoming === 1) {
                $query->where('is_upcoming', true);
            } else {
                $query->where('is_upcoming', false);
            }
        }
        // If no upcoming parameter is provided, show all cars (both upcoming and available)

        // Features filter
        if ($request->filled('features')) {
            $features = is_array($request->features) ? $request->features : explode(',', $request->features);
            $query->whereHas('carVarients.CarPremiumFeatureValue.premiumFeature', function ($q) use ($features) {
                $q->whereIn('feature_name', $features);
            });
        }
        
        return $query;
    }

    /**
     * Apply sorting to the query
     */
    private function applySorting($query, Request $request)
    {
        $sortBy = $request->get('sort_by', 'popularity');
        
        switch ($sortBy) {
            case 'price_asc':
                $query->join('car_variants as cv', 'new_cars.id', '=', 'cv.car_id')
                      ->orderBy('cv.price', 'asc')
                      ->select('new_cars.*')
                      ->distinct();
                break;
            case 'price_desc':
                $query->join('car_variants as cv', 'new_cars.id', '=', 'cv.car_id')
                      ->orderBy('cv.price', 'desc')
                      ->select('new_cars.*')
                      ->distinct();
                break;
            case 'year_desc':
                $query->orderBy('manufacture_year', 'desc');
                break;
            case 'year_asc':
                $query->orderBy('manufacture_year', 'asc');
                break;
            case 'popularity':
            default:
                $query->orderByDesc('popularity_score')
                      ->orderBy('created_at', 'desc');
                break;
        }
        
        return $query;
    }

    /**
     * Format cars collection for API response
     */
    private function formatCarsForResponse($cars, Request $request)
    {
        $formattedCars = $cars->map(function ($car) use ($request) {
            return $this->formatSingleCar($car, $request);
        });

        // Filter out null cars (cars with no variants in price range)
        return $formattedCars->filter()->values();
    }

    /**
     * Format a single car for API response
     */
    private function formatSingleCar($car, Request $request)
    {
        // Get primary image or first exterior image
        $primaryImage = $car->images->where('is_primary', true)->first();
        $exteriorImage = $car->images->where('type', 'exterior')->first();
        $img = $primaryImage ?? $exteriorImage ?? $car->images->first();

        // Get price from variants - filter variants by price range if specified
        $variants = $car->carVarients;
        
        // Apply price filtering to variants if price range is specified
        if ($request->filled('min_price') || $request->filled('max_price')) {
            $variants = $this->filterVariantsByPrice($variants, $request);
            
            // Skip this car if no variants match the price range
            if ($variants->isEmpty()) {
                return null;
            }
        }
        
        $variantPrices = $variants->pluck('price')->filter()->toArray();
        
        if (empty($variantPrices)) {
            return null; // Skip if no valid variants
        }
        
        $priceInfo = $this->calculatePriceInfo($variantPrices, $request);
        $fuelType = $variants->first()?->powertrain?->fuel_type ?? 'Petrol';
        
        return [
            'id' => $car->id,
            'brand' => $car->brandRelation?->name ?? 'Unknown Brand',
            'model' => $car->model,
            'year' => $car->manufacture_year ?? 2023,
            'price' => $priceInfo['mainPrice'],
            'startingPrice' => $priceInfo['lowestPrice'],
            'startingFromText' => "Starting from ₹" . number_format($priceInfo['lowestPrice'], 0, '.', ','),
            'originalPrice' => $priceInfo['highestPrice'],
            'priceRange' => $priceInfo['priceRange'],
            'pricingInfo' => $priceInfo['pricingInfo'],
            'bodyType' => $car->bodyType?->type ?? '',
            'fuelType' => $fuelType,
            'transmission' => 'Manual',
            'condition' => 'new',
            'engine' => null,
            'mileage' => null,
            'images' => $img ? [url('storage/' . $img->url)] : ['/placeholder-car.jpg'],
            'features' => [],
            'slug' => $car->slug,
            'isUpcoming' => (bool) $car->is_upcoming,
            'isFeatured' => (bool) $car->is_featured,
            'dealerInfo' => null,
        ];
    }

    /**
     * Filter variants by price range
     */
    private function filterVariantsByPrice($variants, Request $request)
    {
        $minPrice = $request->get('min_price');
        $maxPrice = $request->get('max_price');
        
        return $variants->filter(function ($variant) use ($minPrice, $maxPrice) {
            $price = $variant->price;
            if ($minPrice && $price < $minPrice) return false;
            if ($maxPrice && $price > $maxPrice) return false;
            return true;
        });
    }

    /**
     * Calculate price information for a car
     */
    private function calculatePriceInfo(array $variantPrices, Request $request): array
    {
        $lowestPrice = min($variantPrices);
        $highestPrice = count($variantPrices) > 1 ? max($variantPrices) : null;
        
        sort($variantPrices);
        $mainPrice = $this->determineMainPrice($variantPrices);
        
        return [
            'mainPrice' => $mainPrice,
            'lowestPrice' => $lowestPrice,
            'highestPrice' => $highestPrice,
            'priceRange' => [
                'min' => $lowestPrice,
                'max' => $highestPrice ?? $lowestPrice,
                'variantCount' => count($variantPrices),
                'displayText' => count($variantPrices) > 1 ? 
                    "₹" . number_format($lowestPrice, 0, '.', ',') . " - ₹" . number_format($highestPrice, 0, '.', ',') :
                    "₹" . number_format($lowestPrice, 0, '.', ',')
            ],
            'pricingInfo' => [
                'mainPrice' => "₹" . number_format($mainPrice, 0, '.', ','),
                'startingFrom' => "Starting from ₹" . number_format($lowestPrice, 0, '.', ','),
                'variantsAvailable' => count($variantPrices) . " variant" . (count($variantPrices) > 1 ? "s" : "") . " available",
                'inPriceRange' => ($request->filled('min_price') || $request->filled('max_price')) ? 
                    "Within your price range" : "All variants"
            ]
        ];
    }

    /**
     * Parse filter parameter (handle both arrays and comma-separated strings)
     */
    private function parseFilterParam($param): array
    {
        if (is_array($param)) {
            return array_filter($param);
        }
        
        return array_filter(array_map('trim', explode(',', $param)));
    }

    /**
     * Generate filter options if requested
     */
    private function generateFilterOptions(Request $request): ?array
    {
        if (!$request->get('include_counts', false)) {
            return null;
        }
        
        return [
            'brands' => Brand::withCount('cars')->get()->map(function ($brand) {
                return [
                    'id' => $brand->id,
                    'name' => $brand->name,
                    'count' => $brand->cars_count,
                ];
            }),
            // Add more filter options as needed
        ];
    }

    /**
     * Determine the main/featured price to display prominently
     * This should represent the most relevant price for the user
     */
    private function determineMainPrice(array $sortedPrices)
    {
        $count = count($sortedPrices);
        
        if ($count === 1) {
            // Single variant - use that price
            return $sortedPrices[0];
        } elseif ($count === 2) {
            // Two variants - use the higher one as "main" (featured variant)
            return $sortedPrices[1];
        } elseif ($count === 3) {
            // Three variants - use the middle one
            return $sortedPrices[1];
        } else {
            // Multiple variants - use a price that's not the cheapest
            // This could be the second cheapest or a mid-range variant
            $position = min(floor($count * 0.33), $count - 1); // About 1/3 up from lowest
            return $sortedPrices[$position];
        }
    }

    /**
     * Generate robust cache key based on all filter parameters
     */
    private function generateCacheKey(Request $request): string
    {
        // Get all filter parameters and normalize them
        $filters = [];
        
        // Basic filters
        $filterFields = [
            'search', 'brand', 'model', 'body_type', 'car_type', 'fuel_type', 
            'year', 'transmission', 'condition', 'features', 'sort_by'
        ];
        
        foreach ($filterFields as $field) {
            if ($request->filled($field)) {
                $value = $request->get($field);
                // Normalize array values
                if (is_array($value)) {
                    sort($value);
                    $filters[$field] = implode(',', $value);
                } else {
                    $filters[$field] = (string) $value;
                }
            }
        }
        
        // Price range
        if ($request->filled('min_price')) {
            $filters['min_price'] = (string) $request->get('min_price');
        }
        if ($request->filled('max_price')) {
            $filters['max_price'] = (string) $request->get('max_price');
        }
        
        // Pagination and display options
        $filters['per_page'] = (string) $request->get('per_page', 12);
        $filters['page'] = (string) $request->get('page', 1);
        $filters['include_counts'] = $request->get('include_counts', false) ? '1' : '0';
        
        // Boolean filters
        $booleanFilters = ['featured', 'is_featured', 'is_upcoming'];
        foreach ($booleanFilters as $field) {
            if ($request->has($field)) {
                $filters[$field] = $request->get($field) ? '1' : '0';
            }
        }
        
        // Sort the filters array for consistent cache keys
        ksort($filters);
        
        // Generate cache key
        $keyData = json_encode($filters);
        return 'filtered_cars_' . md5($keyData);
    }

    /**
     * Count applied filters for frontend display
     */
    private function countAppliedFilters(Request $request)
    {
        $count = 0;
        $filterFields = ['search', 'brand', 'model', 'body_type', 'car_type', 'fuel_type', 'year', 'transmission', 'condition', 'features'];
        
        foreach ($filterFields as $field) {
            if ($request->filled($field)) {
                $count++;
            }
        }
        
        // Check price range
        if ($request->filled('min_price') || $request->filled('max_price')) {
            $count++;
        }
        
        return $count;
    }

    /**
     * Clear all car filter caches (call this when car data changes)
     */
    public static function clearFilterCache(): void
    {
        // Clear all filter-related caches
        $cacheKeys = [
            'filtered_cars_*',
            'filtered_used_cars_*',
            'new_car_filter_options',
            'used_car_filter_options'
        ];
        
        foreach ($cacheKeys as $pattern) {
            if (str_contains($pattern, '*')) {
                // For wildcard patterns, we need to flush all cache or use tags
                Cache::flush(); // This clears all cache - use carefully
                break;
            } else {
                Cache::forget($pattern);
            }
        }
    }

    /**
     * Get cache statistics for monitoring
     */
    public function getCacheStats(): array
    {
        return [
            'cache_driver' => config('cache.default'),
            'new_car_filter_cache_ttl' => 300, // 5 minutes
            'used_car_filter_cache_ttl' => 300, // 5 minutes
            'options_cache_ttl' => 1800, // 30 minutes
            'last_cleared' => Cache::get('filter_cache_last_cleared', 'Never')
        ];
    }

    /**
     * Get blogs for a specific car
     */
    public function getCarBlogs(string $brand, string $model)
    {
        $car = NewCars::with('brandRelation')->where('slug', "{$brand}-{$model}")->first();
        
        if (!$car) {
            return response()->json(['message' => 'Car not found'], 404);
        }

        $blogs = $car->blogs()
            ->where('status', 'published')
            ->with(['categories', 'tags', 'user'])
            ->orderBy('created_at', 'desc')
            ->paginate(10);

        $transformedBlogs = $blogs->getCollection()->map(function ($blog) {
            return $this->mapBlog($blog);
        });

        return response()->json([
            'car' => [
                'id' => $car->id,
                'brand' => $car->brandRelation?->name ?? 'Unknown Brand',
                'model' => $car->model,
                'slug' => $car->slug,
            ],
            'blogs' => $transformedBlogs,
            'pagination' => [
                'current_page' => $blogs->currentPage(),
                'last_page' => $blogs->lastPage(),
                'per_page' => $blogs->perPage(),
                'total' => $blogs->total(),
                'from' => $blogs->firstItem(),
                'to' => $blogs->lastItem(),
            ]
        ]);
    }

    /**
     * Get filter options with counts for New Cars
     */
    public function getNewCarFilterOptions(): JsonResponse
    {
        return Cache::remember('new_car_filter_options', 1800, function () {
            // Get brands with new car counts using dynamic query
            $brands = Brand::select('id', 'name', 'logo_path')
                ->where('is_active', true)
                ->withCount(['cars' => function ($query) {
                    // Count only active new cars
                }])
                ->having('cars_count', '>', 0)
                ->orderBy('name')
                ->get()
                ->map(fn($brand) => [
                    'id' => $brand->id,
                    'name' => $brand->name,
                    'logo' => $brand->logo_path ? asset('storage/' . $brand->logo_path) : null,
                    'count' => $brand->cars_count
                ]);

            // Get body types with new car counts using dynamic query
            $bodyTypes = BodyType::select('id', 'type', 'icon')
                ->where('is_active', true)
                ->withCount(['cars' => function ($query) {
                    // Count only active new cars
                }])
                ->having('cars_count', '>', 0)
                ->orderBy('sort_order')
                ->orderBy('type')
                ->get()
                ->map(fn($bodyType) => [
                    'id' => $bodyType->id,
                    'type' => $bodyType->type,
                    'icon' => $bodyType->icon,
                    'count' => $bodyType->cars_count
                ]);

            // Get fuel types with counts using separate fuel_type field
            $fuelTypes = DB::table('car_variants')
                ->join('new_cars', 'car_variants.car_id', '=', 'new_cars.id')
                ->select('car_variants.fuel_type as type', DB::raw('count(distinct new_cars.id) as count'))
                ->whereNotNull('car_variants.fuel_type')
                ->where('car_variants.fuel_type', '!=', '')
                ->groupBy('car_variants.fuel_type')
                ->having('count', '>', 0)
                ->orderBy('car_variants.fuel_type')
                ->get()
                ->map(fn($fuelType) => [
                    'id' => $fuelType->type,
                    'type' => $fuelType->type,
                    'count' => $fuelType->count
                ]);

            // Get powertrain names with counts using separate powertrain_name field
            $powertrains = DB::table('car_variants')
                ->join('new_cars', 'car_variants.car_id', '=', 'new_cars.id')
                ->select('car_variants.powertrain_name as name', DB::raw('count(distinct new_cars.id) as count'))
                ->whereNotNull('car_variants.powertrain_name')
                ->where('car_variants.powertrain_name', '!=', '')
                ->groupBy('car_variants.powertrain_name')
                ->having('count', '>', 0)
                ->orderBy('car_variants.powertrain_name')
                ->get()
                ->map(fn($powertrain) => [
                    'id' => $powertrain->name,
                    'name' => $powertrain->name,
                    'count' => $powertrain->count
                ]);

        // Get transmission types with counts from powertrains (keep using powertrain relationship for transmission)
        $transmissions = DB::table('car_variants')
            ->join('powertrains', 'car_variants.powertrain_id', '=', 'powertrains.id')
            ->join('new_cars', 'car_variants.car_id', '=', 'new_cars.id')
            ->select('powertrains.transmission_type as type', DB::raw('count(distinct new_cars.id) as count'))
            ->whereNotNull('powertrains.transmission_type')
            ->where('powertrains.transmission_type', '!=', '')
            ->groupBy('powertrains.transmission_type')
            ->having('count', '>', 0)
            ->orderBy('powertrains.transmission_type')
            ->get()
            ->map(function ($transmission) {
                return [
                    'id' => $transmission->type,
                    'type' => $transmission->type,
                    'count' => $transmission->count
                ];
            });

        // Get years with counts from new cars
        $years = NewCars::select('manufacture_year as year', DB::raw('count(*) as count'))
            ->whereNotNull('manufacture_year')
            ->groupBy('manufacture_year')
            ->having('count', '>', 0)
            ->orderBy('manufacture_year', 'desc')
            ->get()
            ->map(function ($year) {
                return [
                    'year' => $year->year,
                    'count' => $year->count
                ];
            });

        // Get price ranges from variants
        $priceStats = DB::table('car_variants')
            ->join('new_cars', 'car_variants.car_id', '=', 'new_cars.id')
            ->select(
                DB::raw('MIN(car_variants.price) as min'),
                DB::raw('MAX(car_variants.price) as max'),
                DB::raw('AVG(car_variants.price) as avg')
            )
            ->whereNotNull('car_variants.price')
            ->where('car_variants.price', '>', 0)
            ->first();

        $priceRanges = [
            'min' => $priceStats->min ?? 0,
            'max' => $priceStats->max ?? 10000000,
            'popular' => [
                ['label' => 'Under 30L', 'min' => 0, 'max' => 3000000],
                ['label' => '30L - 50L', 'min' => 3000000, 'max' => 5000000],
                ['label' => '50L - 1Cr', 'min' => 5000000, 'max' => 10000000],
                ['label' => 'Above 1Cr', 'min' => 10000000, 'max' => 50000000],
            ]
        ];

            // Get transmission types, years, and price ranges with similar optimization...
            $transmissions = DB::table('car_variants')
                ->join('powertrains', 'car_variants.powertrain_id', '=', 'powertrains.id')
                ->join('new_cars', 'car_variants.car_id', '=', 'new_cars.id')
                ->select('powertrains.transmission_type as type', DB::raw('count(distinct new_cars.id) as count'))
                ->whereNotNull('powertrains.transmission_type')
                ->where('powertrains.transmission_type', '!=', '')
                ->groupBy('powertrains.transmission_type')
                ->having('count', '>', 0)
                ->orderBy('powertrains.transmission_type')
                ->get()
                ->map(fn($transmission) => [
                    'id' => $transmission->type,
                    'type' => $transmission->type,
                    'count' => $transmission->count
                ]);

            $years = NewCars::select('manufacture_year as year', DB::raw('count(*) as count'))
                ->whereNotNull('manufacture_year')
                ->groupBy('manufacture_year')
                ->having('count', '>', 0)
                ->orderBy('manufacture_year', 'desc')
                ->get()
                ->map(fn($year) => ['year' => $year->year, 'count' => $year->count]);

            $priceStats = DB::table('car_variants')
                ->join('new_cars', 'car_variants.car_id', '=', 'new_cars.id')
                ->selectRaw('MIN(car_variants.price) as min, MAX(car_variants.price) as max, AVG(car_variants.price) as avg')
                ->whereNotNull('car_variants.price')
                ->where('car_variants.price', '>', 0)
                ->first();

            $priceRanges = [
                'min' => $priceStats->min ?? 0,
                'max' => $priceStats->max ?? 10000000,
                'popular' => [
                    ['label' => 'Under 30L', 'min' => 0, 'max' => 3000000],
                    ['label' => '30L - 50L', 'min' => 3000000, 'max' => 5000000],
                    ['label' => '50L - 1Cr', 'min' => 5000000, 'max' => 10000000],
                    ['label' => 'Above 1Cr', 'min' => 10000000, 'max' => 50000000],
                ]
            ];

            return response()->json([
                'brands' => $brands,
                'bodyTypes' => $bodyTypes,
                'fuelTypes' => $fuelTypes,
                'powertrains' => $powertrains,
                'transmissions' => $transmissions,
                'years' => $years,
                'priceRanges' => $priceRanges,
                'stats' => [
                    'total_cars' => NewCars::count(),
                    'total_brands' => $brands->count(),
                    'total_body_types' => $bodyTypes->count(),
                ]
            ]);
        });
    }

    /**
     * Get filter options with counts for Used Cars
     */
    public function getUsedCarFilterOptions(): JsonResponse
    {
        return Cache::remember('used_car_filter_options', 1800, function () {
            // Get brands with used car counts (dynamic count from relationship)
            $brands = Brand::select('id', 'name', 'logo_path')
                ->where('is_active', true)
                ->withCount(['usedCars' => function ($query) {
                    $query->where('status', 'active');
                }])
                ->having('used_cars_count', '>', 0)
                ->orderBy('name')
                ->get()
                ->map(function ($brand) {
                    return [
                        'id' => $brand->id,
                        'name' => $brand->name,
                        'logo' => $brand->logo_path ? url('storage/' . $brand->logo_path) : null,
                        'count' => $brand->used_cars_count
                    ];
                });

            // Get body types with used car counts (dynamic count from relationship)
            $bodyTypes = BodyType::select('id', 'type', 'icon')
                ->where('is_active', true)
                ->withCount(['usedCars' => function ($query) {
                    $query->where('status', 'active');
                }])
                ->having('used_cars_count', '>', 0)
                ->orderBy('sort_order')
                ->orderBy('type')
                ->get()
                ->map(function ($bodyType) {
                    return [
                        'id' => $bodyType->id,
                        'type' => $bodyType->type,
                        'icon' => $bodyType->icon,
                        'count' => $bodyType->used_cars_count
                    ];
                });

            // Get fuel types with counts from used cars
            $fuelTypes = UsedCars::select('fuel_type as type', DB::raw('count(*) as count'))
                ->where('status', 'active')
                ->whereNotNull('fuel_type')
                ->where('fuel_type', '!=', '')
                ->groupBy('fuel_type')
                ->having('count', '>', 0)
                ->orderBy('fuel_type')
                ->get()
                ->map(function ($fuelType) {
                    return [
                        'id' => $fuelType->type,
                        'type' => $fuelType->type,
                        'count' => $fuelType->count
                    ];
                });

            // Get transmission types with counts from used cars
            $transmissions = UsedCars::select('transmission_type as type', DB::raw('count(*) as count'))
                ->where('status', 'active')
                ->whereNotNull('transmission_type')
                ->where('transmission_type', '!=', '')
                ->groupBy('transmission_type')
                ->having('count', '>', 0)
                ->orderBy('transmission_type')
                ->get()
                ->map(function ($transmission) {
                    return [
                        'id' => $transmission->type,
                        'type' => $transmission->type,
                        'count' => $transmission->count
                    ];
                });

            // Get years with counts from used cars
            $years = UsedCars::select('manufacture_year as year', DB::raw('count(*) as count'))
                ->where('status', 'active')
                ->whereNotNull('manufacture_year')
                ->groupBy('manufacture_year')
                ->having('count', '>', 0)
                ->orderBy('manufacture_year', 'desc')
                ->get()
                ->map(function ($year) {
                    return [
                        'year' => $year->year,
                        'count' => $year->count
                    ];
                });

            // Get provinces with counts from used cars
            $provinces = UsedCars::select('registration_province as name', DB::raw('count(*) as count'))
                ->where('status', 'active')
                ->whereNotNull('registration_province')
                ->where('registration_province', '!=', '')
                ->groupBy('registration_province')
                ->having('count', '>', 0)
                ->orderBy('registration_province')
                ->get()
                ->map(function ($province) {
                    return [
                        'name' => $province->name,
                        'count' => $province->count
                    ];
                });

            // Get price ranges from used cars
            $priceStats = UsedCars::select(
                    DB::raw('MIN(asking_price) as min'),
                    DB::raw('MAX(asking_price) as max'),
                    DB::raw('AVG(asking_price) as avg')
                )
                ->where('status', 'active')
                ->whereNotNull('asking_price')
                ->where('asking_price', '>', 0)
                ->first();

            $priceRanges = [
                'min' => $priceStats->min ?? 0,
                'max' => $priceStats->max ?? 5000000,
                'popular' => [
                    ['label' => 'Under 10L', 'min' => 0, 'max' => 1000000],
                    ['label' => '10L - 20L', 'min' => 1000000, 'max' => 2000000],
                    ['label' => '20L - 30L', 'min' => 2000000, 'max' => 3000000],
                    ['label' => 'Above 30L', 'min' => 3000000, 'max' => 10000000],
                ]
            ];

            return response()->json([
                'brands' => $brands,
                'bodyTypes' => $bodyTypes,
                'body_types' => $bodyTypes, // Alias for frontend compatibility
                'fuelTypes' => $fuelTypes,
                'fuel_types' => $fuelTypes, // Alias for frontend compatibility
                'transmissions' => $transmissions,
                'years' => $years,
                'provinces' => $provinces,
                'priceRanges' => $priceRanges,
                'stats' => [
                    'total_cars' => UsedCars::where('status', 'active')->count(),
                    'total_brands' => $brands->count(),
                    'total_body_types' => $bodyTypes->count(),
                ]
            ]);
        });
    }

    /**
     * Get filtered used cars with comprehensive filtering options
     */
    public function getFilteredUsedCars(Request $request): JsonResponse
    {
        Log::info('Used car filter API called', [
            'filters' => $request->all(),
        ]);
        
        // Temporarily disable cache for debugging
        // $cacheKey = $this->generateUsedCarCacheKey($request);
        // return Cache::remember($cacheKey, 300, function () use ($request) {
        $query = UsedCars::with([
            'brand:id,name,logo_path',
            'bodyType:id,type,icon',
            'images' => function($q) {
                $q->where('media_type', 'photo')->orderBy('sort_order');
            },
            'seller:id,used_car_id,seller_type,display_name,primary_contact_person,city,state_province,average_rating,verified_seller'
        ])->where('status', 'active'); // Only show active used cars
        
        Log::info('Initial query count', [
            'total_used_cars' => UsedCars::count(),
            'active_used_cars' => UsedCars::where('status', 'active')->count(),
            'request_filters' => $request->all()
        ]);

        // Search Filter
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('model', 'like', "%{$search}%")
                  ->orWhereHas('brand', function ($br) use ($search) {
                      $br->where('name', 'like', "%{$search}%");
                  })
                  ->orWhere('variant', 'like', "%{$search}%")
                  ->orWhere('registration_number', 'like', "%{$search}%");
            });
        }

        // Brand Filter - Handle both ID and name matching
        if ($request->filled('brand')) {
            $brandParam = $request->brand;
            if (is_array($brandParam)) {
                $brands = $brandParam;
            } else {
                $brands = array_map('trim', explode(',', $brandParam));
            }
            $brands = array_filter($brands);
            
            Log::info('Brand filter debug', [
                'original_param' => $brandParam,
                'processed_brands' => $brands,
                'brands_count' => count($brands)
            ]);
            
            if (!empty($brands)) {
                // Check if brands are numeric (IDs) or strings (names)
                $allNumeric = collect($brands)->every(function ($value) {
                    return is_numeric($value);
                });
                
                if ($allNumeric) {
                    // Filter by brand IDs
                    $query->whereIn('brand_id', $brands);
                } else {
                    // Filter by brand names (case-insensitive)
                    $query->whereHas('brand', function ($br) use ($brands) {
                        $br->where(function($q) use ($brands) {
                            foreach ($brands as $brand) {
                                $q->orWhere(DB::raw('LOWER(name)'), 'LIKE', '%' . strtolower($brand) . '%');
                            }
                        });
                    });
                }
                
                // Debug: Log the final count after brand filter
                $countAfterBrand = $query->count();
                Log::info('After brand filter', [
                    'count' => $countAfterBrand,
                    'filter_type' => $allNumeric ? 'ID' : 'name'
                ]);
            }
        }

        // Body Type Filter
        if ($request->filled('body_type')) {
            $bodyTypeParam = $request->body_type;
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

        // Fuel Type Filter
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

        // Transmission Filter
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

        // Year Filter
        if ($request->filled('year')) {
            $yearParam = $request->year;
            if (is_array($yearParam)) {
                $years = $yearParam;
            } else {
                $years = array_map('trim', explode(',', $yearParam));
            }
            $years = array_filter($years);
            
            if (!empty($years)) {
                $query->whereIn('manufacture_year', $years);
            }
        }

        // Province Filter
        if ($request->filled('province')) {
            $query->where('registration_province', $request->province);
        }

        // Price Range Filter
        if ($request->filled('min_price')) {
            $query->where('asking_price', '>=', $request->min_price);
        }
        if ($request->filled('max_price')) {
            $query->where('asking_price', '<=', $request->max_price);
        }

        // Verification Filters
        if ($request->filled('verified_only') && $request->verified_only === 'true') {
            $query->whereHas('seller', function($q) {
                $q->where('verified_seller', true);
            });
        }
        
        if ($request->filled('autoviindu_verified') && $request->autoviindu_verified === 'true') {
            $query->where('odometer_verified', true)
                  ->where('accident_free', true);
        }

        // Feature Filters
        if ($request->filled('test_drive_available')) {
            $query->where('test_drive_available', $request->test_drive_available === 'true');
        }
        
        if ($request->filled('loan_available')) {
            $query->where('loan_available', $request->loan_available === 'true');
        }
        
        if ($request->filled('exchange_offer')) {
            $query->where('exchange_offer', $request->exchange_offer === 'true');
        }

        // Sorting
        $sortBy = $request->get('sort_by', 'created_at');
        $sortOrder = $request->get('sort_order', 'desc');
        
        switch ($sortBy) {
            case 'price_asc':
                $query->orderBy('asking_price', 'asc');
                break;
            case 'price_desc':
                $query->orderBy('asking_price', 'desc');
                break;
            case 'year_desc':
                $query->orderBy('manufacture_year', 'desc');
                break;
            case 'year_asc':
                $query->orderBy('manufacture_year', 'asc');
                break;
            case 'mileage_asc':
                $query->orderBy('odometer_reading', 'asc');
                break;
            case 'mileage_desc':
                $query->orderBy('odometer_reading', 'desc');
                break;
            case 'created_at':
            default:
                $query->orderBy('created_at', $sortOrder);
                break;
        }

        // Debug: Log final query count before pagination
        $finalCount = $query->count();
        Log::info('Final query count before pagination', ['count' => $finalCount]);
        
        // Pagination
        $perPage = min($request->get('limit', $request->get('per_page', 12)), 50);
        $page = $request->get('page', 1);
        
        $cars = $query->paginate($perPage, ['*'], 'page', $page);

        // Debug: Log pagination results
        Log::info('Pagination results', [
            'total' => $cars->total(),
            'per_page' => $cars->perPage(),
            'current_page' => $cars->currentPage(),
            'items_count' => $cars->count()
        ]);
        
        // Format data for frontend
        $formattedCars = $cars->getCollection()->map(function ($car) {
            // Get primary image or first available image
            $primaryImage = $car->images->where('is_primary', true)->first();
            $firstImage = $car->images->first();
            $imageUrl = null;
            
            if ($primaryImage && $primaryImage->file_path) {
                $imageUrl = url('storage/' . $primaryImage->file_path);
            } elseif ($firstImage && $firstImage->file_path) {
                $imageUrl = url('storage/' . $firstImage->file_path);
            }
            
            return [
                'id' => $car->id,
                'brand' => $car->brand?->name ?? 'Unknown Brand',
                'brand_logo' => $car->brand?->logo_path ? url('storage/' . $car->brand->logo_path) : null,
                'model' => $car->model,
                'variant' => $car->variant,
                'year' => $car->manufacture_year,
                'registration_year' => $car->registration_year,
                'price' => $car->asking_price,
                'askingPrice' => $car->asking_price, // Alias for frontend compatibility
                'formatted_price' => '₹' . number_format($car->asking_price, 0, '.', ','),
                'negotiable' => $car->negotiable,
                'bodyType' => $car->bodyType?->type ?? '',
                'fuelType' => $car->fuel_type,
                'transmission' => $car->transmission_type,
                'condition' => 'used',
                'odometer' => $car->odometer_reading,
                'odometer_reading' => $car->odometer_reading,
                'odometerText' => number_format($car->odometer_reading ?? 0, 0, '.', ',') . ' km',
                'formatted_mileage' => number_format($car->odometer_reading ?? 0, 0, '.', ',') . ' km',
                'owners' => $car->number_of_owners,
                'number_of_owners' => $car->number_of_owners,
                'ownersText' => ($car->number_of_owners ?? 1) . ' Owner' . (($car->number_of_owners ?? 1) > 1 ? 's' : ''),
                'registration_province' => $car->registration_province,
                'location' => $car->registration_province,
                'color' => $car->exterior_color,
                'seller_type' => $car->seller?->seller_type ?? 'Individual',
                'sellerType' => $car->seller?->seller_type ?? 'Individual',
                'location_details' => $car->location_details,
                'verified_seller' => (bool) ($car->seller?->verified_seller ?? false),
                'verifiedSeller' => (bool) ($car->seller?->verified_seller ?? false),
                'is_verified' => (bool) ($car->odometer_verified && $car->accident_free),
                'autoViinduVerified' => (bool) ($car->odometer_verified && $car->accident_free),
                'is_featured' => (bool) $car->is_featured,
                'isFeatured' => (bool) $car->is_featured,
                'test_drive_available' => (bool) $car->test_drive_available,
                'testDriveAvailable' => (bool) $car->test_drive_available,
                'loan_available' => (bool) $car->loan_available,
                'loanAvailable' => (bool) $car->loan_available,
                'exchange_offer' => (bool) $car->exchange_offer,
                'exchangeOffer' => (bool) $car->exchange_offer,
                'images' => $imageUrl ? [$imageUrl] : ['/images/default-car.jpg'],
                'image_url' => $imageUrl ?? '/images/default-car.jpg',
                'primary_image_url' => $imageUrl ?? '/images/default-car.jpg',
                'slug' => $car->slug ?? strtolower($car->brand?->name . '-' . $car->model . '-' . $car->id),
                'created_at' => $car->created_at ? $car->created_at->format('M d, Y') : null,
                'publishedAt' => $car->created_at ? $car->created_at->format('M d, Y') : null,
                'status' => $car->status,
                'dealQuality' => $car->deal_quality,
                'accidentFree' => (bool) $car->accident_free,
            ];
        });

        return response()->json([
            'cars' => $formattedCars,
            'data' => $formattedCars, // Alias for frontend compatibility
            'total' => $cars->total(),
            'current_page' => $cars->currentPage(),
            'last_page' => $cars->lastPage(),
            'per_page' => $cars->perPage(),
            'from' => $cars->firstItem(),
            'to' => $cars->lastItem(),
            'page' => $cars->currentPage(),
            'totalPages' => $cars->lastPage(),
            'perPage' => $cars->perPage(),
            'filters' => [
                'appliedCount' => $this->countAppliedFilters($request),
            ],
        ]);
        // });
    }

    /**
     * Generate cache key for used cars filtering
     */
    private function generateUsedCarCacheKey(Request $request): string
    {
        $filters = [];
        
        // Filter fields specific to used cars
        $filterFields = [
            'search', 'brand', 'body_type', 'fuel_type', 'transmission', 
            'year', 'province', 'sort_by', 'sort_order'
        ];
        
        foreach ($filterFields as $field) {
            if ($request->filled($field)) {
                $value = $request->get($field);
                if (is_array($value)) {
                    sort($value);
                    $filters[$field] = implode(',', $value);
                } else {
                    $filters[$field] = (string) $value;
                }
            }
        }
        
        // Price range
        if ($request->filled('min_price')) {
            $filters['min_price'] = (string) $request->get('min_price');
        }
        if ($request->filled('max_price')) {
            $filters['max_price'] = (string) $request->get('max_price');
        }
        
        // Boolean filters
        $booleanFilters = ['verified_only', 'autoviindu_verified', 'test_drive_available', 'loan_available', 'exchange_offer'];
        foreach ($booleanFilters as $field) {
            if ($request->has($field)) {
                $filters[$field] = $request->get($field) ? '1' : '0';
            }
        }
        
        // Pagination
        $filters['per_page'] = (string) $request->get('per_page', 12);
        $filters['page'] = (string) $request->get('page', 1);
        
        ksort($filters);
        $keyData = json_encode($filters);
        return 'filtered_used_cars_' . md5($keyData);
    }
}
