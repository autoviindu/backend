<?php

namespace App\Http\Controllers\API\V1;

use App\Http\Controllers\Controller;
use App\Models\Brand;
use App\Http\Resources\BrandResource;
use App\Http\Requests\StoreBrandRequest;
use App\Services\FileService;
use App\Services\CacheService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use App\Http\Traits\ApiResponse;
use App\Traits\LogsPerformance;

class BrandController extends Controller
{
    use ApiResponse, LogsPerformance;

    protected $fileService;
    protected $cacheService;

    public function __construct(FileService $fileService, CacheService $cacheService)
    {
        $this->fileService = $fileService;
        $this->cacheService = $cacheService;
    }

    /**
     * Handle base64 logo data and save it as a file
     */
    protected function handleBase64Logo($base64Data, $filename)
    {
        try {
            // Remove data URL prefix if present
            $base64Data = preg_replace('#^data:image/[^;]+;base64,#', '', $base64Data);
            
            // Decode base64 data
            $imageData = base64_decode($base64Data);
            
            if ($imageData === false) {
                Log::error('Failed to decode base64 logo data', ['filename' => $filename]);
                return null;
            }
            
            // Create temporary file
            $tempFilePath = tempnam(sys_get_temp_dir(), 'brand_logo_');
            file_put_contents($tempFilePath, $imageData);
            
            // Create UploadedFile instance
            $uploadedFile = new \Illuminate\Http\UploadedFile(
                $tempFilePath,
                $filename,
                mime_content_type($tempFilePath),
                null,
                true
            );
            
            // Upload using file service
            $logoPath = $this->fileService->uploadFile($uploadedFile, 'brands/logos');
            
            // Clean up temporary file
            unlink($tempFilePath);
            
            return $logoPath;
        } catch (\Exception $e) {
            $this->logError('Failed to process base64 logo', $e, ['filename' => $filename]);
            return null;
        }
    }

    /**
     * Display a listing of brands
     */
    public function index(Request $request): JsonResponse
    {
        try {
            if (!$request->has('search') && !$request->has('per_page')) {
                // Use cached brands for simple requests
                $brands = $this->cacheService->getBrands();
                return response()->json(BrandResource::collection($brands));
            }
            
            // Cache key based on request parameters for complex queries
            $cacheKey = 'brands_index_' . md5(serialize($request->only(['active', 'search', 'per_page', 'page'])));
            
            return Cache::remember($cacheKey, 1800, function () use ($request) {
                $query = Brand::select(['id', 'name', 'slug', 'logo_path', 'is_active', 'created_at', 'updated_at']);

                if ($request->has('active')) {
                    $query->where('is_active', $request->boolean('active'));
                }

                if ($request->filled('search')) {
                    $query->where('name', 'like', $request->search . '%');
                }

                $query->orderBy('name');

                if ($request->has('per_page')) {
                    $brands = $query->paginate($request->per_page);
                    return response()->json([
                        'status' => 'success',
                        'message' => 'Brands retrieved successfully',
                        'data' => BrandResource::collection($brands->items()),
                        'pagination' => [
                            'current_page' => $brands->currentPage(),
                            'last_page' => $brands->lastPage(),
                            'per_page' => $brands->perPage(),
                            'total' => $brands->total(),
                        ]
                    ]);
                } else {
                    $brands = $query->get();
                    return response()->json(BrandResource::collection($brands));
                }
            });
        } catch (\Exception $e) {
            return response()->json(['error' => 'Failed to retrieve brands'], 500);
        }
    }

    /**
     * Store a newly created brand
     */
    public function store(StoreBrandRequest $request): JsonResponse
    {
        try {
            $data = $request->validated();

            // Handle logo upload from file
            if ($request->hasFile('logo')) {
                $logoPath = $this->fileService->uploadFile(
                    $request->file('logo'),
                    'brands/logos'
                );
                $data['logo_path'] = $logoPath;
            }
            // Handle base64 logo data
            elseif ($request->has('logo_base64') && $request->has('logo_filename')) {
                $logoPath = $this->handleBase64Logo(
                    $request->input('logo_base64'),
                    $request->input('logo_filename')
                );
                if ($logoPath) {
                    $data['logo_path'] = $logoPath;
                }
            }

            // Generate slug from brand name
            if (isset($data['name'])) {
                $slug = \Illuminate\Support\Str::slug($data['name']);
                $originalSlug = $slug;
                $counter = 1;
                while (Brand::where('slug', $slug)->exists()) {
                    $slug = $originalSlug . '-' . $counter;
                    $counter++;
                }
                $data['slug'] = $slug;
            }
            
            $brand = Brand::create($data);
            
            // Clear brands cache
            $this->cacheService->clearBrandsCache();

            $this->logBusinessEvent('Brand created', ['brand_id' => $brand->id, 'name' => $brand->name]);

            return $this->successResponse(
                new BrandResource($brand),
                'Brand created successfully',
                201
            );
        } catch (\Exception $e) {
            $this->logError('Failed to create brand', $e);
            return $this->errorResponse('Failed to create brand: ' . $e->getMessage(), 500);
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

            // Handle logo upload from file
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
            // Handle base64 logo data
            elseif ($request->has('logo_base64') && $request->has('logo_filename')) {
                // Delete old logo if exists
                if ($brand->logo_path) {
                    $this->fileService->deleteFile($brand->logo_path);
                }

                $logoPath = $this->handleBase64Logo(
                    $request->input('logo_base64'),
                    $request->input('logo_filename')
                );
                if ($logoPath) {
                    $data['logo_path'] = $logoPath;
                }
            }

            // Generate slug from brand name if name is being updated
            if (isset($data['name'])) {
                $slug = \Illuminate\Support\Str::slug($data['name']);
                $originalSlug = $slug;
                $counter = 1;
                while (Brand::where('slug', $slug)->where('id', '!=', $brand->id)->exists()) {
                    $slug = $originalSlug . '-' . $counter;
                    $counter++;
                }
                $data['slug'] = $slug;
            }
            
            $brand->update($data);
            
            // Clear brands cache
            $this->cacheService->clearBrandsCache();

            $this->logBusinessEvent('Brand updated', ['brand_id' => $brand->id, 'name' => $brand->name]);

            return $this->successResponse(
                new BrandResource($brand),
                'Brand updated successfully'
            );
        } catch (\Exception $e) {
            $this->logError('Failed to update brand', $e, ['brand_id' => $brand->id]);
            return $this->errorResponse('Failed to update brand: ' . $e->getMessage(), 500);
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
            
            // Clear brands cache
            $this->cacheService->clearBrandsCache();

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
        try {
            $brands = $this->cacheService->getBrandsWithCarCounts();
            return $this->successResponse(
                BrandResource::collection($brands),
                'Brands with car counts retrieved successfully'
            );
        } catch (\Exception $e) {
            return $this->errorResponse('Failed to retrieve brands with car counts', 500);
        }
    }

    /**
     * Toggle brand active status
     */
    public function toggleStatus(Brand $brand): JsonResponse
    {
        try {
            $brand->update(['is_active' => !$brand->is_active]);
            
            // Clear brands cache
            $this->cacheService->clearBrandsCache();

            return $this->successResponse(
                new BrandResource($brand),
                'Brand status updated successfully'
            );
        } catch (\Exception $e) {
            return $this->errorResponse('Failed to update brand status', 500);
        }
    }
}