<?php

namespace App\Http\Controllers\API\V1;

use App\Http\Controllers\Controller;
use App\Models\NewCars;
use App\Models\BodyType;
use Illuminate\Support\Facades\Cache;

class HomeCarController extends Controller
{
    public function homePageData()
    {
        // Helper for price logic
        $getVariantPrices = function ($car) {
            $variantPrices = $car->carVarients->pluck('price')->filter(fn($p) => $p !== null)->toArray();
            $highestPrice = count($variantPrices) ? max($variantPrices) : null;
            $lowestPrice = count($variantPrices) > 1 ? min($variantPrices) : null;
            return [$highestPrice, $lowestPrice];
        };

        // 1. Get all body types
        $bodyTypes = Cache::remember('distinct_body_type_ids_v1', 3600, function () {
            return NewCars::distinct()->pluck('body_type_id');
        });

        $allBodyTypes = Cache::remember('all_body_types_v1', 3600, function () {
            return BodyType::select('id', 'type')->get()->toArray();
        });

        // 2. Cars grouped by body type
        $carsByBodyType = Cache::remember('cars_by_body_type_v2', 3600, function () use ($bodyTypes, $getVariantPrices) {
            return NewCars::with(['bodyType', 'primaryImages', 'carVarients', 'brandRelation'])
                ->whereIn('body_type_id', $bodyTypes)
                ->orderBy('created_at', 'desc')
                ->get()
                ->groupBy('body_type_id')
                ->map(function ($cars) use ($getVariantPrices) {
                    return $cars->take(10)->map(function ($car) use ($getVariantPrices) {
                        [$highestPrice, $lowestPrice] = $getVariantPrices($car);

                        $primaryImage = $car->primaryImages->first();
                        return [
                            'id' => $car->id,
                            'body_type' => optional($car->bodyType)->type ?? '',
                            'brand' => $car->brandRelation?->name ?? $car->brand,
                            'model' => $car->model,
                            'car_type' => $car->car_type,
                            'highestPrice' => $highestPrice,
                            'lowestPrice' => $lowestPrice,
                            'image_path' => $primaryImage ? $primaryImage->url : '',
                            'slug' => $car->slug,
                        ];
                    })->values();
                })->toArray();
        });

        // 3. Cars by popularity
        $carsByPopularity = Cache::remember('cars_by_popularity_v2', 3600, function () use ($getVariantPrices) {
            return NewCars::with(['bodyType', 'primaryImages', 'carVarients', 'brandRelation'])
                ->orderByDesc('popularity_score')
                ->limit(10)
                ->get()
                ->map(function ($car) use ($getVariantPrices) {
                    [$highestPrice, $lowestPrice] = $getVariantPrices($car);

                    $primaryImage = $car->primaryImages->first();
                    return [
                        'id' => $car->id,
                        'body_type' => optional($car->bodyType)->type ?? '',
                        'brand' => $car->brand,
                        'model' => $car->model,
                        'car_type' => $car->car_type,
                        'highestPrice' => $highestPrice,
                        'lowestPrice' => $lowestPrice,
                        'image_path' => $primaryImage ? $primaryImage->url : '',
                        'slug' => $car->slug,
                    ];
                })->values()->toArray();
        });

        // 4. Latest cars
        $latestCars = Cache::remember('latest_cars_v2', 3600, function () use ($getVariantPrices) {
            return NewCars::with(['bodyType', 'primaryImages', 'carVarients', 'brandRelation'])
                ->orderBy('created_at', 'desc')
                ->limit(10)
                ->get()
                ->map(function ($car) use ($getVariantPrices) {
                    [$highestPrice, $lowestPrice] = $getVariantPrices($car);

                    $primaryImage = $car->primaryImages->first();
                    return [
                        'id' => $car->id,
                        'body_type' => optional($car->bodyType)->type ?? '',
                        'brand' => $car->brand,
                        'model' => $car->model,
                        'car_type' => $car->car_type,
                        'highestPrice' => $highestPrice,
                        'lowestPrice' => $lowestPrice,
                        'image_path' => $primaryImage ? $primaryImage->url : '',
                        'slug' => $car->slug,
                    ];
                })->values()->toArray();
        });

        // 5. Electric cars
        $electricCars = Cache::remember('electric_cars_v2', 3600, function () use ($getVariantPrices) {
            return NewCars::with(['bodyType', 'primaryImages', 'carVarients', 'brandRelation'])
                ->where('car_type', 'Electric')
                ->limit(10)
                ->get()
                ->map(function ($car) use ($getVariantPrices) {
                    [$highestPrice, $lowestPrice] = $getVariantPrices($car);

                    $primaryImage = $car->primaryImages->first();
                    return [
                        'id' => $car->id,
                        'body_type' => optional($car->bodyType)->type ?? '',
                        'brand' => $car->brand,
                        'model' => $car->model,
                        'car_type' => $car->car_type,
                        'highestPrice' => $highestPrice,
                        'lowestPrice' => $lowestPrice,
                        'image_path' => $primaryImage ? $primaryImage->url : '',
                        'slug' => $car->slug,
                    ];
                })->values()->toArray();
        });

        // 6. Upcoming cars
        $upcomingCars = Cache::remember('upcoming_cars_v2', 3600, function () use ($getVariantPrices) {
            return NewCars::with(['bodyType', 'primaryImages', 'carVarients', 'brandRelation'])
                ->whereNotNull('launch_date')
                ->where('launch_date', '>', now())
                ->orderBy('launch_date', 'asc')
                ->limit(10)
                ->get()
                ->map(function ($car) use ($getVariantPrices) {
                    [$highestPrice, $lowestPrice] = $getVariantPrices($car);

                    $primaryImage = $car->primaryImages->first();
                    return [
                        'id' => $car->id,
                        'body_type' => optional($car->bodyType)->type ?? '',
                        'brand' => $car->brand,
                        'model' => $car->model,
                        'car_type' => $car->car_type,
                        'highestPrice' => $highestPrice,
                        'lowestPrice' => $lowestPrice,
                        'image_path' => $primaryImage ? $primaryImage->url : '',
                        'slug' => $car->slug,
                    ];
                })->values()->toArray();
        });

        return response()->json([
            'body_types'        => $allBodyTypes,
            'cars_by_body_type' => $carsByBodyType,
            'cars_by_popularity'=> $carsByPopularity,
            'latest_cars'       => $latestCars,
            'electric_cars'     => $electricCars,
            'upcoming_cars'     => $upcomingCars,
        ]);
    }
}