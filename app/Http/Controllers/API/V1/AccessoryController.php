<?php

namespace App\Http\Controllers\API\V1;

use App\Http\Controllers\Controller;
use App\Models\Accessory;
use App\Models\AccessoryCategory;
use App\Http\Requests\StoreAccessoryRequest;
use App\Http\Requests\UpdateAccessoryRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AccessoryController extends Controller
{
    /**
     * Get all accessories with pagination and search
     */
    public function index(Request $request)
    {
        try {
            $query = Accessory::select([
                'id', 'category_id', 'name', 'created_at', 'updated_at'
            ])->with(['category:id,name,slug']);

            // Filter by category
            if ($request->filled('category_id')) {
                $query->where('category_id', $request->category_id);
            }

            // Search functionality
            if ($request->filled('search')) {
                $searchTerm = $request->search;
                $query->where(function ($q) use ($searchTerm) {
                    $q->where('name', 'like', "{$searchTerm}%");
                });
            }

            // Sorting
            $sortField = $request->get('sort_field', 'name');
            $sortDirection = $request->get('sort_direction', 'asc');

            $allowedSortFields = ['name', 'created_at', 'updated_at', 'category_id'];
            if (in_array($sortField, $allowedSortFields)) {
                $query->orderBy($sortField, $sortDirection);
            } else {
                $query->orderBy('name', 'asc');
            }

            // Pagination
            $perPage = min($request->get('per_page', 15), 100);
            $accessories = $query->paginate($perPage);

            return response()->json([
                'data' => $accessories->items(),
                'meta' => [
                    'current_page' => $accessories->currentPage(),
                    'last_page' => $accessories->lastPage(),
                    'per_page' => $accessories->perPage(),
                    'total' => $accessories->total(),
                    'from' => $accessories->firstItem(),
                    'to' => $accessories->lastItem(),
                ],
                'success' => true
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'error' => 'Failed to retrieve accessories: ' . $e->getMessage(),
                'data' => [],
                'success' => false
            ], 500);
        }
    }

    /**
     * Get a specific accessory by ID
     */
    public function show($id)
    {
        try {
            $accessory = Accessory::with(['category:id,name,slug'])->findOrFail($id);

            return response()->json([
                'data' => [
                    'id' => $accessory->id,
                    'category_id' => $accessory->category_id,
                    'category' => $accessory->category,
                    'name' => $accessory->name,
                    'created_at' => $accessory->created_at ? $accessory->created_at->format('Y-m-d H:i:s') : null,
                    'updated_at' => $accessory->updated_at ? $accessory->updated_at->format('Y-m-d H:i:s') : null,
                ],
                'success' => true
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'error' => 'Accessory not found',
                'success' => false
            ], 404);
        }
    }

    /**
     * Create a new accessory
     */
    public function store(StoreAccessoryRequest $request)
    {
        try {
            DB::beginTransaction();

            $accessory = Accessory::create($request->validated());

            // Load category relationship
            $accessory->load(['category:id,name,slug']);

            DB::commit();

            return response()->json([
                'message' => 'Accessory created successfully',
                'data' => $accessory,
                'success' => true
            ], 201);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'error' => 'Failed to create accessory: ' . $e->getMessage(),
                'success' => false
            ], 500);
        }
    }

    /**
     * Update an existing accessory
     */
    public function update(UpdateAccessoryRequest $request, $id)
    {
        try {
            $accessory = Accessory::findOrFail($id);

            DB::beginTransaction();

            $accessory->update($request->validated());

            // Reload category relationship
            $accessory->load(['category:id,name,slug']);

            DB::commit();

            return response()->json([
                'message' => 'Accessory updated successfully',
                'data' => $accessory->fresh(),
                'success' => true
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'error' => 'Failed to update accessory: ' . $e->getMessage(),
                'success' => false
            ], 500);
        }
    }

    /**
     * Delete an accessory
     */
    public function destroy($id)
    {
        try {
            $accessory = Accessory::findOrFail($id);

            // Check if accessory is associated with any cars
            $carCount = $accessory->cars()->count();
            if ($carCount > 0) {
                return response()->json([
                    'error' => "Cannot delete accessory. It is associated with {$carCount} car(s).",
                    'success' => false
                ], 422);
            }

            DB::beginTransaction();

            $accessory->delete();

            DB::commit();

            return response()->json([
                'message' => 'Accessory deleted successfully',
                'success' => true
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'error' => 'Failed to delete accessory: ' . $e->getMessage(),
                'success' => false
            ], 500);
        }
    }

    /**
     * Get accessories by category
     */
    public function getByCategory($categoryId)
    {
        try {
            $category = AccessoryCategory::findOrFail($categoryId);

            $accessories = Accessory::where('category_id', $categoryId)
                ->select('id', 'name', 'category_id')
                ->ordered()
                ->get();

            return response()->json([
                'data' => [
                    'category' => [
                        'id' => $category->id,
                        'name' => $category->name,
                        'slug' => $category->slug,
                    ],
                    'accessories' => $accessories,
                ],
                'success' => true
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'error' => 'Category not found or failed to retrieve accessories',
                'success' => false
            ], 404);
        }
    }

    /**
     * Get all accessories for dropdown selection
     */
    public function dropdown(Request $request)
    {
        try {
            $query = Accessory::select('id', 'name', 'category_id')->with(['category:id,name']);

            // Filter by category if provided
            if ($request->filled('category_id')) {
                $query->where('category_id', $request->category_id);
            }

            // Search functionality
            if ($request->filled('search')) {
                $searchTerm = $request->search;
                $query->where('name', 'like', "{$searchTerm}%");
            }

            $accessories = $query->ordered()->get();

            return response()->json([
                'data' => $accessories,
                'success' => true
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'error' => 'Failed to retrieve accessories: ' . $e->getMessage(),
                'data' => [],
                'success' => false
            ], 500);
        }
    }
}