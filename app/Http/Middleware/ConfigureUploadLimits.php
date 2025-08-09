<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ConfigureUploadLimits
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Check if this is a file upload request
        $contentLength = $_SERVER['CONTENT_LENGTH'] ?? 0;
        $isUploadRequest = $request->hasFile('cover_image') || 
                          $request->hasFile('brochure') || 
                          $request->has('files') ||
                          str_contains($request->getRequestUri(), '/upload') ||
                          str_contains($request->getRequestUri(), '/cars') ||
                          $contentLength > 1024 * 1024; // > 1MB

        if ($isUploadRequest) {
            // Set PHP configuration for file uploads with more aggressive settings
            @ini_set('upload_max_filesize', '30M');
            @ini_set('post_max_size', '30M');
            @ini_set('max_execution_time', '600'); // 10 minutes
            @ini_set('max_input_time', '600');
            @ini_set('memory_limit', '512M'); // More memory for large files
            @ini_set('max_file_uploads', '100');
            @ini_set('max_input_vars', '5000');
            
            // Additional settings for large file processing
            @ini_set('default_socket_timeout', '600');
            @ini_set('max_input_nesting_level', '128');
            
            // Log the configuration for debugging
            \Log::info('Upload limits configured', [
                'upload_max_filesize' => ini_get('upload_max_filesize'),
                'post_max_size' => ini_get('post_max_size'),
                'max_execution_time' => ini_get('max_execution_time'),
                'memory_limit' => ini_get('memory_limit'),
                'request_uri' => $request->getRequestUri(),
                'content_length' => $contentLength
            ]);
        }

        return $next($request);
    }
}