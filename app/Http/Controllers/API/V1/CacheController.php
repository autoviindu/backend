<?php

namespace App\Http\Controllers\API\V1;

use App\Http\Controllers\Controller;
use App\Services\CacheService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Facades\Artisan;

class CacheController extends Controller
{
    protected $cacheService;

    public function __construct(CacheService $cacheService)
    {
        $this->cacheService = $cacheService;
    }

    /**
     * Clear all cache
     */
    public function clearAll()
    {
        $user = auth('api')->user();
        if (!$user || !in_array($user->primaryRole(), ['superadmin', 'admin'])) {
            return response()->json(['error' => 'Admin access required'], 403);
        }
        
        try {
            $this->cacheService->clearAllCache();
            \Log::info('Cache cleared by admin', ['user_id' => $user->id, 'role' => $user->primaryRole()]);
            return response()->json([
                'message' => 'All cache cleared successfully',
                'cleared_by' => $user->name,
                'timestamp' => now()
            ]);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Failed to clear cache'], 500);
        }
    }

    /**
     * Clear specific cache by type
     */
    public function clearByType(Request $request)
    {
        $type = $request->route('type');
        
        try {
            switch ($type) {
                case 'brands':
                    $this->cacheService->clearBrandsCache();
                    break;
                case 'cars':
                    $this->cacheService->clearCarsCache();
                    break;
                case 'blogs':
                    $this->cacheService->clearBlogsCache();
                    break;
                case 'used-cars':
                    $this->cacheService->clearUsedCarsCache();
                    break;
                default:
                    return response()->json(['error' => 'Invalid cache type'], 400);
            }

            return response()->json([
                'message' => ucfirst($type) . ' cache cleared successfully',
                'type' => $type,
                'timestamp' => now()
            ]);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Failed to clear cache'], 500);
        }
    }

    /**
     * Optimize cache - clear and rebuild
     */
    public function optimize()
    {
        $user = auth('api')->user();
        if (!$user || !in_array($user->primaryRole(), ['superadmin', 'admin'])) {
            return response()->json(['error' => 'Admin access required'], 403);
        }
        
        try {
            $this->cacheService->clearAllCache();
            $this->cacheService->getBrands();
            $this->cacheService->getBrandsWithCarCounts();
            $this->cacheService->getHomePageData();
            $this->cacheService->getFilterOptions();
            
            \Log::info('Cache optimized by admin', ['user_id' => $user->id, 'role' => $user->primaryRole()]);
            return response()->json([
                'message' => 'Cache optimized successfully - cleared and rebuilt',
                'optimized_by' => $user->name,
                'timestamp' => now()
            ]);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Failed to optimize cache'], 500);
        }
    }

    /**
     * Clear cache for specific pages
     */
    public function clearPage(Request $request)
    {
        $page = $request->route('page');
        
        try {
            switch ($page) {
                case 'home':
                    Cache::forget('home:page_data');
                    Cache::forget('brands:all');
                    break;
                case 'cars':
                case 'new-cars':
                    $this->cacheService->clearCarsCache();
                    Cache::forget('filters:options');
                    break;
                case 'used-cars':
                    $this->cacheService->clearUsedCarsCache();
                    Cache::forget('used_cars:filters');
                    break;
                case 'blogs':
                    $this->cacheService->clearBlogsCache();
                    break;
                default:
                    return response()->json(['error' => 'Invalid page type'], 400);
            }

            return response()->json([
                'message' => ucfirst($page) . ' page cache cleared successfully',
                'page' => $page,
                'timestamp' => now()
            ]);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Failed to clear page cache'], 500);
        }
    }

    /**
     * Get cache statistics
     */
    public function stats()
    {
        try {
            $cacheDriver = config('cache.default');
            $stats = ['cache_driver' => $cacheDriver, 'timestamp' => now()];
            
            if ($cacheDriver === 'redis' && class_exists('Redis')) {
                $redis = Redis::connection();
                $info = $redis->info();
                $keys = Redis::keys('*');
                $stats = array_merge($stats, [
                    'total_keys' => count($keys),
                    'memory_used' => $info['used_memory_human'] ?? 'N/A',
                    'connected_clients' => $info['connected_clients'] ?? 'N/A',
                    'cache_keys' => array_slice($keys, 0, 20)
                ]);
            } else {
                $stats = array_merge($stats, [
                    'total_keys' => 'N/A (Database cache)',
                    'memory_used' => 'N/A',
                    'connected_clients' => 'N/A',
                    'cache_keys' => ['Using database cache - keys not listable']
                ]);
            }
            
            return response()->json($stats);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Failed to get cache stats'], 500);
        }
    }

    /**
     * Emergency cache flush
     */
    public function flush()
    {
        $user = auth('api')->user();
        if (!$user || $user->primaryRole() !== 'superadmin') {
            return response()->json(['error' => 'Superadmin access required'], 403);
        }
        
        try {
            Cache::flush();
            
            // Only flush Redis if extension is available
            if (config('cache.default') === 'redis' && class_exists('Redis')) {
                Redis::flushdb();
            }
            
            \Log::warning('Emergency cache flush performed', ['user_id' => $user->id, 'role' => $user->primaryRole()]);
            return response()->json([
                'message' => 'Emergency cache flush completed',
                'warning' => 'All cache cleared including sessions',
                'flushed_by' => $user->name,
                'timestamp' => now()
            ]);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Failed to flush cache'], 500);
        }
    }
    

}
