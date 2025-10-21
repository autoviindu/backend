<?php

namespace App\Http\Controllers\API\V1;

use App\Http\Controllers\Controller;
use App\Models\NewCars;
use App\Models\OwnershipBenefit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\DB;

class CarOwnershipBenefitController extends Controller
{
    public function index($carId)
    {
        $car = NewCars::findOrFail($carId);
        
        $benefits = $car->ownershipBenefits()->get()->map(function ($benefit) {
            return [
                'id' => $benefit->id,
                'name' => $benefit->name,
                'description' => $benefit->description,
                'default_duration' => $benefit->default_duration,
                'custom_duration' => $benefit->pivot->custom_duration,
                'notes' => $benefit->pivot->notes
            ];
        });

        return response()->json([
            'success' => true,
            'data' => $benefits
        ]);
    }

    public function store(Request $request, $carId)
    {
        $car = NewCars::findOrFail($carId);

        $validator = Validator::make($request->all(), [
            'benefits' => 'required|array',
            'benefits.*.ownership_benefit_id' => 'required|exists:ownership_benefits,id',
            'benefits.*.custom_duration' => 'nullable|string|max:100',
            'benefits.*.notes' => 'nullable|string'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        foreach ($request->benefits as $benefit) {
            $car->ownershipBenefits()->syncWithoutDetaching([
                $benefit['ownership_benefit_id'] => [
                    'custom_duration' => $benefit['custom_duration'] ?? null,
                    'notes' => $benefit['notes'] ?? null
                ]
            ]);
        }

        return response()->json([
            'success' => true,
            'message' => 'Benefits attached to car successfully'
        ]);
    }

    public function update(Request $request, $carId, $benefitId)
    {
        $car = NewCars::findOrFail($carId);

        $validator = Validator::make($request->all(), [
            'custom_duration' => 'nullable|string|max:100',
            'notes' => 'nullable|string'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        $car->ownershipBenefits()->updateExistingPivot($benefitId, [
            'custom_duration' => $request->custom_duration,
            'notes' => $request->notes
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Car benefit updated successfully'
        ]);
    }

    public function destroy($carId, $benefitId)
    {
        $car = NewCars::findOrFail($carId);
        $car->ownershipBenefits()->detach($benefitId);

        return response()->json([
            'success' => true,
            'message' => 'Benefit detached from car successfully'
        ]);
    }
}
