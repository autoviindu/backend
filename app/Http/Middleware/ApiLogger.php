<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class ApiLogger
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $startTime = microtime(true);
        $requestId = Str::uuid()->toString();

        // Log incoming request
        $this->logRequest($request, $requestId);

        $response = $next($request);

        // Log response
        $this->logResponse($request, $response, $requestId, $startTime);

        return $response;
    }

    /**
     * Log incoming request
     */
    protected function logRequest(Request $request, string $requestId): void
    {
        $data = [
            'request_id' => $requestId,
            'method' => $request->method(),
            'url' => $request->fullUrl(),
            'ip' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'user_id' => $request->user()?->id,
            'headers' => $this->sanitizeHeaders($request->headers->all()),
            'query' => $request->query(),
        ];

        // Only log request body for non-GET requests and exclude sensitive data
        if (!$request->isMethod('GET')) {
            $data['body'] = $this->sanitizeRequestBody($request->all());
        }

        Log::info('API Request', $data);
    }

    /**
     * Log response
     */
    protected function logResponse(Request $request, Response $response, string $requestId, float $startTime): void
    {
        $duration = round((microtime(true) - $startTime) * 1000, 2);

        $data = [
            'request_id' => $requestId,
            'status_code' => $response->getStatusCode(),
            'duration_ms' => $duration,
            'memory_usage' => $this->formatBytes(memory_get_peak_usage(true)),
        ];

        // Log response body for errors (4xx, 5xx)
        if ($response->getStatusCode() >= 400) {
            $content = $response->getContent();
            if ($content && $this->isJson($content)) {
                $data['response_body'] = json_decode($content, true);
            }
        }

        $logLevel = $this->getLogLevel($response->getStatusCode());
        Log::log($logLevel, 'API Response', $data);

        // Log slow requests
        if ($duration > 1000) { // More than 1 second
            Log::warning('Slow API Request', [
                'request_id' => $requestId,
                'url' => $request->fullUrl(),
                'method' => $request->method(),
                'duration_ms' => $duration,
            ]);
        }
    }

    /**
     * Sanitize headers by removing sensitive information
     */
    protected function sanitizeHeaders(array $headers): array
    {
        $sensitiveHeaders = ['authorization', 'cookie', 'x-api-key'];
        
        foreach ($sensitiveHeaders as $header) {
            if (isset($headers[$header])) {
                $headers[$header] = ['[REDACTED]'];
            }
        }

        return $headers;
    }

    /**
     * Sanitize request body by removing sensitive fields
     */
    protected function sanitizeRequestBody(array $body): array
    {
        $sensitiveFields = ['password', 'password_confirmation', 'token', 'secret', 'api_key', 'credit_card'];
        
        foreach ($sensitiveFields as $field) {
            if (isset($body[$field])) {
                $body[$field] = '[REDACTED]';
            }
        }

        return $body;
    }

    /**
     * Get appropriate log level based on status code
     */
    protected function getLogLevel(int $statusCode): string
    {
        if ($statusCode >= 500) {
            return 'error';
        }

        if ($statusCode >= 400) {
            return 'warning';
        }

        return 'info';
    }

    /**
     * Check if content is JSON
     */
    protected function isJson(string $content): bool
    {
        json_decode($content);
        return json_last_error() === JSON_ERROR_NONE;
    }

    /**
     * Format bytes to human readable format
     */
    protected function formatBytes(int $size, int $precision = 2): string
    {
        $units = ['B', 'KB', 'MB', 'GB'];
        
        for ($i = 0; $size > 1024 && $i < count($units) - 1; $i++) {
            $size /= 1024;
        }
        
        return round($size, $precision) . ' ' . $units[$i];
    }
}