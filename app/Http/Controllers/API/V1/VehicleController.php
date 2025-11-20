<?php

namespace App\Http\Controllers\API\V1;

use App\Http\Controllers\Controller;
use App\Models\Vehicle;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class VehicleController extends Controller
{
    public function index(): JsonResponse
    {
        $vehicles = Vehicle::where('user_id', auth('api')->id())->get();
        return response()->json(['data' => $vehicles]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'brand' => 'required|string|max:255',
            'model' => 'required|string|max:255',
            'variant' => 'nullable|string|max:255',
            'year' => 'required|integer|min:1900|max:' . (date('Y') + 1),
            'fuel_type' => 'required|in:petrol,diesel,ev,hybrid',
            'plate_number' => 'nullable|string|max:50',
            'is_major_accident' => 'boolean',
            'accident_doc' => 'nullable|file|max:5120'
        ]);

        $validated['user_id'] = auth('api')->id();

        if ($request->hasFile('accident_doc')) {
            $validated['accident_doc'] = $request->file('accident_doc')->store('accident_docs', 'public');
        }

        $vehicle = Vehicle::create($validated);

        return response()->json(['message' => 'Vehicle added successfully', 'data' => $vehicle], 201);
    }

    public function show($id): JsonResponse
    {
        $vehicle = Vehicle::where('user_id', auth('api')->id())->findOrFail($id);
        return response()->json(['data' => $vehicle]);
    }
}
