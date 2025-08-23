<?php

namespace App\Http\Controllers\API\V1;

use App\Http\Controllers\Controller;
use App\Models\SponsoredAd;
use App\Models\AdZoneConfig;
use App\Models\AdAnalytic;
use App\Models\AdClickEvent;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Carbon\Carbon;

class SponsoredAdController extends Controller
{
    // Get ads for a specific zone (public endpoint for frontend)
    public function getAdsForZone(string $zoneSlug): JsonResponse
    {
        try {
            $zone = AdZoneConfig::getBySlug($zoneSlug);
            
            if (!$zone) {
                return response()->json([
                    'success' => false,
                    'message' => 'Zone not found'
                ], 404);
            }

            $ads = SponsoredAd::getForZone($zoneSlug);
            
            // Limit ads based on zone configuration
            if ($zone->max_ads_per_zone > 0) {
                $ads = $ads->take($zone->max_ads_per_zone);
            }

            $responseData = $ads->map(function ($ad) use ($zone) {
                return [
                    'id' => $ad->id,
                    'title' => $ad->title,
                    'sponsor_name' => $ad->sponsor_name,
                    'ad_image' => $ad->ad_image,
                    'click_url' => $ad->click_url,
                    'alt_text' => $ad->alt_text,
                    'zone_config' => [
                        'desktop_width' => $zone->desktop_width,
                        'desktop_height' => $zone->desktop_height,
                        'mobile_width' => $zone->mobile_width,
                        'mobile_height' => $zone->mobile_height,
                        'tablet_width' => $zone->tablet_width,
                        'tablet_height' => $zone->tablet_height,
                    ]
                ];
            });

            return response()->json([
                'success' => true,
                'data' => $responseData,
                'zone_info' => [
                    'slug' => $zone->zone_slug,
                    'name' => $zone->zone_name,
                    'rotation_enabled' => $zone->rotation_enabled,
                    'rotation_interval' => $zone->rotation_interval,
                ]
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error fetching ads: ' . $e->getMessage()
            ], 500);
        }
    }

    // Record ad impression (public endpoint)
    public function recordImpression(Request $request): JsonResponse
    {
        try {
            $validator = Validator::make($request->all(), [
                'ad_id' => 'required|exists:sponsored_ads,id',
                'zone_name' => 'required|string',
                'device_type' => 'in:mobile,tablet,desktop'
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Invalid data',
                    'errors' => $validator->errors()
                ], 400);
            }

            $deviceType = $request->input('device_type', 'desktop');
            
            AdAnalytic::recordImpression(
                $request->input('ad_id'),
                $request->input('zone_name'),
                $deviceType
            );

            return response()->json([
                'success' => true,
                'message' => 'Impression recorded'
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error recording impression: ' . $e->getMessage()
            ], 500);
        }
    }

    // Record ad click (public endpoint)
    public function recordClick(Request $request): JsonResponse
    {
        try {
            $validator = Validator::make($request->all(), [
                'ad_id' => 'required|exists:sponsored_ads,id',
                'zone_name' => 'required|string',
                'device_type' => 'in:mobile,tablet,desktop',
                'page_url' => 'nullable|url',
                'referer_url' => 'nullable|url',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Invalid data',
                    'errors' => $validator->errors()
                ], 400);
            }

            $deviceType = $request->input('device_type', 'desktop');
            
            // Record click event
            AdClickEvent::recordClick([
                'ad_id' => $request->input('ad_id'),
                'zone_name' => $request->input('zone_name'),
                'user_ip' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'device_type' => $deviceType,
                'page_url' => $request->input('page_url'),
                'referer_url' => $request->input('referer_url'),
                'session_id' => session()->getId(),
                'user_id' => auth()->id(),
            ]);

            // Update analytics
            AdAnalytic::recordClick(
                $request->input('ad_id'),
                $request->input('zone_name'),
                $deviceType
            );

            return response()->json([
                'success' => true,
                'message' => 'Click recorded'
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error recording click: ' . $e->getMessage()
            ], 500);
        }
    }

    // Admin endpoints below (require authentication)

    // Get all sponsored ads (admin)
    public function index(Request $request): JsonResponse
    {
        try {
            $query = SponsoredAd::with('creator');

            // Filter by active status
            if ($request->has('active')) {
                $query->where('is_active', $request->boolean('active'));
            }

            // Filter by zone
            if ($request->has('zone')) {
                $query->inZones([$request->input('zone')]);
            }

            // Search by title or sponsor name
            if ($request->has('search')) {
                $search = $request->input('search');
                $query->where(function ($q) use ($search) {
                    $q->where('title', 'like', "%{$search}%")
                      ->orWhere('sponsor_name', 'like', "%{$search}%");
                });
            }

            $ads = $query->orderBy('display_order')
                         ->orderBy('created_at', 'desc')
                         ->paginate($request->input('per_page', 15));

            // Add analytics data to each ad
            $ads->getCollection()->transform(function ($ad) {
                $ad->total_impressions = $ad->getTotalImpressions();
                $ad->total_clicks = $ad->getTotalClicks();
                $ad->ctr = $ad->getCTR();
                $ad->best_performing_zone = $ad->getBestPerformingZone();
                $ad->is_currently_running = $ad->isCurrentlyRunning();
                return $ad;
            });

            return response()->json([
                'success' => true,
                'data' => $ads
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error fetching ads: ' . $e->getMessage()
            ], 500);
        }
    }

    // Create new sponsored ad (admin)
    public function store(Request $request): JsonResponse
    {
        try {
            // Handle placement_zones if sent as JSON string (from FormData)
            $requestData = $request->all();
            if (isset($requestData['placement_zones']) && is_string($requestData['placement_zones'])) {
                $requestData['placement_zones'] = json_decode($requestData['placement_zones'], true);
            }
            
            // Convert string booleans to actual booleans
            if (isset($requestData['is_active'])) {
                $requestData['is_active'] = filter_var($requestData['is_active'], FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
                if ($requestData['is_active'] === null) {
                    $requestData['is_active'] = false;
                }
            }
            
            // Convert display_order to integer if it's a string
            if (isset($requestData['display_order'])) {
                $requestData['display_order'] = (int) $requestData['display_order'];
            }

            $validator = Validator::make($requestData, [
                'title' => 'required|string|max:255',
                'sponsor_name' => 'required|string|max:255',
                'sponsor_website' => 'nullable|url|max:255',
                'ad_image' => 'required|image|mimes:jpeg,png,jpg,gif,webp|max:2048',
                'click_url' => 'required|url|max:500',
                'alt_text' => 'nullable|string|max:255',
                'placement_zones' => 'required|array',
                'placement_zones.*' => 'string',
                'start_date' => 'nullable|date',
                'end_date' => 'nullable|date|after:start_date',
                'is_active' => 'boolean',
                'display_order' => 'integer|min:0',
                'notes' => 'nullable|string',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Validation failed',
                    'errors' => $validator->errors()
                ], 400);
            }

            // Handle file upload
            $imagePath = null;
            if ($request->hasFile('ad_image')) {
                $imagePath = $request->file('ad_image')->store('sponsored-ads', 'public');
            }

            $adData = collect($requestData)->except(['ad_image'])->toArray();
            $adData['ad_image'] = $imagePath;
            $adData['created_by'] = auth()->id();

            $ad = SponsoredAd::create($adData);

            return response()->json([
                'success' => true,
                'message' => 'Sponsored ad created successfully',
                'data' => $ad->load('creator')
            ], 201);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error creating ad: ' . $e->getMessage()
            ], 500);
        }
    }

    // Get single sponsored ad (admin)
    public function show(int $id): JsonResponse
    {
        try {
            $ad = SponsoredAd::with('creator')->findOrFail($id);
            
            // Add analytics data
            $ad->total_impressions = $ad->getTotalImpressions();
            $ad->total_clicks = $ad->getTotalClicks();
            $ad->ctr = $ad->getCTR();
            $ad->best_performing_zone = $ad->getBestPerformingZone();
            $ad->is_currently_running = $ad->isCurrentlyRunning();

            return response()->json([
                'success' => true,
                'data' => $ad
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Ad not found'
            ], 404);
        }
    }

    // Update sponsored ad (admin)
    public function update(Request $request, int $id): JsonResponse
    {
        try {
            $ad = SponsoredAd::findOrFail($id);

            // Handle placement_zones if sent as JSON string (from FormData)
            $requestData = $request->all();
            if (isset($requestData['placement_zones']) && is_string($requestData['placement_zones'])) {
                $requestData['placement_zones'] = json_decode($requestData['placement_zones'], true);
            }
            
            // Convert string booleans to actual booleans
            if (isset($requestData['is_active'])) {
                $requestData['is_active'] = filter_var($requestData['is_active'], FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
                if ($requestData['is_active'] === null) {
                    $requestData['is_active'] = false;
                }
            }
            
            // Convert display_order to integer if it's a string
            if (isset($requestData['display_order'])) {
                $requestData['display_order'] = (int) $requestData['display_order'];
            }

            $validator = Validator::make($requestData, [
                'title' => 'string|max:255',
                'sponsor_name' => 'string|max:255',
                'sponsor_website' => 'nullable|url|max:255',
                'ad_image' => 'nullable|image|mimes:jpeg,png,jpg,gif,webp|max:2048',
                'click_url' => 'url|max:500',
                'alt_text' => 'nullable|string|max:255',
                'placement_zones' => 'array',
                'placement_zones.*' => 'string',
                'start_date' => 'nullable|date',
                'end_date' => 'nullable|date|after:start_date',
                'is_active' => 'boolean',
                'display_order' => 'integer|min:0',
                'notes' => 'nullable|string',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Validation failed',
                    'errors' => $validator->errors()
                ], 400);
            }

            $updateData = collect($requestData)->except(['ad_image'])->toArray();

            // Handle file upload
            if ($request->hasFile('ad_image')) {
                // Delete old image
                if ($ad->ad_image) {
                    Storage::disk('public')->delete($ad->ad_image);
                }
                
                $updateData['ad_image'] = $request->file('ad_image')->store('sponsored-ads', 'public');
            }

            $ad->update($updateData);

            return response()->json([
                'success' => true,
                'message' => 'Sponsored ad updated successfully',
                'data' => $ad->load('creator')
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error updating ad: ' . $e->getMessage()
            ], 500);
        }
    }

    // Delete sponsored ad (admin)
    public function destroy(int $id): JsonResponse
    {
        try {
            $ad = SponsoredAd::findOrFail($id);
            
            // Delete associated image
            if ($ad->ad_image) {
                Storage::disk('public')->delete($ad->ad_image);
            }
            
            $ad->delete();

            return response()->json([
                'success' => true,
                'message' => 'Sponsored ad deleted successfully'
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error deleting ad: ' . $e->getMessage()
            ], 500);
        }
    }

    // Get available ad zones (admin)
    public function getAdZones(): JsonResponse
    {
        try {
            $zones = AdZoneConfig::active()
                ->orderBy('page_type')
                ->orderBy('position')
                ->orderBy('zone_name')
                ->get();

            $groupedZones = $zones->groupBy('page_type');

            return response()->json([
                'success' => true,
                'data' => $groupedZones
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error fetching zones: ' . $e->getMessage()
            ], 500);
        }
    }

    // Get analytics dashboard data (admin)
    public function getAnalyticsDashboard(Request $request): JsonResponse
    {
        try {
            $startDate = $request->input('start_date') 
                ? Carbon::parse($request->input('start_date'))
                : Carbon::today()->subDays(7);
                
            $endDate = $request->input('end_date')
                ? Carbon::parse($request->input('end_date'))
                : Carbon::today();

            $summary = AdAnalytic::getSummaryForDateRange($startDate, $endDate);
            $topZones = AdAnalytic::getTopPerformingZones(5);
            $clickStats = AdClickEvent::getClickStatsForDateRange($startDate, $endDate);

            return response()->json([
                'success' => true,
                'data' => [
                    'summary' => $summary,
                    'top_performing_zones' => $topZones,
                    'click_statistics' => $clickStats,
                    'date_range' => [
                        'start_date' => $startDate->format('Y-m-d'),
                        'end_date' => $endDate->format('Y-m-d'),
                    ]
                ]
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error fetching analytics: ' . $e->getMessage()
            ], 500);
        }
    }
}