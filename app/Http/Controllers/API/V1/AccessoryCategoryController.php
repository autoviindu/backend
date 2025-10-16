<?php

namespace App\Http\Controllers\API\V1;

use App\Http\Controllers\Controller;
use App\Models\AccessoryCategory;
use App\Http\Requests\StoreAccessoryCategoryRequest;
use App\Http\Requests\UpdateAccessoryCategoryRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AccessoryCategoryController extends Controller
{
    /**
     * Get all accessory categories with pagination and search
     */
    public function index(Request $request)
    {
        try {
            $query = AccessoryCategory::select([
                'id', 'name', 'slug', 'created_at', 'updated_at'
            ])->withCount('accessories');

            // Search functionality
            if ($request->filled('search')) {
                $searchTerm = $request->search;
                $query->where(function ($q) use ($searchTerm) {
                    $q->where('name', 'like', "{$searchTerm}%")
                      ->orWhere('slug', 'like', "{$searchTerm}%");
                });
            }

            // Sorting
            $sortField = $request->get('sort_field', 'name');
            $sortDirection = $request->get('sort_direction', 'asc');

            $allowedSortFields = ['name', 'slug', 'created_at', 'updated_at', 'accessories_count'];
            if (in_array($sortField, $allowedSortFields)) {
                $query->orderBy($sortField, $sortDirection);
            } else {
                $query->orderBy('name', 'asc');
            }

            // Pagination
            $perPage = min($request->get('per_page', 15), 100);
            $categories = $query->paginate($perPage);

            return response()->json([
                'data' => $categories->items(),
                'meta' => [
                    'current_page' => $categories->currentPage(),
                    'last_page' => $categories->lastPage(),
                    'per_page' => $categories->perPage(),
                    'total' => $categories->total(),
                    'from' => $categories->firstItem(),
                    'to' => $categories->lastItem(),
                ],
                'success' => true
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'error' => 'Failed to retrieve accessory categories: ' . $e->getMessage(),
                'data' => [],
                'success' => false
            ], 500);
        }
    }

    /**
     * Get a specific accessory category by ID
     */
    public function show($id)
    {
        try {
            $category = AccessoryCategory::withCount('accessories')->findOrFail($id);

            return response()->json([
                'data' => [
                    'id' => $category->id,
                    'name' => $category->name,
                    'slug' => $category->slug,
                    'accessories_count' => $category->accessories_count,
                    'created_at' => $category->created_at ? $category->created_at->format('Y-m-d H:i:s') : null,
                    'updated_at' => $category->updated_at ? $category->updated_at->format('Y-m-d H:i:s') : null,
                ],
                'success' => true
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'error' => 'Accessory category not found',
                'success' => false
            ], 404);
        }
    }

    /**
     * Create a new accessory category
     */
    public function store(StoreAccessoryCategoryRequest $request)
    {
        try {
            DB::beginTransaction();

            $category = AccessoryCategory::create($request->validated());

            DB::commit();

            return response()->json([
                'message' => 'Accessory category created successfully',
                'data' => $category,
                'success' => true
            ], 201);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'error' => 'Failed to create accessory category: ' . $e->getMessage(),
                'success' => false
            ], 500);
        }
    }

    /**
     * Update an existing accessory category
     */
    public function update(UpdateAccessoryCategoryRequest $request, $id)
    {
        try {
            $category = AccessoryCategory::findOrFail($id);

            DB::beginTransaction();

            $category->update($request->validated());

            DB::commit();

            return response()->json([
                'message' => 'Accessory category updated successfully',
                'data' => $category->fresh(),
                'success' => true
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'error' => 'Failed to update accessory category: ' . $e->getMessage(),
                'success' => false
            ], 500);
        }
    }

    /**
     * Delete an accessory category
     */
    public function destroy($id)
    {
        try {
            $category = AccessoryCategory::findOrFail($id);

            // Check if category has accessories
            $accessoryCount = $category->accessories()->count();
            if ($accessoryCount > 0) {
                return response()->json([
                    'error' => "Cannot delete category. It has {$accessoryCount} associated accessories.",
                    'success' => false
                ], 422);
            }

            DB::beginTransaction();

            $category->delete();

            DB::commit();

            return response()->json([
                'message' => 'Accessory category deleted successfully',
                'success' => true
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'error' => 'Failed to delete accessory category: ' . $e->getMessage(),
                'success' => false
            ], 500);
        }
    }

    /**
     * Get all categories for dropdown selection
     */
    public function dropdown(Request $request)
    {
        try {
            $query = AccessoryCategory::select('id', 'name', 'slug')->ordered();

            // Search functionality
            if ($request->filled('search')) {
                $searchTerm = $request->search;
                $query->where('name', 'like', "{$searchTerm}%");
            }

            $categories = $query->get();

            return response()->json([
                'data' => $categories,
                'success' => true
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'error' => 'Failed to retrieve categories: ' . $e->getMessage(),
                'data' => [],
                'success' => false
            ], 500);
        }
    }
}