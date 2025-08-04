<?php

namespace App\Http\Controllers\API\V1;

use App\Http\Controllers\Controller;
use App\Models\HeroSection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class HeroSectionController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        try {
            $query = HeroSection::query();

            if ($request->boolean('active_only', true)) {
                $query->active();
            }

            $heroSections = $query->ordered()->get();

            return response()->json([
                'success' => true,
                'message' => 'Hero sections retrieved successfully',
                'data' => $heroSections->map(function ($hero) {
                    return [
                        'id' => $hero->id,
                        'title' => $hero->title,
                        'subtitle' => $hero->subtitle,
                        'cta_text' => $hero->cta_text,
                        'image_url' => $hero->image_url,
                        'image_alt' => $hero->image_alt,
                        'is_active' => $hero->is_active,
                        'display_order' => $hero->display_order,
                        'link_type' => $hero->link_type,
                        'link_url' => $hero->link_url,
                        'gradient_overlay' => $hero->gradient_overlay,
                        'description' => $hero->description,
                        'created_at' => $hero->created_at,
                        'updated_at' => $hero->updated_at,
                    ];
                }),
                'meta' => [
                    'total' => $heroSections->count(),
                ]
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to retrieve hero sections',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function show(int $id): JsonResponse
    {
        try {
            $heroSection = HeroSection::find($id);
            
            if (!$heroSection) {
                return response()->json([
                    'success' => false,
                    'message' => 'Hero section not found'
                ], 404);
            }

            return response()->json([
                'success' => true,
                'message' => 'Hero section retrieved successfully',
                'data' => [
                    'id' => $heroSection->id,
                    'title' => $heroSection->title,
                    'subtitle' => $heroSection->subtitle,
                    'cta_text' => $heroSection->cta_text,
                    'image_url' => $heroSection->image_url,
                    'image_alt' => $heroSection->image_alt,
                    'is_active' => $heroSection->is_active,
                    'display_order' => $heroSection->display_order,
                    'link_type' => $heroSection->link_type,
                    'link_url' => $heroSection->link_url,
                    'gradient_overlay' => $heroSection->gradient_overlay,
                    'description' => $heroSection->description,
                    'created_at' => $heroSection->created_at,
                    'updated_at' => $heroSection->updated_at,
                ]
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to retrieve hero section',
                'error' => $e->getMessage()
            ], 500);
        }
    }
}
