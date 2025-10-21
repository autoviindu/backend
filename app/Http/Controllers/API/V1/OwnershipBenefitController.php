<?php

namespace App\Http\Controllers\API\V1;

use App\Http\Controllers\Controller;
use App\Models\OwnershipBenefit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class OwnershipBenefitController extends Controller
{
    public function index()
    {
        $benefits = OwnershipBenefit::orderBy('sort_order')->orderBy('name')->get();

        return response()->json([
            'success' => true,
            'data' => $benefits->map(fn($benefit) => [
                'id' => $benefit->id,
                'name' => $benefit->name,
                'description' => $benefit->description,
                'default_duration' => $benefit->default_duration,
                'sort_order' => $benefit->sort_order,
                'is_active' => $benefit->is_active
            ])
        ]);
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255|unique:ownership_benefits,name',
            'description' => 'nullable|string',
            'default_duration' => 'nullable|string|max:100',
            'sort_order' => 'nullable|integer',
            'is_active' => 'boolean'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        $benefit = OwnershipBenefit::create($request->all());

        return response()->json([
            'success' => true,
            'message' => 'Ownership benefit created successfully',
            'data' => [
                'id' => $benefit->id,
                'name' => $benefit->name,
                'description' => $benefit->description,
                'default_duration' => $benefit->default_duration,
                'sort_order' => $benefit->sort_order,
                'is_active' => $benefit->is_active
            ]
        ], 201);
    }

    public function show($id)
    {
        $benefit = OwnershipBenefit::find($id);

        if (!$benefit) {
            return response()->json([
                'success' => false,
                'message' => 'Ownership benefit not found'
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => [
                'id' => $benefit->id,
                'name' => $benefit->name,
                'description' => $benefit->description,
                'default_duration' => $benefit->default_duration,
                'sort_order' => $benefit->sort_order,
                'is_active' => $benefit->is_active
            ]
        ]);
    }

    public function update(Request $request, $id)
    {
        $benefit = OwnershipBenefit::find($id);

        if (!$benefit) {
            return response()->json([
                'success' => false,
                'message' => 'Ownership benefit not found'
            ], 404);
        }

        $validator = Validator::make($request->all(), [
            'name' => 'sometimes|required|string|max:255|unique:ownership_benefits,name,' . $id,
            'description' => 'nullable|string',
            'default_duration' => 'nullable|string|max:100',
            'sort_order' => 'nullable|integer',
            'is_active' => 'boolean'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        $benefit->update($request->all());

        return response()->json([
            'success' => true,
            'message' => 'Ownership benefit updated successfully',
            'data' => [
                'id' => $benefit->id,
                'name' => $benefit->name,
                'description' => $benefit->description,
                'default_duration' => $benefit->default_duration,
                'sort_order' => $benefit->sort_order,
                'is_active' => $benefit->is_active
            ]
        ]);
    }

    public function destroy($id)
    {
        $benefit = OwnershipBenefit::find($id);

        if (!$benefit) {
            return response()->json([
                'success' => false,
                'message' => 'Ownership benefit not found'
            ], 404);
        }

        $benefit->delete();

        return response()->json([
            'success' => true,
            'message' => 'Ownership benefit deleted successfully'
        ]);
    }
}
