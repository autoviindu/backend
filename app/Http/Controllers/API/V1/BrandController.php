<?php

namespace App\Http\Controllers\API\V1;

use App\Http\Controllers\Controller;
use App\Models\Brand;
use App\Http\Resources\BrandResource;
use App\Http\Requests\StoreBrandRequest;
use App\Services\FileService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;
use App\Http\Traits\ApiResponse;

class BrandController extends Controller
{
    use ApiResponse;

    protected $fileService;

    public function __construct(FileService $fileService)
    {
        $this->fileService = $fileService;
    }

    /**
     * Display a listing of brands
     */
    public function index(Request $request): JsonResponse
    {
        // Cache key based on request parameters
        $cacheKey = 'brands_index_' . md5(serialize($request->only(['active', 'search', 'per_page', 'page'])));
        
        return Cache::remember($cacheKey, 1800, function () use ($request) {
            try {
                // Optimized query with selective fields
                $query = Brand::select(['id', 'name', 'slug', 'logo_path', 'is_active', 'created_at', 'updated_at']);

                // Filter by active status
                if ($request->has('active')) {
                    $query->where('is_active', $request->boolean('active'));
                }

                // Search by name with index optimization
                if ($request->filled('search')) {
                    $query->where('name', 'like', $request->search . '%'); // Use prefix search for better index usage
                }

                // Order by name by default
                $query->orderBy('name');

                // Paginate or get all
                if ($request->has('per_page')) {
                    $brands = $query->paginate($request->per_page);
                    return $this->successResponse(
                        BrandResource::collection($brands->items()),
                        'Brands retrieved successfully',
                        [
                            'pagination' => [
                                'current_page' => $brands->currentPage(),
                                'last_page' => $brands->lastPage(),
                                'per_page' => $brands->perPage(),
                                'total' => $brands->total(),
                            ]
                        ]
                    );
                } else {
                    $brands = $query->get();
                    return response()->json(BrandResource::collection($brands));
                }
            } catch (\Exception $e) {
                return response()->json(['error' => 'Failed to retrieve brands'], 500);
            }
        });
    }

    /**
     * Store a newly created brand
     */
    public function store(StoreBrandRequest $request): JsonResponse
    {
        try {
            $data = $request->validated();

            // Handle logo upload
            if ($request->hasFile('logo')) {
                $logoPath = $this->fileService->uploadFile(
                    $request->file('logo'),
                    'brands/logos'
                );
                $data['logo_path'] = $logoPath;
            }

            $brand = Brand::create($data);

            return $this->successResponse(
                new BrandResource($brand),
                'Brand created successfully',
                201
            );
        } catch (\Exception $e) {
            return $this->errorResponse('Failed to create brand', 500);
        }
    }

    /**
     * Display the specified brand
     */
    public function show(Brand $brand): JsonResponse
    {
        try {
            // Load relationships if needed
            $brand->load(['cars', 'usedCars']);
            
            return $this->successResponse(
                new BrandResource($brand),
                'Brand retrieved successfully'
            );
        } catch (\Exception $e) {
            return $this->errorResponse('Brand not found', 404);
        }
    }

    /**
     * Update the specified brand
     */
    public function update(StoreBrandRequest $request, Brand $brand): JsonResponse
    {
        try {
            $data = $request->validated();

            // Handle logo upload
            if ($request->hasFile('logo')) {
                // Delete old logo if exists
                if ($brand->logo_path) {
                    $this->fileService->deleteFile($brand->logo_path);
                }

                $logoPath = $this->fileService->uploadFile(
                    $request->file('logo'),
                    'brands/logos'
                );
                $data['logo_path'] = $logoPath;
            }

            $brand->update($data);

            return $this->successResponse(
                new BrandResource($brand),
                'Brand updated successfully'
            );
        } catch (\Exception $e) {
            return $this->errorResponse('Failed to update brand', 500);
        }
    }

    /**
     * Remove the specified brand
     */
    public function destroy(Brand $brand): JsonResponse
    {
        try {
            // Check if brand has associated cars
            if ($brand->cars()->count() > 0 || $brand->usedCars()->count() > 0) {
                return $this->errorResponse(
                    'Cannot delete brand with associated cars. Please remove or reassign cars first.',
                    400
                );
            }

            // Delete logo file if exists
            if ($brand->logo_path) {
                $this->fileService->deleteFile($brand->logo_path);
            }

            $brand->delete();

            return $this->successResponse(
                null,
                'Brand deleted successfully'
            );
        } catch (\Exception $e) {
            return $this->errorResponse('Failed to delete brand', 500);
        }
    }

    /**
     * Get brands with car counts
     */
    public function withCarCounts(): JsonResponse
    {
        return Cache::remember('brands_with_car_counts', 1800, function () {
            try {
                // Optimized query with selective fields and efficient counting
                $brands = Brand::select(['id', 'name', 'slug', 'logo_path', 'total_new_cars', 'total_used_cars', 'is_active'])
                    ->where('is_active', true)
                    ->where(function ($query) {
                        $query->where('total_new_cars', '>', 0)
                              ->orWhere('total_used_cars', '>', 0);
                    })
                    ->orderBy('name')
                    ->get();

                return $this->successResponse(
                    BrandResource::collection($brands),
                    'Brands with car counts retrieved successfully'
                );
            } catch (\Exception $e) {
                return $this->errorResponse('Failed to retrieve brands with car counts', 500);
            }
        });
    }

    /**
     * Toggle brand active status
     */
    public function toggleStatus(Brand $brand): JsonResponse
    {
        try {
            $brand->update(['is_active' => !$brand->is_active]);

            return $this->successResponse(
                new BrandResource($brand),
                'Brand status updated successfully'
            );
        } catch (\Exception $e) {
            return $this->errorResponse('Failed to update brand status', 500);
        }
    }
}