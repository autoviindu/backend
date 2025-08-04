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

class UsedCarController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = UsedCars::with(['bodyType', 'brandRelation', 'primaryImage'])
            ->published();

        // Apply filters
        if ($request->has('brand_id') && $request->brand_id) {
            $query->byBrand($request->brand_id);
        }

        if ($request->has('body_type_id') && $request->body_type_id) {
            $query->byBodyType($request->body_type_id);
        }

        if ($request->has('fuel_type') && $request->fuel_type) {
            $query->byFuelType($request->fuel_type);
        }

        if ($request->has('transmission') && $request->transmission) {
            $query->byTransmission($request->transmission);
        }

        if ($request->has('min_price') && $request->has('max_price')) {
            $query->byPriceRange($request->min_price, $request->max_price);
        }

        if ($request->has('min_year') && $request->has('max_year')) {
            $query->byYearRange($request->min_year, $request->max_year);
        }

        if ($request->has('verified_only') && $request->verified_only) {
            $query->verifiedSellers();
        }

        // Sorting
        $sortBy = $request->get('sort_by', 'created_at');
        $sortOrder = $request->get('sort_order', 'desc');
        
        $allowedSorts = ['created_at', 'asking_price', 'manufacture_year', 'odometer_reading', 'view_count'];
        if (in_array($sortBy, $allowedSorts)) {
            $query->orderBy($sortBy, $sortOrder);
        }

        // Pagination
        $perPage = min($request->get('per_page', 12), 50);
        $cars = $query->paginate($perPage);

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

    public function show($slug): JsonResponse
    {
        $car = UsedCars::with(['bodyType', 'brandRelation', 'images', 'reviews'])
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

        return response()->json([
            'success' => true,
            'data' => $car
        ]);
    }

    public function featured(): JsonResponse
    {
        $featuredCars = Cache::remember('featured_used_cars_v1', 1800, function () {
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
        $latestCars = Cache::remember('latest_used_cars_v1', 1800, function () {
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

    public function similar($slug): JsonResponse
    {
        $car = UsedCars::where('slug', $slug)->published()->first();

        if (!$car) {
            return response()->json([
                'success' => false,
                'message' => 'Car not found'
            ], 404);
        }

        $similarCars = UsedCars::with(['bodyType', 'brandRelation', 'primaryImage'])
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
            ->limit(6)
            ->get();

        return response()->json([
            'success' => true,
            'data' => $similarCars
        ]);
    }

    public function filters(): JsonResponse
    {
        $filters = Cache::remember('used_car_filters_v1', 3600, function () {
            return [
                'brands' => Brand::select('id', 'name', 'slug')
                    ->whereHas('usedCars', function ($query) {
                        $query->published();
                    })
                    ->orderBy('name')
                    ->get(),

                'body_types' => BodyType::select('id', 'type')
                    ->whereHas('usedCars', function ($query) {
                        $query->published();
                    })
                    ->orderBy('type')
                    ->get(),

                'fuel_types' => UsedCars::published()
                    ->distinct()
                    ->whereNotNull('fuel_type')
                    ->pluck('fuel_type')
                    ->sort()
                    ->values(),

                'transmissions' => UsedCars::published()
                    ->distinct()
                    ->whereNotNull('transmission')
                    ->pluck('transmission')
                    ->sort()
                    ->values(),

                'year_range' => [
                    'min' => UsedCars::published()->min('manufacture_year'),
                    'max' => UsedCars::published()->max('manufacture_year')
                ],

                'price_range' => [
                    'min' => UsedCars::published()->min('asking_price'),
                    'max' => UsedCars::published()->max('asking_price')
                ]
            ];
        });

        return response()->json([
            'success' => true,
            'data' => $filters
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
        $stats = Cache::remember('used_car_stats_v1', 3600, function () {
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
}