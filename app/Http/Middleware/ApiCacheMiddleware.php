<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use App\Services\CacheConfigService;

class ApiCacheMiddleware
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next, ?string $cacheType = null): Response
    {
        // Early return for non-cacheable requests
        if (!$request->isMethod('GET') || CacheConfigService::shouldBypassCache()) {
            return $next($request);
        }

        // Check for conditional requests before processing
        $ifNoneMatch = $request->headers->get('If-None-Match');
        
        $response = $next($request);

        // Only apply caching to successful JSON responses
        if (!$response->isSuccessful()) {
            return $response;
        }

        $contentType = $response->headers->get('Content-Type', '');
        if (!str_contains($contentType, 'application/json')) {
            return $response;
        }

        // Determine cache type from route or parameter (cached for performance)
        static $cacheTypeCache = [];
        $path = $request->path();
        
        if (!isset($cacheTypeCache[$path])) {
            $cacheTypeCache[$path] = $cacheType ?? $this->determineCacheType($request);
        }
        $resolvedCacheType = $cacheTypeCache[$path];
        
        // Get and apply cache headers (batch operation)
        $headers = CacheConfigService::getResponseHeaders($resolvedCacheType);
        $response->headers->add($headers);

        // Optimized ETag generation - use faster hashing for large responses
        $content = $response->getContent();
        $etag = hash('xxh3', $content); // Faster than MD5 for large content
        $response->headers->set('ETag', '"' . $etag . '"');

        // Add Last-Modified header
        $response->headers->set('Last-Modified', gmdate('D, d M Y H:i:s T'));

        // Handle conditional requests
        if ($ifNoneMatch === '"' . $etag . '"') {
            return response('', 304)->withHeaders($response->headers->all());
        }

        return $response;
    }

    /**
     * Determine cache type based on request path
     */
    private function determineCacheType(Request $request): string
    {
        $path = $request->path();

        // Car-related endpoints
        if (str_contains($path, 'api/v1/cars') && !str_contains($path, 'used-cars')) {
            return str_contains($path, 'featured') ? 'cars_featured' : 'cars_list';
        }

        // Used cars endpoints
        if (str_contains($path, 'api/v1/used-cars')) {
            if (str_contains($path, 'featured')) return 'used_cars_featured';
            if (str_contains($path, 'filters')) return 'filter_options';
            return 'used_cars_list';
        }

        // Brand endpoints
        if (str_contains($path, 'api/v1/brands') || str_contains($path, 'admin/brands')) {
            return 'brands';
        }

        // Body types
        if (str_contains($path, 'body-types')) {
            return 'body_types';
        }

        // Blog endpoints
        if (str_contains($path, 'api/v1/blogs')) {
            return str_contains($path, 'categories') ? 'blog_categories' : 'blogs_list';
        }

        // Hero sections
        if (str_contains($path, 'hero-sections')) {
            return 'hero_sections';
        }

        // User endpoints
        if (str_contains($path, 'user') || str_contains($path, 'profile')) {
            return 'user_profile';
        }

        // Default
        return 'filter_options';
    }
}