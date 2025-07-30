<?php

namespace App\Http\Controllers\API\V1;

use App\Http\Controllers\Controller;
use App\Models\NewCars;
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
            'brand' => $car->brand,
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

        // Pick category: news > reviews > any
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
            ];
        }

        return [
            'id' => $blog->id,
            'title' => $blog->title,
            'slug' => $blog->slug,
            'excerpt' => $blog->excerpt,
            'cover_image' => $blog->cover_image ? url('storage/' . $blog->cover_image) : null,
            'type' => $blog->type, // article, review, news, video, external
            'author' => $blog->user?->name ?? 'Unknown',
            'published_at' => $blog->created_at->format('M d, Y'),
            'external_url' => $blog->external_url,
            'category' => $blogCategory, // Only one category, best match
        ];
    }

    public function fetchNewCarDetails(string $brand, string $model): JsonResponse
    {
        $car = NewCars::with([
            'bodyType:id,type',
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

        $featuredCars = NewCars::with(['bodyType:id,type', 'images:id,car_id,url,type', 'carVarients:id,car_id,price'])
            ->orderBy('created_at', 'desc')
            ->limit(3)
            ->get()
            ->map(fn($c) => $this->mapSimpleCar($c))->values();

        $similarCars = NewCars::with(['bodyType:id,type', 'images:id,car_id,url,type', 'carVarients:id,car_id,price'])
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
            'brand' => $car->brand,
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
                'brand' => $car->brand,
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
            'carVarients'
        ])->get();

        $list = $cars->map(function ($car) {
            $image = $car->images->first()
                ?: $car->images()->first();

            $coverImage = $image
                ? url('storage/' . $image->image_path)
                : url('/images/fallback.jpg');

            return [
                'id' => $car->id,
                'brand' => $car->brand,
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
            'carVarients',
            'bodyType',
            'images'
        ]);

        // --- Basic Filters ---
        if ($request->filled('brand')) {
            $query->where('brand', $request->brand);
        }
        if ($request->filled('body_type')) {
            $query->where('body_type_id', $request->body_type);
        }
        if ($request->filled('car_type')) {
            $query->where('car_type', $request->car_type);
        }
        if ($request->filled('manufacture_year')) {
            $query->where('manufacture_year', $request->manufacture_year);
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

        // --- Advanced Filters Example ---
        if ($request->filled('is_featured')) {
            $query->where('is_featured', $request->is_featured);
        }
        if ($request->filled('is_upcoming')) {
            $query->where('is_upcoming', $request->is_upcoming);
        }
        if ($request->filled('payment_mode')) {
            $query->where('payment_mode', $request->payment_mode);
        }
        // ...add more advanced filters as needed...

        // Pagination (optional)
        $cars = $query->paginate($request->get('per_page', 9));

        // Optional: Format data for frontend
        $cars->getCollection()->transform(function ($car) {
            $img = $car->images->where('is_primary', 1)->first() ?? $car->images->first();
            return [
                'id' => $car->id,
                'brand' => $car->brand,
                'model' => $car->model,
                'car_type' => $car->car_type,
                'body_type' => $car->bodyType->type ?? null,
                'is_upcoming' => $car->is_upcoming,
                'image' => $img ? asset('storage/' . $img->url) : null,
                'slug' => $car->slug,
                'price' => $car->carVarients->max('price') ?? 0,
            ];
        });

        return response()->json($cars);
    }
}