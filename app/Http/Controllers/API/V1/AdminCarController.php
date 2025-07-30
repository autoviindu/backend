<?php

namespace App\Http\Controllers\API\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\NewCars as Car;

class AdminCarController extends Controller
{
    /**
     * GET /admin/cars
     * Return cars with optional filtering and pagination
     */
    public function index(Request $request)
    {
        $query = Car::query();

        // Filter by status
        if ($request->has('filter')) {
            if ($request->filter === 'published') {
                $query->where('status', 'published');
            } elseif ($request->filter === 'editing' || $request->filter === 'draft') {
                $query->where('status', 'draft');
            }
        }

        // Search by brand or model
        if ($request->has('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('model', 'like', "%{$search}%")
                    ->orWhere('brand', 'like', "%{$search}%");
            });
        }

        // Pagination
        $perPage = $request->input('per_page', 30);
        $cars = $query->orderBy('created_at', 'desc')->paginate($perPage);

        // Return paginator directly (NO get() or toArray())
        return response()->json($cars);
    }

    /**
     * POST /admin/cars
     * Create a new car
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:191',
            'brand' => 'required|string|max:100',
            'status' => 'required|in:published,draft',
            // Add other fields like price, images, body_type, etc.
        ]);

        $car = Car::create($validated);

        return response()->json([
            'message' => 'Car created successfully.',
            'data' => $car
        ], 201);
    }

    /**
     * PUT /admin/cars/{id}
     * Update an existing car
     */
    public function update(Request $request, $id)
    {
        $car = Car::findOrFail($id);

        $validated = $request->validate([
            'name' => 'sometimes|required|string|max:191',
            'brand' => 'sometimes|required|string|max:100',
            'status' => 'sometimes|required|in:published,draft',
            // Add other fields you allow editing
        ]);

        $car->update($validated);

        return response()->json([
            'message' => 'Car updated successfully.',
            'data' => $car
        ]);
    }

    /**
     * DELETE /admin/cars/{id}
     * Delete a car
     */
    public function destroy($id)
    {
        $car = Car::findOrFail($id);
        $car->delete();

        return response()->json([
            'message' => 'Car deleted successfully.'
        ]);
    }

    /**
     * GET /admin/cars/{id}
     * Get single car data (for editing form)
     */
    public function show($id)
    {
        $car = Car::findOrFail($id);

        return response()->json([
            'data' => $car
        ]);
    }
}
