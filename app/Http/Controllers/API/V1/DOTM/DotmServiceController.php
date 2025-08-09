<?php

namespace App\Http\Controllers\API\V1\DOTM;

use App\Http\Controllers\Controller;
use App\Models\DOTM\DotmService;
use App\Models\DOTM\DotmServiceCategory;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class DotmServiceController extends Controller
{
    /**
     * Get all service categories with their active services (Public endpoint).
     */
    public function getPublicServices(): JsonResponse
    {
        try {
            $categories = DotmServiceCategory::active()
                ->ordered()
                ->with(['activeServices' => function ($query) {
                    $query->select([
                        'id', 'category_id', 'name', 'slug', 'description',
                        'processing_time_days', 'total_estimated_cost', 
                        'required_documents', 'difficulty_level', 'can_be_expedited'
                    ]);
                }])
                ->get()
                ->map(function ($category) {
                    return [
                        'id' => $category->id,
                        'name' => $category->name,
                        'slug' => $category->slug,
                        'description' => $category->description,
                        'icon' => $category->icon,
                        'services' => $category->activeServices->map(function ($service) {
                            return [
                                'id' => $service->id,
                                'name' => $service->name,
                                'slug' => $service->slug,
                                'description' => $service->description,
                                'processing_time_days' => $service->processing_time_days,
                                'total_estimated_cost' => $service->total_estimated_cost,
                                'required_documents' => $service->required_documents,
                                'difficulty_level' => $service->difficulty_level,
                                'can_be_expedited' => $service->can_be_expedited,
                                'formatted_price' => $service->formatted_price,
                                'estimated_completion_date' => $service->estimated_completion_date,
                            ];
                        }),
                    ];
                });

            return response()->json([
                'success' => true,
                'data' => [
                    'categories' => $categories,
                ],
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch services.',
                'error' => config('app.debug') ? $e->getMessage() : null,
            ], 500);
        }
    }

    /**
     * Get service categories (Public endpoint).
     */
    public function getCategories(): JsonResponse
    {
        try {
            $categories = DotmServiceCategory::active()
                ->ordered()
                ->withCount('activeServices')
                ->get()
                ->map(function ($category) {
                    return [
                        'id' => $category->id,
                        'name' => $category->name,
                        'slug' => $category->slug,
                        'description' => $category->description,
                        'icon' => $category->icon,
                        'service_count' => $category->active_services_count,
                    ];
                });

            return response()->json([
                'success' => true,
                'data' => [
                    'categories' => $categories,
                ],
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch categories.',
                'error' => config('app.debug') ? $e->getMessage() : null,
            ], 500);
        }
    }

    /**
     * Get detailed information about a specific service (Public endpoint).
     */
    public function getServiceDetails(string $slug): JsonResponse
    {
        try {
            $service = DotmService::where('slug', $slug)
                ->where('is_active', true)
                ->with(['category:id,name,slug'])
                ->first();

            if (!$service) {
                return response()->json([
                    'success' => false,
                    'message' => 'Service not found.',
                ], 404);
            }

            $serviceData = [
                'id' => $service->id,
                'name' => $service->name,
                'slug' => $service->slug,
                'description' => $service->description,
                'detailed_description' => $service->detailed_description,
                'category' => [
                    'id' => $service->category->id,
                    'name' => $service->category->name,
                    'slug' => $service->category->slug,
                ],
                'required_documents' => $service->required_documents,
                'processing_time_days' => $service->processing_time_days,
                'government_fee' => $service->government_fee,
                'service_fee' => $service->service_fee,
                'total_estimated_cost' => $service->total_estimated_cost,
                'formatted_price' => $service->formatted_price,
                'prerequisites' => $service->prerequisites,
                'important_notes' => $service->important_notes,
                'difficulty_level' => $service->difficulty_level,
                'requires_physical_visit' => $service->requires_physical_visit,
                'can_be_expedited' => $service->can_be_expedited,
                'expedited_processing_time' => $service->getExpeditedProcessingTime(),
                'estimated_completion_date' => $service->estimated_completion_date,
                'popularity_score' => $service->popularity_score,
                'faqs' => [], // TODO: Add FAQs when model is created
                'meta_data' => $service->meta_data,
            ];

            return response()->json([
                'success' => true,
                'data' => $serviceData,
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch service details.',
                'error' => config('app.debug') ? $e->getMessage() : null,
            ], 500);
        }
    }

    /**
     * Search services (Public endpoint).
     */
    public function searchServices(Request $request): JsonResponse
    {
        try {
            $query = $request->get('q', '');
            $categoryId = $request->get('category_id');
            $difficulty = $request->get('difficulty');
            $expeditable = $request->get('can_be_expedited');
            $limit = min($request->get('limit', 20), 50);

            $services = DotmService::active()
                ->with('category:id,name,slug')
                ->when($query, function ($q) use ($query) {
                    $q->search($query);
                })
                ->when($categoryId, function ($q) use ($categoryId) {
                    $q->byCategory($categoryId);
                })
                ->when($difficulty, function ($q) use ($difficulty) {
                    $q->byDifficulty($difficulty);
                })
                ->when($expeditable !== null, function ($q) use ($expeditable) {
                    $q->where('can_be_expedited', $expeditable === 'true');
                })
                ->popular()
                ->limit($limit)
                ->get()
                ->map(function ($service) {
                    return [
                        'id' => $service->id,
                        'name' => $service->name,
                        'slug' => $service->slug,
                        'description' => $service->description,
                        'category' => $service->category,
                        'processing_time_days' => $service->processing_time_days,
                        'total_estimated_cost' => $service->total_estimated_cost,
                        'formatted_price' => $service->formatted_price,
                        'difficulty_level' => $service->difficulty_level,
                        'can_be_expedited' => $service->can_be_expedited,
                        'popularity_score' => $service->popularity_score,
                    ];
                });

            return response()->json([
                'success' => true,
                'data' => [
                    'services' => $services,
                    'query' => $query,
                    'total_found' => $services->count(),
                ],
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Search failed.',
                'error' => config('app.debug') ? $e->getMessage() : null,
            ], 500);
        }
    }

    /**
     * Get services by category (Public endpoint).
     */
    public function getServicesByCategory(string $categorySlug): JsonResponse
    {
        try {
            $category = DotmServiceCategory::where('slug', $categorySlug)
                ->where('is_active', true)
                ->with(['activeServices' => function ($query) {
                    $query->popular();
                }])
                ->first();

            if (!$category) {
                return response()->json([
                    'success' => false,
                    'message' => 'Category not found.',
                ], 404);
            }

            $services = $category->activeServices->map(function ($service) {
                return [
                    'id' => $service->id,
                    'name' => $service->name,
                    'slug' => $service->slug,
                    'description' => $service->description,
                    'processing_time_days' => $service->processing_time_days,
                    'total_estimated_cost' => $service->total_estimated_cost,
                    'formatted_price' => $service->formatted_price,
                    'difficulty_level' => $service->difficulty_level,
                    'can_be_expedited' => $service->can_be_expedited,
                    'required_documents' => $service->required_documents,
                ];
            });

            return response()->json([
                'success' => true,
                'data' => [
                    'category' => [
                        'id' => $category->id,
                        'name' => $category->name,
                        'slug' => $category->slug,
                        'description' => $category->description,
                        'icon' => $category->icon,
                    ],
                    'services' => $services,
                ],
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch services.',
                'error' => config('app.debug') ? $e->getMessage() : null,
            ], 500);
        }
    }

    /**
     * Get popular services (Public endpoint).
     */
    public function getPopularServices(Request $request): JsonResponse
    {
        try {
            $limit = min($request->get('limit', 10), 20);

            $services = DotmService::active()
                ->with('category:id,name,slug')
                ->popular()
                ->limit($limit)
                ->get()
                ->map(function ($service) {
                    return [
                        'id' => $service->id,
                        'name' => $service->name,
                        'slug' => $service->slug,
                        'description' => $service->description,
                        'category' => $service->category,
                        'processing_time_days' => $service->processing_time_days,
                        'total_estimated_cost' => $service->total_estimated_cost,
                        'formatted_price' => $service->formatted_price,
                        'difficulty_level' => $service->difficulty_level,
                        'popularity_score' => $service->popularity_score,
                    ];
                });

            return response()->json([
                'success' => true,
                'data' => [
                    'services' => $services,
                ],
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch popular services.',
                'error' => config('app.debug') ? $e->getMessage() : null,
            ], 500);
        }
    }
}