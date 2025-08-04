<?php

namespace App\Http\Controllers\API\V1;

use App\Http\Controllers\Controller;
use App\Models\NewCars;
use App\Models\Blog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class FilterController extends Controller
{
    private function getVariantPrices($car)
    {
        $variantPrices = $car->carVarients->pluck('price')->filter()->toArray();
        $highestPrice = count($variantPrices) ? max($variantPrices) : null;
        $lowestPrice = count($variantPrices) > 1 ? min($variantPrices) : null;
        return [$highestPrice, $lowestPrice];
    }

    private function mapVariant($variant, $carType)
    {
        return [
            'id' => $variant->id,
            'car_id' => $variant->car_id,
            'varient_name' => $variant->varient_name,
            'price' => $variant->price,
            'is_available_in_nepal' => $variant->is_available_in_nepal,
            'chassis_spec' => optional($variant->CarChassisSpec)?->makeHidden(['created_at', 'updated_at']),
            'comfort_convenience' => optional($variant->CarComfortConvenience)?->makeHidden(['created_at', 'updated_at']),
            'dimension' => optional($variant->CarDimension)?->makeHidden(['created_at', 'updated_at']),
            'exterior_interior' => optional($variant->CarExteriorInterior)?->makeHidden(['created_at', 'updated_at']),
            'safety_feature' => optional($variant->CarSafetyFeature)?->makeHidden(['created_at', 'updated_at']),
            'infotainment' => optional($variant->CarTechnologyInfotainment)?->makeHidden(['created_at', 'updated_at']),
            'adas_feature' => optional($variant->AdasFeature)?->makeHidden(['created_at', 'updated_at']),
            'colors' => collect($variant->CarColors)->map(function ($color) {
                return [
                    'id' => $color->id,
                    'color_code' => json_decode($color->color_code ?? '[]', true),
                    'images' => $color->images->map(function ($img) {
                        return [
                            'image_path' => $img->url ? url('storage/' . $img->url) : null,
                            'type' => $img->type,
                            'alt_text' => $img->alt_text,
                        ];
                    })->values(),
                ];
            })->values(),
            'fuel_type' => optional($variant->powertrain)?->fuel_type,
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
            'published_at' => $blog->published_at ? $blog->published_at->format('M d, Y') : $blog->created_at->format('M d, Y'),
            'created_at' => $blog->created_at->format('M d, Y'),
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
                ? url('storage/' . $image->image_path)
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
                        'name' => $variant->variant_name ?? $variant->name ?? 'Variant',
                        'price' => $variant->price,
                    ];
                })->values(),
            ];
        })->values();

        return response()->json($list);
    }


    public function GetFilteredCarsDetails(Request $request)
    {
        Log::info('Car filter API called', [
            'filters' => $request->all(),
        ]);
        
        $query = NewCars::with([
            'carVarients.powertrain',
            'bodyType',
            'brandRelation',
            'images' => function ($q) {
                $q->where('is_primary', true)->orWhere('type', 'exterior');
            }
        ]);

        // --- Search Filter ---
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

        // --- Basic Filters ---
        if ($request->filled('brand')) {
            $query->where(function ($q) use ($request) {
                $q->whereHas('brandRelation', function ($br) use ($request) {
                      $br->where('name', $request->brand);
                  });
            });
        }
        
        if ($request->filled('model')) {
            $query->where('model', $request->model);
        }
        
        if ($request->filled('body_type')) {
            // Handle both ID and name for backward compatibility
            if (is_numeric($request->body_type)) {
                $query->where('body_type_id', $request->body_type);
            } else {
                $query->whereHas('bodyType', function ($q) use ($request) {
                    $q->where('type', $request->body_type);
                });
            }
        }
        
        if ($request->filled('car_type') || $request->filled('fuel_type')) {
            $fuelType = $request->fuel_type ?? $request->car_type;
            $query->whereHas('carVarients.powertrain', function ($q) use ($fuelType) {
                $q->where('fuel_type', $fuelType);
            });
        }
        
        if ($request->filled('year') || $request->filled('manufacture_year')) {
            $year = $request->year ?? $request->manufacture_year;
            $query->where('manufacture_year', $year);
        }

        if ($request->filled('condition')) {
            // Add condition logic if you have this field
            // For now, assume all cars are 'new' unless specified
            if ($request->condition === 'used') {
                $query->where('condition', 'used');
            }
        }

        // --- Price Filtering based on Variant Price ---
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

        // --- Advanced Filters ---
        if ($request->filled('featured') || $request->filled('is_featured')) {
            $featured = $request->featured ?? $request->is_featured;
            if ($featured === 'true' || $featured === true || $featured === 1) {
                $query->where('is_featured', true);
            }
        }
        
        if ($request->filled('is_upcoming')) {
            $query->where('is_upcoming', $request->is_upcoming);
        }

        // --- Features Filter ---
        if ($request->filled('features')) {
            $features = is_array($request->features) ? $request->features : explode(',', $request->features);
            $query->whereHas('carVarients.CarPremiumFeatureValue.premiumFeature', function ($q) use ($features) {
                $q->whereIn('feature_name', $features);
            });
        }

        // --- Sorting ---
        $sortBy = $request->get('sort_by', 'popularity');
        switch ($sortBy) {
            case 'price_asc':
                $query->join('car_varients as cv', 'new_cars.id', '=', 'cv.car_id')
                      ->orderBy('cv.price', 'asc')
                      ->select('new_cars.*')
                      ->distinct();
                break;
            case 'price_desc':
                $query->join('car_varients as cv', 'new_cars.id', '=', 'cv.car_id')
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

        // --- Pagination ---
        $perPage = $request->get('limit', $request->get('per_page', 12));
        $page = $request->get('page', 1);
        
        $cars = $query->paginate($perPage, ['*'], 'page', $page);

        // --- Format data for frontend ---
        $formattedCars = $cars->getCollection()->map(function ($car) {
            // Get primary image or first exterior image
            $primaryImage = $car->images->where('is_primary', true)->first();
            $exteriorImage = $car->images->where('type', 'exterior')->first();
            $img = $primaryImage ?? $exteriorImage ?? $car->images->first();

            // Get price from variants - show base variant price as main price
            $variantPrices = $car->carVarients->pluck('price')->filter()->toArray();
            $basePrice = count($variantPrices) ? min($variantPrices) : 0; // Base/cheapest variant
            $maxPrice = count($variantPrices) > 1 ? max($variantPrices) : null; // Top variant (if multiple)

            // Get fuel type from first variant
            $fuelType = $car->carVarients->first()?->powertrain?->fuel_type ?? 'Petrol';
            
            return [
                'id' => $car->id,
                'brand' => $car->brandRelation?->name ?? 'Unknown Brand',
                'model' => $car->model,
                'year' => $car->manufacture_year ?? 2023,
                'price' => $basePrice, // Show base variant price
                'originalPrice' => $maxPrice, // Show top variant price if different
                'priceRange' => count($variantPrices) > 1 ? [
                    'min' => $basePrice,
                    'max' => $maxPrice
                ] : null,
                'bodyType' => $car->bodyType?->type ?? '',
                'fuelType' => $fuelType,
                'transmission' => 'Manual', // Default - you might want to get this from variants
                'condition' => 'new', // Default - add this field to your database if needed
                'engine' => null, // Add engine info if available
                'mileage' => null, // Add mileage if available
                'images' => $img ? [url('storage/' . $img->url)] : ['/placeholder-car.jpg'],
                'features' => [], // Add features if needed
                'slug' => $car->slug,
                'isUpcoming' => (bool) $car->is_upcoming,
                'isFeatured' => (bool) $car->is_featured,
                'dealerInfo' => null, // Add dealer info if available
            ];
        });

        // --- Generate filter options with counts (if requested) ---
        $filterOptions = null;
        if ($request->get('include_counts', false)) {
            // This would be expensive, so consider caching
            $filterOptions = [
                'brands' => \App\Models\Brand::withCount('cars')->get()->map(function ($brand) {
                    return [
                        'id' => $brand->id,
                        'name' => $brand->name,
                        'count' => $brand->cars_count,
                    ];
                }),
                // Add more filter options as needed
            ];
        }

        // --- Return response in expected format ---
        return response()->json([
            'cars' => $formattedCars->values(),
            'total' => $cars->total(),
            'page' => $cars->currentPage(),
            'totalPages' => $cars->lastPage(),
            'filters' => [
                'appliedCount' => $this->countAppliedFilters($request),
                'availableOptions' => $filterOptions,
            ],
        ]);
    }

    /**
     * Count applied filters for frontend display
     */
    private function countAppliedFilters(Request $request)
    {
        $count = 0;
        $filterFields = ['search', 'brand', 'model', 'body_type', 'fuel_type', 'year', 'condition', 'features'];
        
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
}