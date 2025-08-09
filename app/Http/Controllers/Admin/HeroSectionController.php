<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\HeroSection;
use App\Models\NewCars;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;

class HeroSectionController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = HeroSection::query();

        if ($request->has('search') && $request->search) {
            $query->where(function ($q) use ($request) {
                $q->where('title', 'like', '%' . $request->search . '%')
                  ->orWhere('subtitle', 'like', '%' . $request->search . '%');
            });
        }

        if ($request->has('status') && $request->status !== 'all') {
            $query->where('is_active', $request->status === 'active');
        }

        $heroSections = $query->ordered()
            ->paginate($request->get('per_page', 15));

        return response()->json([
            'success' => true,
            'data' => $heroSections->items(),
            'meta' => [
                'current_page' => $heroSections->currentPage(),
                'per_page' => $heroSections->perPage(),
                'total' => $heroSections->total(),
                'last_page' => $heroSections->lastPage(),
            ]
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'title' => 'required|string|max:255',
            'subtitle' => 'nullable|string|max:255',
            'cta_text' => 'required|string|max:100',
            'image' => 'required|image|mimes:jpeg,png,jpg,webp|max:5120',
            'image_alt' => 'nullable|string|max:255',
            'is_active' => 'boolean',
            'display_order' => 'integer|min:0',
            'link_type' => 'required|in:none,car,url,page',
            'link_value' => 'nullable|string|max:500',
            'description' => 'nullable|string|max:1000',
            'gradient_overlay' => 'nullable',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        if ($request->link_type === 'car' && $request->link_value) {
            $carExists = NewCars::where('id', $request->link_value)->exists();
            if (!$carExists) {
                return response()->json([
                    'success' => false,
                    'errors' => ['link_value' => ['Selected car does not exist.']]
                ], 422);
            }
        }

        $imagePath = null;
        if ($request->hasFile('image')) {
            $imagePath = $request->file('image')->store('hero-sections', 'public');
        }

        // Process gradient_overlay if it's a JSON string
        $gradientOverlay = $request->gradient_overlay;
        if (is_string($gradientOverlay)) {
            $gradientOverlay = json_decode($gradientOverlay, true);
        }

        $heroSection = HeroSection::create([
            'title' => $request->title,
            'subtitle' => $request->subtitle,
            'cta_text' => $request->cta_text,
            'image_path' => $imagePath,
            'image_alt' => $request->image_alt,
            'is_active' => $request->boolean('is_active', true),
            'display_order' => $request->get('display_order', 0),
            'link_type' => $request->link_type,
            'link_value' => $request->link_value,
            'gradient_overlay' => $gradientOverlay,
            'description' => $request->description,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Hero section created successfully.',
            'data' => $heroSection
        ], 201);
    }

    public function show(HeroSection $heroSection): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => $heroSection
        ]);
    }

    public function update(Request $request, HeroSection $heroSection): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'title' => 'required|string|max:255',
            'subtitle' => 'nullable|string|max:255',
            'cta_text' => 'required|string|max:100',
            'image' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:5120',
            'image_alt' => 'nullable|string|max:255',
            'is_active' => 'boolean',
            'display_order' => 'integer|min:0',
            'link_type' => 'required|in:none,car,url,page',
            'link_value' => 'nullable|string|max:500',
            'description' => 'nullable|string|max:1000',
            'gradient_overlay' => 'nullable',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        if ($request->link_type === 'car' && $request->link_value) {
            $carExists = NewCars::where('id', $request->link_value)->exists();
            if (!$carExists) {
                return response()->json([
                    'success' => false,
                    'errors' => ['link_value' => ['Selected car does not exist.']]
                ], 422);
            }
        }

        // Process gradient_overlay if it's a JSON string
        $gradientOverlay = $request->gradient_overlay;
        if (is_string($gradientOverlay)) {
            $gradientOverlay = json_decode($gradientOverlay, true);
        }

        $updateData = [
            'title' => $request->title,
            'subtitle' => $request->subtitle,
            'cta_text' => $request->cta_text,
            'image_alt' => $request->image_alt,
            'is_active' => $request->boolean('is_active', true),
            'display_order' => $request->get('display_order', 0),
            'link_type' => $request->link_type,
            'link_value' => $request->link_value,
            'gradient_overlay' => $gradientOverlay,
            'description' => $request->description,
        ];

        if ($request->hasFile('image')) {
            if ($heroSection->image_path && Storage::disk('public')->exists($heroSection->image_path)) {
                Storage::disk('public')->delete($heroSection->image_path);
            }
            $updateData['image_path'] = $request->file('image')->store('hero-sections', 'public');
        }

        $heroSection->update($updateData);

        return response()->json([
            'success' => true,
            'message' => 'Hero section updated successfully.',
            'data' => $heroSection->fresh()
        ]);
    }

    public function destroy(HeroSection $heroSection): JsonResponse
    {
        if ($heroSection->image_path && Storage::disk('public')->exists($heroSection->image_path)) {
            Storage::disk('public')->delete($heroSection->image_path);
        }

        $heroSection->delete();

        return response()->json([
            'success' => true,
            'message' => 'Hero section deleted successfully.'
        ]);
    }

    public function bulkAction(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'action' => 'required|in:activate,deactivate,delete',
            'ids' => 'required|array|min:1',
            'ids.*' => 'exists:hero_sections,id'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        $heroSections = HeroSection::whereIn('id', $request->ids)->get();

        switch ($request->action) {
            case 'activate':
                HeroSection::whereIn('id', $request->ids)->update(['is_active' => true]);
                break;
            case 'deactivate':
                HeroSection::whereIn('id', $request->ids)->update(['is_active' => false]);
                break;
            case 'delete':
                foreach ($heroSections as $heroSection) {
                    if ($heroSection->image_path && Storage::disk('public')->exists($heroSection->image_path)) {
                        Storage::disk('public')->delete($heroSection->image_path);
                    }
                }
                HeroSection::whereIn('id', $request->ids)->delete();
                break;
        }

        return response()->json([
            'success' => true,
            'message' => 'Bulk action completed successfully.'
        ]);
    }

    public function reorder(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'items' => 'required|array',
            'items.*.id' => 'required|exists:hero_sections,id',
            'items.*.display_order' => 'required|integer|min:0'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        foreach ($request->items as $item) {
            HeroSection::where('id', $item['id'])->update(['display_order' => $item['display_order']]);
        }

        return response()->json([
            'success' => true,
            'message' => 'Hero sections reordered successfully.'
        ]);
    }
}
