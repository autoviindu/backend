<?php

namespace App\Traits;

use Illuminate\Support\Facades\Log;

trait LogsPerformance
{
    protected function logSlowQuery(float $startTime, string $operation, array $context = []): void
    {
        $duration = microtime(true) - $startTime;
        
        if ($duration > 0.1) { // Log only if >100ms
            Log::warning('Slow operation', array_merge([
                'operation' => $operation,
                'duration_ms' => round($duration * 1000, 2),
                'url' => request()->fullUrl(),
            ], $context));
        }
    }

    protected function logBusinessEvent(string $event, array $context = []): void
    {
        Log::info($event, array_merge([
            'user_id' => auth()->id(),
            'ip' => request()->ip(),
        ], $context));
    }

    protected function logError(string $message, \Throwable $exception, array $context = []): void
    {
        Log::error($message, array_merge([
            'user_id' => auth()->id(),
            'ip' => request()->ip(),
            'url' => request()->fullUrl(),
            'error' => $exception->getMessage(),
            'file' => $exception->getFile(),
            'line' => $exception->getLine(),
        ], $context));
    }

    protected function logSecurityEvent(string $event, array $context = []): void
    {
        Log::warning($event, array_merge([
            'user_id' => auth()->id(),
            'ip' => request()->ip(),
            'user_agent' => request()->userAgent(),
        ], $context));
    }
}
