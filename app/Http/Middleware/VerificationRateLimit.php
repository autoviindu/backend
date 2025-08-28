<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;

class VerificationRateLimit
{
    public function handle(Request $request, Closure $next): Response
    {
        $ip = $request->ip();
        $key = "verification_rate_limit:{$ip}";
        $maxAttempts = config('app.env') === 'production' ? 3 : 5; // 3 attempts per hour in production
        $decayMinutes = 60;

        $attempts = Cache::get($key, 0);
        
        if ($attempts >= $maxAttempts) {
            return response()->json([
                'message' => 'Too many verification requests. Please try again later.',
                'retry_after' => $decayMinutes * 60
            ], 429);
        }

        Cache::put($key, $attempts + 1, now()->addMinutes($decayMinutes));
        
        return $next($request);
    }
}