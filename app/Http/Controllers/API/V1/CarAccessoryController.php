<?php

namespace App\Http\Controllers\API\V1;

use App\Http\Controllers\Controller;
use App\Models\NewCars;
use App\Models\Accessory;
use App\Http\Requests\StoreCarAccessoryRequest;
use App\Http\Requests\UpdateCarAccessoryRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class CarAccessoryController extends Controller
{
    /**
     * Get all accessories for a specific car
     */
    public function index(Request $request, $carId)
    {
        try {
            $car = NewCars::findOrFail($carId);

            $query = $car->accessories()
                ->with(['category:id,name,slug'])
                ->select('accessories.id', 'accessories.name', 'accessories.category_id')
                ->addSelect('car_accessories.description', 'car_accessories.image_url', 'car_accessories.created_at', 'car_accessories.updated_at');

            // Search functionality
            if ($request->filled('search')) {
                $searchTerm = $request->search;
                $query->where(function ($q) use ($searchTerm) {
                    $q->where('accessories.name', 'like', "{$searchTerm}%")
                      ->orWhere('car_accessories.description', 'like', "%{$searchTerm}%");
                });
            }

            // Filter by category
            if ($request->filled('category_id')) {
                $query->where('accessories.category_id', $request->category_id);
            }

            // Sorting
            $sortField = $request->get('sort_field', 'accessories.name');
            $sortDirection = $request->get('sort_direction', 'asc');

            $allowedSortFields = ['accessories.name', 'car_accessories.created_at', 'car_accessories.updated_at'];
            if (in_array($sortField, $allowedSortFields)) {
                $query->orderBy($sortField, $sortDirection);
            } else {
                $query->orderBy('accessories.name', 'asc');
            }

            // Pagination
            $perPage = min($request->get('per_page', 15), 100);
            $accessories = $query->paginate($perPage);

            // Transform data to include full image URLs
            $transformedData = $accessories->through(function ($accessory) {
                return [
                    'id' => $accessory->id,
                    'name' => $accessory->name,
                    'category' => $accessory->category,
                    'description' => $accessory->pivot->description,
                    'image_url' => $accessory->pivot->image_url ? asset('storage/' . $accessory->pivot->image_url) : null,
                    'created_at' => $accessory->pivot->created_at ? $accessory->pivot->created_at->format('Y-m-d H:i:s') : null,
                    'updated_at' => $accessory->pivot->updated_at ? $accessory->pivot->updated_at->format('Y-m-d H:i:s') : null,
                ];
            });

            return response()->json([
                'data' => $transformedData->items(),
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
                'error' => 'Failed to retrieve car accessories: ' . $e->getMessage(),
                'data' => [],
                'success' => false
            ], 500);
        }
    }

    /**
     * Add an accessory to a car
     */
    public function store(StoreCarAccessoryRequest $request, $carId)
    {
        try {
            $car = NewCars::findOrFail($carId);
            $accessory = Accessory::findOrFail($request->accessory_id);

            // Check if accessory is already associated with this car
            $existingAssociation = $car->accessories()->where('accessory_id', $request->accessory_id)->exists();
            if ($existingAssociation) {
                return response()->json([
                    'error' => 'This accessory is already associated with this car',
                    'success' => false
                ], 422);
            }

            DB::beginTransaction();

            $imagePath = null;
            if ($request->hasFile('image')) {
                $imagePath = $request->file('image')->store('car-accessories', 'public');
            }

            $car->accessories()->attach($accessory->id, [
                'description' => $request->description,
                'image_url' => $imagePath,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            DB::commit();

            return response()->json([
                'message' => 'Accessory added to car successfully',
                'success' => true
            ], 201);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'error' => 'Failed to add accessory to car: ' . $e->getMessage(),
                'success' => false
            ], 500);
        }
    }

    /**
     * Update car-accessory association
     */
    public function update(UpdateCarAccessoryRequest $request, $carId, $accessoryId)
    {
        try {
            $car = NewCars::findOrFail($carId);
            $accessory = Accessory::findOrFail($accessoryId);

            // Check if association exists
            $association = $car->accessories()->where('accessory_id', $accessoryId)->first();
            if (!$association) {
                return response()->json([
                    'error' => 'Accessory is not associated with this car',
                    'success' => false
                ], 404);
            }

            DB::beginTransaction();

            $imagePath = $association->pivot->image_url;

            // Handle new image upload
            if ($request->hasFile('image')) {
                // Delete old image if exists
                if ($imagePath && Storage::disk('public')->exists($imagePath)) {
                    Storage::disk('public')->delete($imagePath);
                }
                $imagePath = $request->file('image')->store('car-accessories', 'public');
            }

            $car->accessories()->updateExistingPivot($accessoryId, [
                'description' => $request->description ?? $association->pivot->description,
                'image_url' => $imagePath,
                'updated_at' => now(),
            ]);

            DB::commit();

            return response()->json([
                'message' => 'Car accessory updated successfully',
                'success' => true
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'error' => 'Failed to update car accessory: ' . $e->getMessage(),
                'success' => false
            ], 500);
        }
    }

    /**
     * Remove an accessory from a car
     */
    public function destroy($carId, $accessoryId)
    {
        try {
            $car = NewCars::findOrFail($carId);
            $accessory = Accessory::findOrFail($accessoryId);

            // Check if association exists
            $association = $car->accessories()->where('accessory_id', $accessoryId)->first();
            if (!$association) {
                return response()->json([
                    'error' => 'Accessory is not associated with this car',
                    'success' => false
                ], 404);
            }

            DB::beginTransaction();

            // Delete image if exists
            if ($association->pivot->image_url && Storage::disk('public')->exists($association->pivot->image_url)) {
                Storage::disk('public')->delete($association->pivot->image_url);
            }

            $car->accessories()->detach($accessoryId);

            DB::commit();

            return response()->json([
                'message' => 'Accessory removed from car successfully',
                'success' => true
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'error' => 'Failed to remove accessory from car: ' . $e->getMessage(),
                'success' => false
            ], 500);
        }
    }

    /**
     * Get available accessories that can be added to a car
     */
    public function available(Request $request, $carId)
    {
        try {
            $car = NewCars::findOrFail($carId);

            // Get accessories already associated with this car
            $associatedAccessoryIds = $car->accessories()->pluck('accessories.id')->toArray();

            $query = Accessory::select('id', 'name', 'category_id')
                ->with(['category:id,name,slug'])
                ->whereNotIn('id', $associatedAccessoryIds);

            // Filter by category if provided
            if ($request->filled('category_id')) {
                $query->where('category_id', $request->category_id);
            }

            // Search functionality
            if ($request->filled('search')) {
                $searchTerm = $request->search;
                $query->where('name', 'like', "{$searchTerm}%");
            }

            // Sorting
            $sortField = $request->get('sort_field', 'name');
            $sortDirection = $request->get('sort_direction', 'asc');

            $allowedSortFields = ['name', 'category_id', 'created_at'];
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
                'error' => 'Failed to retrieve available accessories: ' . $e->getMessage(),
                'data' => [],
                'success' => false
            ], 500);
        }
    }
}