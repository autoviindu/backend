<?php

namespace App\Http\Controllers\API\V1;

use App\Http\Controllers\Controller;
use App\Models\HeroSection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class HeroSectionController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        // Cache key based on active_only parameter
        $activeOnly = $request->boolean('active_only', true);
        $cacheKey = 'hero_sections_' . ($activeOnly ? 'active' : 'all');
        
        return Cache::remember($cacheKey, 3600, function () use ($request, $activeOnly) {
            try {
                // Optimized query with selective fields
                $query = HeroSection::select([
                    'id', 'title', 'subtitle', 'cta_text', 'image_path', 'image_alt',
                    'is_active', 'display_order', 'link_type', 'link_value', 'gradient_overlay',
                    'description', 'created_at', 'updated_at'
                ]);

                if ($activeOnly) {
                    $query->where('is_active', true);
                }

                $heroSections = $query->orderBy('display_order')->get();

                return response()->json([
                    'success' => true,
                    'message' => 'Hero sections retrieved successfully',
                    'data' => $heroSections->map(fn($hero) => [
                        'id' => $hero->id,
                        'title' => $hero->title,
                        'subtitle' => $hero->subtitle,
                        'cta_text' => $hero->cta_text,
                        'image_url' => $hero->image_url, // Uses accessor if available
                        'image_alt' => $hero->image_alt,
                        'is_active' => (bool) $hero->is_active,
                        'display_order' => $hero->display_order,
                        'link_type' => $hero->link_type,
                        'link_url' => $hero->link_value, // Assuming link_value contains the URL
                        'gradient_overlay' => $hero->gradient_overlay,
                        'description' => $hero->description,
                        'created_at' => $hero->created_at,
                        'updated_at' => $hero->updated_at,
                    ]),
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
        });
    }

    public function show(int $id): JsonResponse
    {
        // Cache individual hero section
        return Cache::remember("hero_section_{$id}", 3600, function () use ($id) {
            try {
                $heroSection = HeroSection::select([
                    'id', 'title', 'subtitle', 'cta_text', 'image_path', 'image_alt',
                    'is_active', 'display_order', 'link_type', 'link_value', 'gradient_overlay',
                    'description', 'created_at', 'updated_at'
                ])->find($id);
                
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
                        'is_active' => (bool) $heroSection->is_active,
                        'display_order' => $heroSection->display_order,
                        'link_type' => $heroSection->link_type,
                        'link_url' => $heroSection->link_value,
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
        });
    }
}
