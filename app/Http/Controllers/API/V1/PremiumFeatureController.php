<?php

namespace App\Http\Controllers\API\V1;

use App\Http\Controllers\Controller;
use App\Models\PremiumFeature;
use App\Models\CarPremiumFeatureValue;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Validator;

class PremiumFeatureController extends Controller
{
    public function index(): JsonResponse
    {
        $user = Auth::user();
        
        if (!$user || (!in_array('view_premium_features', $user->allRoleAbilities()) && !in_array('*', $user->allRoleAbilities()) && !in_array($user->primaryRole(), ['admin', 'superadmin']))) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized access to premium features'
            ], 403);
        }

        // Cache premium features for better performance
        return Cache::remember('premium_features_all', 1800, function () {
            $premiumFeatures = PremiumFeature::select([
                'id', 'category', 'feature_name', 'data_type', 'svg_image_location'
            ])->orderBy('category')->orderBy('feature_name')->get();

            return response()->json([
                'data' => $premiumFeatures->map(fn($feature) => [
                    'id' => $feature->id,
                    'category' => $feature->category,
                    'feature_name' => $feature->feature_name,
                    'data_type' => $feature->data_type,
                    'svg_image_location' => $feature->svg_image_location
                ])
            ]);
        });
    }

    public function store(Request $request): JsonResponse
    {
        $user = Auth::user();
        
        if (!$user || (!in_array('create_premium_features', $user->allRoleAbilities()) && !in_array('*', $user->allRoleAbilities()) && !in_array($user->primaryRole(), ['admin', 'superadmin']))) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized to create premium features'
            ], 403);
        }

        $validator = Validator::make($request->all(), [
            'category' => 'required|string|max:255',
            'feature_name' => 'required|string|max:255',
            'data_type' => 'required|string|max:255',
            'svg_image_location' => 'nullable|string|max:255'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        $premiumFeature = PremiumFeature::create($request->all());

        return response()->json([
            'success' => true,
            'message' => 'Premium feature created successfully',
            'data' => [
                'id' => $premiumFeature->id,
                'category' => $premiumFeature->category,
                'feature_name' => $premiumFeature->feature_name,
                'data_type' => $premiumFeature->data_type,
                'svg_image_location' => $premiumFeature->svg_image_location
            ]
        ], 201);
    }

    public function show($id): JsonResponse
    {
        $user = Auth::user();
        
        if (!$user || (!in_array('view_premium_features', $user->allRoleAbilities()) && !in_array('*', $user->allRoleAbilities()) && !in_array($user->primaryRole(), ['admin', 'superadmin']))) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized access to premium features'
            ], 403);
        }

        // Cache individual premium features
        return Cache::remember("premium_feature_{$id}", 1800, function () use ($id) {
            $premiumFeature = PremiumFeature::select([
                'id', 'category', 'feature_name', 'data_type', 'svg_image_location'
            ])->find($id);

            if (!$premiumFeature) {
                return response()->json([
                    'success' => false,
                    'message' => 'Premium feature not found'
                ], 404);
            }

            return response()->json([
                'data' => [
                    'id' => $premiumFeature->id,
                    'category' => $premiumFeature->category,
                    'feature_name' => $premiumFeature->feature_name,
                    'data_type' => $premiumFeature->data_type,
                    'svg_image_location' => $premiumFeature->svg_image_location
                ]
            ]);
        });
    }

    public function update(Request $request, $id): JsonResponse
    {
        $user = Auth::user();
        
        if (!$user || (!in_array('update_premium_features', $user->allRoleAbilities()) && !in_array('*', $user->allRoleAbilities()) && !in_array($user->primaryRole(), ['admin', 'superadmin']))) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized to update premium features'
            ], 403);
        }

        $premiumFeature = PremiumFeature::find($id);

        if (!$premiumFeature) {
            return response()->json([
                'success' => false,
                'message' => 'Premium feature not found'
            ], 404);
        }

        $validator = Validator::make($request->all(), [
            'category' => 'sometimes|required|string|max:255',
            'feature_name' => 'sometimes|required|string|max:255',
            'data_type' => 'sometimes|required|string|max:255',
            'svg_image_location' => 'sometimes|nullable|string|max:255'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        $premiumFeature->update($request->all());

        return response()->json([
            'success' => true,
            'message' => 'Premium feature updated successfully',
            'data' => [
                'id' => $premiumFeature->id,
                'category' => $premiumFeature->category,
                'feature_name' => $premiumFeature->feature_name,
                'data_type' => $premiumFeature->data_type,
                'svg_image_location' => $premiumFeature->svg_image_location
            ]
        ]);
    }

    public function destroy($id): JsonResponse
    {
        $user = Auth::user();
        
        if (!$user || (!in_array('delete_premium_features', $user->allRoleAbilities()) && !in_array('*', $user->allRoleAbilities()) && !in_array($user->primaryRole(), ['admin', 'superadmin']))) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized to delete premium features'
            ], 403);
        }

        $premiumFeature = PremiumFeature::find($id);

        if (!$premiumFeature) {
            return response()->json([
                'success' => false,
                'message' => 'Premium feature not found'
            ], 404);
        }

        $premiumFeature->delete();

        return response()->json([
            'success' => true,
            'message' => 'Premium feature deleted successfully'
        ]);
    }
}