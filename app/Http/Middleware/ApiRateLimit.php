<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Cache\RateLimiter;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

class ApiRateLimit
{
    protected RateLimiter $limiter;

    public function __construct(RateLimiter $limiter)
    {
        $this->limiter = $limiter;
    }

    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next, string $maxAttempts = '60', string $decayMinutes = '1'): Response
    {
        $key = $this->resolveRequestSignature($request);
        $maxAttemptsInt = (int) $maxAttempts;
        $decaySeconds = (int) $decayMinutes * 60;

        // Check rate limit before processing request
        if ($this->limiter->tooManyAttempts($key, $maxAttemptsInt)) {
            return $this->buildRateLimitResponse($key, $maxAttemptsInt);
        }

        // Calculate remaining attempts before hitting the limiter
        $remainingAttempts = $this->calculateRemainingAttempts($key, $maxAttemptsInt);
        
        // Hit the rate limiter
        $this->limiter->hit($key, $decaySeconds);

        // Process the request
        $response = $next($request);

        // Add headers efficiently in one call
        return $this->addHeaders($response, $maxAttemptsInt, max(0, $remainingAttempts - 1));
    }

    /**
     * Resolve request signature.
     */
    protected function resolveRequestSignature(Request $request): string
    {
        $userId = $request->user()?->id;
        
        if ($userId) {
            return 'api_rate_limit:user:' . $userId;
        }

        return 'api_rate_limit:ip:' . $request->ip();
    }

    /**
     * Build rate limit response.
     */
    protected function buildRateLimitResponse(string $key, int $maxAttempts): JsonResponse
    {
        $retryAfter = $this->limiter->availableIn($key);

        return response()->json([
            'success' => false,
            'message' => 'Too many requests. Please try again later.',
            'errors' => ['rate_limit' => 'Request limit exceeded'],
            'meta' => [
                'retry_after' => $retryAfter,
                'limit' => $maxAttempts,
            ]
        ], 429)->withHeaders([
            'Retry-After' => $retryAfter,
            'X-RateLimit-Limit' => $maxAttempts,
            'X-RateLimit-Remaining' => 0,
        ]);
    }

    /**
     * Add rate limit headers to response.
     */
    protected function addHeaders(Response $response, int $maxAttempts, int $remainingAttempts): Response
    {
        $response->headers->add([
            'X-RateLimit-Limit' => $maxAttempts,
            'X-RateLimit-Remaining' => $remainingAttempts,
        ]);

        return $response;
    }

    /**
     * Calculate remaining attempts.
     */
    protected function calculateRemainingAttempts(string $key, int $maxAttempts): int
    {
        return $this->limiter->retriesLeft($key, $maxAttempts);
    }
}