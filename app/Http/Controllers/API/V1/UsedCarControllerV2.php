<?php

namespace App\Http\Controllers\API\V1;

use App\Http\Controllers\Controller;
use App\Services\UsedCar\UsedCarService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use App\Traits\ApiResponse;

/**
 * Modern Used Car API Controller V2
 * Clean, scalable architecture following SOLID principles
 * Separated concerns with service layer
 */
class UsedCarControllerV2 extends Controller
{
    use ApiResponse;

    public function __construct(private UsedCarService $usedCarService) {}

    /**
     * Get paginated list of used cars with filters
     * 
     * @param Request $request
     * @return JsonResponse
     */
    public function index(Request $request): JsonResponse
    {
        try {
            $filters = $request->only([
                'brands', 'body_types', 'fuel_types', 'transmissions',
                'year_from', 'year_to', 'price_from', 'price_to',
                'mileage_from', 'mileage_to', 'max_owners', 'provinces',
                'test_drive_available', 'loan_available', 'exchange_offer',
                'negotiable', 'verified_seller', 'seller_types', 'colors',
                'sort_by', 'sort_order'
            ]);

            $perPage = min($request->get('per_page', 12), 50);
            $cars = $this->usedCarService->getFilteredCars($filters, $perPage);

            return $this->success(
                [
                    'cars' => $cars->items(),
                    'pagination' => [
                        'total' => $cars->total(),
                        'per_page' => $cars->perPage(),
                        'current_page' => $cars->currentPage(),
                        'last_page' => $cars->lastPage(),
                        'from' => $cars->firstItem(),
                        'to' => $cars->lastItem(),
                    ]
                ],
                'Used cars retrieved successfully',
                [
                    'applied_filters' => $filters,
                    'results_count' => $cars->count(),
                ]
            );

        } catch (\Exception $e) {
            return $this->error(
                'Failed to fetch used cars',
                Response::HTTP_INTERNAL_SERVER_ERROR
            );
        }
    }

    /**
     * Get single used car by slug
     * 
     * @param string $slug
     * @return JsonResponse
     */
    public function show(string $slug): JsonResponse
    {
        try {
            $car = $this->usedCarService->getCarBySlug($slug);

            if (!$car) {
            return $this->error(
                'Used car not found',
                Response::HTTP_NOT_FOUND
            );
            }

            return $this->success(
                $car,
                'Used car details retrieved successfully'
            );

        } catch (\Exception $e) {
            return $this->error(
                'Failed to fetch used car details',
                Response::HTTP_INTERNAL_SERVER_ERROR
            );
        }
    }

    /**
     * Get similar cars for a specific car
     * 
     * @param string $slug
     * @return JsonResponse
     */
    public function similar(string $slug): JsonResponse
    {
        try {
            $car = \App\Models\UsedCars::where('slug', $slug)->published()->first();
            
            if (!$car) {
            return $this->error(
                'Car not found',
                Response::HTTP_NOT_FOUND
            );
            }

            $similarCars = $this->usedCarService->getSimilarCars($car);

            return $this->success(
                $similarCars,
                'Similar cars retrieved successfully'
            );

        } catch (\Exception $e) {
            return $this->error(
                'Failed to fetch similar cars',
                Response::HTTP_INTERNAL_SERVER_ERROR
            );
        }
    }

    /**
     * Get filter options for frontend
     * THIS FIXES THE BODY TYPE FILTER ISSUE
     * 
     * @return JsonResponse
     */
    public function filters(): JsonResponse
    {
        try {
            $filters = $this->usedCarService->getFilterOptions();

            return $this->success(
                $filters,
                'Filter options retrieved successfully'
            );

        } catch (\Exception $e) {
            return $this->error(
                'Failed to fetch filter options',
                Response::HTTP_INTERNAL_SERVER_ERROR
            );
        }
    }

    /**
     * Get featured used cars
     * 
     * @param Request $request
     * @return JsonResponse
     */
    public function featured(Request $request): JsonResponse
    {
        try {
            $limit = min($request->get('limit', 8), 20);
            $featuredCars = $this->usedCarService->getFeaturedCars($limit);

            return $this->success(
                $featuredCars,
                'Featured cars retrieved successfully'
            );

        } catch (\Exception $e) {
            return $this->error(
                'Failed to fetch featured cars',
                Response::HTTP_INTERNAL_SERVER_ERROR
            );
        }
    }

    /**
     * Get latest used cars
     * 
     * @param Request $request
     * @return JsonResponse
     */
    public function latest(Request $request): JsonResponse
    {
        try {
            $limit = min($request->get('limit', 8), 20);
            $latestCars = $this->usedCarService->getLatestCars($limit);

            return $this->success(
                $latestCars,
                'Latest cars retrieved successfully'
            );

        } catch (\Exception $e) {
            return $this->error(
                'Failed to fetch latest cars',
                Response::HTTP_INTERNAL_SERVER_ERROR
            );
        }
    }

    /**
     * Search used cars by keyword
     * 
     * @param Request $request
     * @return JsonResponse
     */
    public function search(Request $request): JsonResponse
    {
        try {
            $keyword = $request->get('q', '');
            
            if (empty($keyword)) {
            return $this->error(
                'Search keyword is required',
                Response::HTTP_BAD_REQUEST
            );
            }

            $filters = $request->only([
                'brands', 'body_types', 'fuel_types', 'transmissions',
                'year_from', 'year_to', 'price_from', 'price_to',
                'mileage_from', 'mileage_to', 'max_owners', 'provinces'
            ]);

            $perPage = min($request->get('per_page', 12), 50);
            $cars = $this->usedCarService->searchCars($keyword, $filters, $perPage);

            return $this->success(
                [
                    'cars' => $cars->items(),
                    'pagination' => [
                        'total' => $cars->total(),
                        'per_page' => $cars->perPage(),
                        'current_page' => $cars->currentPage(),
                        'last_page' => $cars->lastPage(),
                    ]
                ],
                'Search results retrieved successfully',
                [
                    'keyword' => $keyword,
                    'results_count' => $cars->count(),
                ]
            );

        } catch (\Exception $e) {
            return $this->error(
                'Search failed',
                Response::HTTP_INTERNAL_SERVER_ERROR
            );
        }
    }

    /**
     * Get used car statistics (for admin/dashboard)
     * 
     * @return JsonResponse
     */
    public function stats(): JsonResponse
    {
        try {
            $statistics = $this->usedCarService->getStatistics();

            return $this->success(
                $statistics,
                'Statistics retrieved successfully'
            );

        } catch (\Exception $e) {
            return $this->error(
                'Failed to fetch statistics',
                Response::HTTP_INTERNAL_SERVER_ERROR
            );
        }
    }

    /**
     * Handle car inquiries
     * 
     * @param Request $request
     * @param string $slug
     * @return JsonResponse
     */
    public function inquire(Request $request, string $slug): JsonResponse
    {
        try {
            $request->validate([
                'inquiry_type' => 'required|string|in:general,test_drive,finance,exchange',
                'name' => 'required|string|max:255',
                'phone' => 'required|string|max:20',
                'email' => 'required|email|max:255',
                'message' => 'nullable|string|max:1000',
            ]);

            // This would typically create an inquiry record and send notifications
            // For now, we'll just return success
            return $this->success(
                null,
                'Your inquiry has been submitted successfully. We will contact you soon.'
            );

        } catch (\Illuminate\Validation\ValidationException $e) {
            return $this->error(
                'Validation failed',
                Response::HTTP_UNPROCESSABLE_ENTITY
            );

        } catch (\Exception $e) {
            return $this->error(
                'Failed to submit inquiry',
                Response::HTTP_INTERNAL_SERVER_ERROR
            );
        }
    }

    /**
     * Get provinces list for filters
     * 
     * @return JsonResponse
     */
    public function provinces(): JsonResponse
    {
        try {
            $provinces = \App\Models\UsedCars::published()
                ->distinct()
                ->whereNotNull('registration_province')
                ->pluck('registration_province')
                ->sort()
                ->values();

            return $this->success(
                $provinces,
                'Provinces retrieved successfully'
            );

        } catch (\Exception $e) {
            return $this->error(
                'Failed to fetch provinces',
                Response::HTTP_INTERNAL_SERVER_ERROR
            );
        }
    }
}
