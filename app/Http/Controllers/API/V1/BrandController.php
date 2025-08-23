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
     * Handle base64 logo data and save it as a file
     */
    protected function handleBase64Logo($base64Data, $filename)
    {
        try {
            \Log::info('Processing base64 logo data', [
                'filename' => $filename,
                'base64_length' => strlen($base64Data),
                'base64_prefix' => substr($base64Data, 0, 50), // First 50 chars for debugging
            ]);
            
            // Remove data URL prefix if present
            $base64Data = preg_replace('#^data:image/[^;]+;base64,#', '', $base64Data);
            
            \Log::info('Base64 data after prefix removal', [
                'base64_length' => strlen($base64Data),
                'base64_prefix' => substr($base64Data, 0, 50),
            ]);
            
            // Decode base64 data
            $imageData = base64_decode($base64Data);
            
            if ($imageData === false) {
                \Log::error('Failed to decode base64 data');
                return null;
            }
            
            \Log::info('Base64 decoded successfully', [
                'image_data_length' => strlen($imageData),
            ]);
            
            // Create temporary file
            $tempFilePath = tempnam(sys_get_temp_dir(), 'brand_logo_');
            file_put_contents($tempFilePath, $imageData);
            
            \Log::info('Temporary file created', [
                'temp_file_path' => $tempFilePath,
                'file_size' => filesize($tempFilePath),
            ]);
            
            // Create UploadedFile instance
            $uploadedFile = new \Illuminate\Http\UploadedFile(
                $tempFilePath,
                $filename,
                mime_content_type($tempFilePath),
                null,
                true // Test mode
            );
            
            \Log::info('UploadedFile instance created', [
                'original_name' => $uploadedFile->getClientOriginalName(),
                'mime_type' => $uploadedFile->getMimeType(),
                'file_size' => $uploadedFile->getSize(),
            ]);
            
            // Upload using file service
            $logoPath = $this->fileService->uploadFile($uploadedFile, 'brands/logos');
            
            \Log::info('File uploaded successfully', [
                'logo_path' => $logoPath,
            ]);
            
            // Clean up temporary file
            unlink($tempFilePath);
            
            return $logoPath;
        } catch (\Exception $e) {
            \Log::error('Failed to process base64 logo: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString(),
            ]);
            return null;
        }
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
            // Log incoming request data for debugging
            \Log::info('Brand store request received', [
                'all_request_data' => $request->all(),
                'has_file_logo' => $request->hasFile('logo'),
                'has_base64_logo' => $request->has('logo_base64'),
                'has_logo_filename' => $request->has('logo_filename'),
                'file_keys' => array_keys($request->allFiles()),
                'content_type' => $request->header('Content-Type'),
                'user_id' => $request->user()?->id,
            ]);

            $data = $request->validated();

            // Handle logo upload from file
            if ($request->hasFile('logo')) {
                \Log::info('Processing file upload for brand logo', [
                    'file_name' => $request->file('logo')->getClientOriginalName(),
                    'file_size' => $request->file('logo')->getSize(),
                    'file_mime' => $request->file('logo')->getMimeType(),
                ]);
                
                $logoPath = $this->fileService->uploadFile(
                    $request->file('logo'),
                    'brands/logos'
                );
                $data['logo_path'] = $logoPath;
            }
            // Handle base64 logo data
            elseif ($request->has('logo_base64') && $request->has('logo_filename')) {
                \Log::info('Processing base64 logo data', [
                    'logo_filename' => $request->input('logo_filename'),
                    'base64_length' => strlen($request->input('logo_base64')),
                ]);
                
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

            \Log::info('Creating brand with data', ['data' => $data]);
            
            $brand = Brand::create($data);

            \Log::info('Brand created successfully', ['brand_id' => $brand->id]);

            return $this->successResponse(
                new BrandResource($brand),
                'Brand created successfully',
                201
            );
        } catch (\Exception $e) {
            \Log::error('Failed to create brand', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            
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
            // Log incoming request data for debugging
            \Log::info('Brand update request received', [
                'brand_id' => $brand->id,
                'all_request_data' => $request->all(),
                'has_file_logo' => $request->hasFile('logo'),
                'has_base64_logo' => $request->has('logo_base64'),
                'has_logo_filename' => $request->has('logo_filename'),
                'file_keys' => array_keys($request->allFiles()),
                'content_type' => $request->header('Content-Type'),
                'user_id' => $request->user()?->id,
            ]);

            $data = $request->validated();

            // Handle logo upload from file
            if ($request->hasFile('logo')) {
                \Log::info('Processing file upload for brand logo update', [
                    'brand_id' => $brand->id,
                    'file_name' => $request->file('logo')->getClientOriginalName(),
                    'file_size' => $request->file('logo')->getSize(),
                    'file_mime' => $request->file('logo')->getMimeType(),
                ]);
                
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
                \Log::info('Processing base64 logo data for update', [
                    'brand_id' => $brand->id,
                    'logo_filename' => $request->input('logo_filename'),
                    'base64_length' => strlen($request->input('logo_base64')),
                ]);
                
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

            \Log::info('Updating brand with data', ['brand_id' => $brand->id, 'data' => $data]);
            
            $brand->update($data);

            \Log::info('Brand updated successfully', ['brand_id' => $brand->id]);

            return $this->successResponse(
                new BrandResource($brand),
                'Brand updated successfully'
            );
        } catch (\Exception $e) {
            \Log::error('Failed to update brand', [
                'brand_id' => $brand->id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            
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