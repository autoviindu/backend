<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Cache;
use App\Models\NewCars;

class HomeCarController extends Controller
{

    public function homePageData()
    {
        $bodyTypes = Cache::remember('distinct_body_type_ids', 3600, function () {
            return NewCars::distinct()->pluck('body_type_id');
        });

        $carsByBodyType = Cache::remember('cars_by_body_type', 3600, function () use ($bodyTypes) {
            return NewCars::with(['bodyType', 'images'])
                ->whereIn('body_type_id', $bodyTypes)
                ->orderBy('created_at', 'desc')
                ->get()
                ->groupBy('body_type_id')
                ->map(fn($cars) => $cars->take(10));
        });

        $carsByPopularity = Cache::remember('cars_by_popularity', 3600, function () {
            return NewCars::with(['bodyType', 'images'])
                ->orderByDesc('popularity_score')
                ->limit(10)
                ->get();
        });

        $latestCars = Cache::remember('latest_cars', 3600, function () {
            return NewCars::with(['bodyType', 'images'])
                ->orderBy('created_at', 'desc')
                ->limit(10)
                ->get();
        });

        $electricCars = Cache::remember('electric_cars', 3600, function () {
            return NewCars::with(['bodyType', 'images'])
                ->where('car_type', 'Electric')
                ->limit(10)
                ->get();
        });

        $upcomingCars = Cache::remember('upcoming_cars', 3600, function () {
            return NewCars::with(['bodyType', 'images'])
                ->whereNotNull('launch_date')
                ->where('launch_date', '>', now())
                ->orderBy('launch_date', 'asc')
                ->limit(10)
                ->get();
        });


        return response()->json([
            'cars_by_body_type' => $carsByBodyType,
            'cars_by_popularity' => $carsByPopularity,
            'latest_cars' => $latestCars,
            'electric_cars' => $electricCars,
            'upcoming_cars' => $upcomingCars,
        ]);
    }
}
