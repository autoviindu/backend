<?php

namespace App\Http\Controllers\API\V1;

use App\Http\Controllers\Controller;
use App\Services\CarService;
use App\Traits\ApiResponse;
use App\Http\Resources\CarListingResource;
use App\Models\BodyType;
use App\Models\NewCars;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;
use App\Services\CacheConfigService;

class HomeCarController extends Controller
{
    public function homePageData()
    {
        // Cache the entire home page data for better performance
        $cacheKey = CacheConfigService::getVersionedKey('home_page_data_complete', 4);
        $cacheDuration = CacheConfigService::getDuration('home_page');
        
        $homeData = Cache::remember($cacheKey, $cacheDuration, function () {
            // Helper for price logic with better performance
            $getVariantPrices = function ($car) {
                if (!$car->carVarients || $car->carVarients->isEmpty()) {
                    return [null, null];
                }
                $variantPrices = $car->carVarients->pluck('price')->filter()->values();
                if ($variantPrices->isEmpty()) return [null, null];
                
                $highest = $variantPrices->max();
                $lowest = $variantPrices->count() > 1 ? $variantPrices->min() : null;
                return [$highest, $lowest];
            };

            // 1. Get body types with optimized queries
            $bodyTypes = NewCars::select('body_type_id')
                ->whereNotNull('body_type_id')
                ->distinct()
                ->pluck('body_type_id');

            $allBodyTypes = BodyType::select('id', 'type')
                ->whereIn('id', $bodyTypes)
                ->orderBy('type')
                ->get()
                ->toArray();

            // 2. Cars grouped by body type with optimized loading
            $carsByBodyType = NewCars::with([
                    'bodyType:id,type', 
                    'primaryImages:id,car_id,url,is_primary',
                    'carVarients:id,car_id,price',
                    'brandRelation:id,name'
                ])
                ->whereIn('body_type_id', $bodyTypes)
                ->where('status', 'published')
                ->orderBy('created_at', 'desc')
                ->get()
                ->groupBy('body_type_id')
                ->map(function ($cars) use ($getVariantPrices) {
                    return $cars->take(10)->map(function ($car) use ($getVariantPrices) {
                        [$highestPrice, $lowestPrice] = $getVariantPrices($car);
                        $primaryImage = $car->primaryImages->first();
                        
                        return [
                            'id' => $car->id,
                            'body_type' => $car->bodyType?->type ?? '',
                            'brand' => $car->brandRelation?->name ?? $car->brand,
                            'model' => $car->model,
                            'car_type' => $car->car_type,
                            'highestPrice' => $highestPrice,
                            'lowestPrice' => $lowestPrice,
                            'image_path' => $primaryImage ? asset('storage/' . $primaryImage->url) : null,
                            'slug' => $car->slug,
                        ];
                    })->values();
                })->toArray();

            // 3. Cars by popularity with optimized query
            $carsByPopularity = $this->getOptimizedCarData(
                NewCars::with([
                    'bodyType:id,type', 
                    'primaryImages:id,car_id,url,is_primary',
                    'carVarients:id,car_id,price', 
                    'brandRelation:id,name'
                ])
                ->where('status', 'published')
                ->orderByDesc('popularity_score')
                ->limit(10),
                $getVariantPrices
            );

            // 4. Latest cars with optimized query
            $latestCars = $this->getOptimizedCarData(
                NewCars::with([
                    'bodyType:id,type', 
                    'primaryImages:id,car_id,url,is_primary',
                    'carVarients:id,car_id,price', 
                    'brandRelation:id,name'
                ])
                ->where('status', 'published')
                ->orderBy('created_at', 'desc')
                ->limit(10),
                $getVariantPrices
            );

            // 5. Electric cars with optimized query
            $electricCars = $this->getOptimizedCarData(
                NewCars::with([
                    'bodyType:id,type', 
                    'primaryImages:id,car_id,url,is_primary',
                    'carVarients:id,car_id,price', 
                    'brandRelation:id,name'
                ])
                ->where('status', 'published')
                ->where('car_type', 'Electric')
                ->limit(10),
                $getVariantPrices
            );

            // 6. Upcoming cars with optimized query
            $upcomingCars = $this->getOptimizedCarData(
                NewCars::with([
                    'bodyType:id,type', 
                    'primaryImages:id,car_id,url,is_primary',
                    'carVarients:id,car_id,price', 
                    'brandRelation:id,name'
                ])
                ->where('status', 'published')
                ->whereNotNull('launch_date')
                ->where('launch_date', '>', now())
                ->orderBy('launch_date', 'asc')
                ->limit(10),
                $getVariantPrices
            );

            // 7. Latest Expo Events (blogs with expo category)
            $expoEvents = \App\Models\Blog::select('id', 'title', 'slug', 'cover_image', 'excerpt', 'published_at', 'view_count')
                ->with(['categories:id,name,slug'])
                ->whereHas('categories', function ($query) {
                    $query->where('slug', 'expo')
                          ->orWhere('name', 'like', '%expo%');
                })
                ->published()
                ->orderBy('published_at', 'desc')
                ->limit(6)
                ->get()
                ->map(function ($blog) {
                    return [
                        'id' => $blog->id,
                        'title' => $blog->title,
                        'slug' => $blog->slug,
                        'excerpt' => $blog->excerpt ?: $blog->getExcerptOrContentAttribute(),
                        'cover_image' => $blog->cover_image ? asset('storage/' . $blog->cover_image) : null,
                        'image_url' => $blog->cover_image ? asset('storage/' . $blog->cover_image) : null,
                        'published_at' => $blog->published_at?->format('M d, Y'),
                        'view_count' => $blog->view_count ?? 0,
                        'categories' => $blog->categories->map(fn($cat) => [
                            'id' => $cat->id,
                            'name' => $cat->name,
                            'slug' => $cat->slug
                        ])->toArray()
                    ];
                })
                ->toArray();

            // 8. Latest Blogs (excluding expo category)
            $latestBlogs = \App\Models\Blog::select('id', 'title', 'slug', 'excerpt', 'cover_image', 'published_at')
                ->with(['categories:id,name,slug'])
                ->whereDoesntHave('categories', function ($query) {
                    $query->where('slug', 'expo')
                          ->orWhere('name', 'like', '%expo%');
                })
                ->published()
                ->orderBy('published_at', 'desc')
                ->limit(6)
                ->get()
                ->map(function ($blog) {
                    return [
                        'slug' => $blog->slug,
                        'title' => $blog->title,
                        'description' => $blog->excerpt ?: $blog->getExcerptOrContentAttribute(),
                        'category' => $blog->categories->first()?->name ?? null,
                        'cover_image' => $blog->cover_image ? asset('storage/' . $blog->cover_image) : null,
                    ];
                })
                ->toArray();

            // 9. Hero sections with optimized query
            $heroSections = \App\Models\HeroSection::select(
                    'id', 'title', 'subtitle', 'cta_text', 'image_path', 
                    'link_type', 'link_value', 'gradient_overlay'
                )
                ->where('is_active', true)
                ->orderBy('display_order', 'asc')
                ->get()
                ->map(fn($section) => [
                    'id' => $section->id,
                    'title' => $section->title,
                    'subtitle' => $section->subtitle,
                    'cta_text' => $section->cta_text,
                    'image_url' => $section->image_url, // Uses the accessor
                    'link_type' => $section->link_type,
                    'link_value' => $section->link_value,
                    'gradient_overlay' => $section->gradient_overlay,
                ])
                ->toArray();
                
            return [
                'body_types' => $allBodyTypes,
                'cars_by_body_type' => $carsByBodyType,
                'cars_by_popularity' => $carsByPopularity,
                'latest_cars' => $latestCars,
                'electric_cars' => $electricCars,
                'upcoming_cars' => $upcomingCars,
                'expo_events' => $expoEvents,
                'latest_blogs' => $latestBlogs,
                'hero_sections' => $heroSections,
            ];
        });

        return response()->json($homeData);
    }
    
    /**
     * Helper method to optimize car data transformation
     */
    private function getOptimizedCarData($query, $getVariantPrices)
    {
        return $query->get()->map(function ($car) use ($getVariantPrices) {
            [$highestPrice, $lowestPrice] = $getVariantPrices($car);
            $primaryImage = $car->primaryImages->first();
            
            return [
                'id' => $car->id,
                'body_type' => $car->bodyType?->type ?? '',
                'brand' => $car->brandRelation?->name ?? $car->brand,
                'model' => $car->model,
                'car_type' => $car->car_type,
                'highestPrice' => $highestPrice,
                'lowestPrice' => $lowestPrice,
                'image_path' => $primaryImage ? asset('storage/' . $primaryImage->url) : null,
                'slug' => $car->slug,
            ];
        })->values()->toArray();

    }
}