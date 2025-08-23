<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Intervention\Image\Laravel\Facades\Image;

class FileService
{
    protected array $allowedImageTypes = ['jpeg', 'jpg', 'png', 'gif', 'webp', 'svg'];
    protected array $allowedDocumentTypes = ['pdf', 'doc', 'docx', 'xls', 'xlsx'];
    protected int $maxImageSize = 5120; // 5MB in KB
    protected int $maxDocumentSize = 10240; // 10MB in KB

    /**
     * Upload and process an image file
     */
    public function uploadImage(
        UploadedFile $file,
        string $directory = 'images',
        array $sizes = [],
        bool $optimize = true
    ): array {
        $this->validateImageFile($file);

        $filename = $this->generateUniqueFilename($file);
        $path = "{$directory}/{$filename}";

        try {
            // Upload original image
            $originalPath = $file->storeAs($directory, $filename, 'public');

            $result = [
                'original' => $originalPath,
                'url' => Storage::url($originalPath),
                'size' => $file->getSize(),
                'mime_type' => $file->getMimeType(),
                'dimensions' => $this->getImageDimensions($file),
            ];

            // Generate additional sizes if requested
            if (!empty($sizes)) {
                $result['sizes'] = $this->generateImageSizes($originalPath, $sizes, $directory);
            }

            // Optimize image if requested (skip for SVG)
            if ($optimize && !in_array(strtolower($file->getClientOriginalExtension()), ['svg'])) {
                $this->optimizeImage($originalPath);
            }

            Log::info('Image uploaded successfully', [
                'path' => $originalPath,
                'size' => $file->getSize(),
                'mime_type' => $file->getMimeType()
            ]);

            return $result;

        } catch (\Exception $e) {
            Log::error('Image upload failed', [
                'error' => $e->getMessage(),
                'file' => $file->getClientOriginalName()
            ]);
            throw $e;
        }
    }

    /**
     * Upload any file - automatically detects if it's an image or document
     */
    public function uploadFile(
        UploadedFile $file,
        string $directory = 'uploads',
        array $imageSizes = [],
        bool $optimize = true
    ): string {
        Log::info('FileService uploadFile called', [
            'original_name' => $file->getClientOriginalName(),
            'extension' => strtolower($file->getClientOriginalExtension()),
            'mime_type' => $file->getMimeType(),
            'size' => $file->getSize(),
            'allowed_image_types' => $this->allowedImageTypes,
            'allowed_document_types' => $this->allowedDocumentTypes,
        ]);
        
        $extension = strtolower($file->getClientOriginalExtension());
        
        // Check if it's an image
        if (in_array($extension, $this->allowedImageTypes)) {
            Log::info('Processing as image file', ['extension' => $extension]);
            $result = $this->uploadImage($file, $directory, $imageSizes, $optimize);
            return $result['original'];
        }
        
        // Check if it's a document
        if (in_array($extension, $this->allowedDocumentTypes)) {
            Log::info('Processing as document file', ['extension' => $extension]);
            $result = $this->uploadDocument($file, $directory);
            return $result['path'];
        }
        
        // If neither image nor document, throw exception
        $allowedTypes = array_merge($this->allowedImageTypes, $this->allowedDocumentTypes);
        Log::error('Invalid file type', [
            'extension' => $extension,
            'allowed_types' => $allowedTypes,
        ]);
        throw new \InvalidArgumentException('Invalid file type. Allowed: ' . implode(', ', $allowedTypes));
    }

    /**
     * Upload a document file
     */
    public function uploadDocument(
        UploadedFile $file,
        string $directory = 'documents'
    ): array {
        $this->validateDocumentFile($file);

        $filename = $this->generateUniqueFilename($file);

        try {
            $path = $file->storeAs($directory, $filename, 'public');

            $result = [
                'path' => $path,
                'url' => Storage::url($path),
                'original_name' => $file->getClientOriginalName(),
                'size' => $file->getSize(),
                'mime_type' => $file->getMimeType(),
            ];

            Log::info('Document uploaded successfully', [
                'path' => $path,
                'original_name' => $file->getClientOriginalName(),
                'size' => $file->getSize()
            ]);

            return $result;

        } catch (\Exception $e) {
            Log::error('Document upload failed', [
                'error' => $e->getMessage(),
                'file' => $file->getClientOriginalName()
            ]);
            throw $e;
        }
    }

    /**
     * Delete a file
     */
    public function deleteFile(string $path): bool
    {
        try {
            if (Storage::disk('public')->exists($path)) {
                $deleted = Storage::disk('public')->delete($path);
                
                if ($deleted) {
                    Log::info('File deleted successfully', ['path' => $path]);
                }
                
                return $deleted;
            }

            return true; // File doesn't exist, consider it deleted

        } catch (\Exception $e) {
            Log::error('File deletion failed', [
                'path' => $path,
                'error' => $e->getMessage()
            ]);
            return false;
        }
    }

    /**
     * Delete multiple files
     */
    public function deleteFiles(array $paths): array
    {
        $results = [];
        
        foreach ($paths as $path) {
            $results[$path] = $this->deleteFile($path);
        }
        
        return $results;
    }

    /**
     * Get file information
     */
    public function getFileInfo(string $path): ?array
    {
        if (!Storage::disk('public')->exists($path)) {
            return null;
        }

        try {
            $fullPath = Storage::disk('public')->path($path);
            return [
                'path' => $path,
                'url' => Storage::url($path),
                'size' => Storage::disk('public')->size($path),
                'last_modified' => Storage::disk('public')->lastModified($path),
                'mime_type' => mime_content_type($fullPath),
            ];

        } catch (\Exception $e) {
            Log::error('Failed to get file info', [
                'path' => $path,
                'error' => $e->getMessage()
            ]);
            return null;
        }
    }

    /**
     * Validate image file
     */
    protected function validateImageFile(UploadedFile $file): void
    {
        Log::info('Validating image file', [
            'original_name' => $file->getClientOriginalName(),
            'extension' => strtolower($file->getClientOriginalExtension()),
            'mime_type' => $file->getMimeType(),
            'size' => $file->getSize(),
            'is_valid' => $file->isValid(),
        ]);
        
        if (!$file->isValid()) {
            Log::error('Invalid file upload', ['file' => $file->getClientOriginalName()]);
            throw new \InvalidArgumentException('Invalid file upload');
        }

        $extension = strtolower($file->getClientOriginalExtension());
        Log::info('Checking extension', ['extension' => $extension, 'allowed_types' => $this->allowedImageTypes]);
        
        if (!in_array($extension, $this->allowedImageTypes)) {
            Log::error('Invalid image type', ['extension' => $extension, 'allowed' => $this->allowedImageTypes]);
            throw new \InvalidArgumentException('Invalid image type. Allowed: ' . implode(', ', $this->allowedImageTypes));
        }

        $sizeInKB = $file->getSize() / 1024;
        Log::info('Checking file size', ['size_kb' => $sizeInKB, 'max_size_kb' => $this->maxImageSize]);
        
        if ($sizeInKB > $this->maxImageSize) {
            Log::error('Image size too large', ['size_kb' => $sizeInKB, 'max_size_kb' => $this->maxImageSize]);
            throw new \InvalidArgumentException("Image size too large. Maximum: {$this->maxImageSize}KB");
        }

        // Validate actual image content (skip for SVG as getimagesize doesn't support it)
        if ($extension !== 'svg') {
            Log::info('Validating actual image content', ['file_path' => $file->getPathname()]);
            $imageInfo = getimagesize($file->getPathname());
            Log::info('Image info result', ['image_info' => $imageInfo]);
            
            if (!$imageInfo) {
                Log::error('File is not a valid image', ['file_path' => $file->getPathname()]);
                throw new \InvalidArgumentException('File is not a valid image');
            }
        } else {
            // Basic SVG validation
            $content = file_get_contents($file->getPathname());
            if (strpos($content, '<svg') === false) {
                Log::error('File is not a valid SVG', ['file_path' => $file->getPathname()]);
                throw new \InvalidArgumentException('File is not a valid SVG');
            }
        }
    }

    /**
     * Validate document file
     */
    protected function validateDocumentFile(UploadedFile $file): void
    {
        if (!$file->isValid()) {
            throw new \InvalidArgumentException('Invalid file upload');
        }

        $extension = strtolower($file->getClientOriginalExtension());
        if (!in_array($extension, $this->allowedDocumentTypes)) {
            throw new \InvalidArgumentException('Invalid document type. Allowed: ' . implode(', ', $this->allowedDocumentTypes));
        }

        $sizeInKB = $file->getSize() / 1024;
        if ($sizeInKB > $this->maxDocumentSize) {
            throw new \InvalidArgumentException("Document size too large. Maximum: {$this->maxDocumentSize}KB");
        }
    }

    /**
     * Generate unique filename
     */
    protected function generateUniqueFilename(UploadedFile $file): string
    {
        $extension = $file->getClientOriginalExtension();
        $timestamp = now()->format('YmdHis');
        $random = Str::random(8);
        
        return "{$timestamp}_{$random}.{$extension}";
    }

    /**
     * Get image dimensions
     */
    protected function getImageDimensions(UploadedFile $file): array
    {
        $imageInfo = getimagesize($file->getPathname());
        
        return [
            'width' => $imageInfo[0] ?? null,
            'height' => $imageInfo[1] ?? null,
        ];
    }

    /**
     * Generate additional image sizes
     */
    protected function generateImageSizes(string $originalPath, array $sizes, string $directory): array
    {
        $generatedSizes = [];
        $storagePath = Storage::disk('public')->path($originalPath);

        foreach ($sizes as $sizeName => $dimensions) {
            try {
                $width = $dimensions['width'] ?? null;
                $height = $dimensions['height'] ?? null;

                $filename = pathinfo($originalPath, PATHINFO_FILENAME);
                $extension = pathinfo($originalPath, PATHINFO_EXTENSION);
                $resizedFilename = "{$filename}_{$sizeName}.{$extension}";
                $resizedPath = "{$directory}/{$resizedFilename}";
                $resizedStoragePath = Storage::disk('public')->path($resizedPath);

                $image = Image::read($storagePath);
                
                if ($width && $height) {
                    $image->cover($width, $height);
                } elseif ($width) {
                    $image->scale($width);
                } elseif ($height) {
                    $image->scale(height: $height);
                }

                $image->save($resizedStoragePath);

                $generatedSizes[$sizeName] = [
                    'path' => $resizedPath,
                    'url' => Storage::url($resizedPath),
                    'width' => $image->width(),
                    'height' => $image->height(),
                ];

            } catch (\Exception $e) {
                Log::error("Failed to generate {$sizeName} size", [
                    'original_path' => $originalPath,
                    'error' => $e->getMessage()
                ]);
            }
        }

        return $generatedSizes;
    }

    /**
     * Optimize image
     */
    protected function optimizeImage(string $path): void
    {
        try {
            $storagePath = Storage::disk('public')->path($path);
            $image = Image::read($storagePath);

            // Basic optimization: save with optimized quality
            $image->save($storagePath);

            Log::info('Image optimized', ['path' => $path]);

        } catch (\Exception $e) {
            Log::warning('Image optimization failed', [
                'path' => $path,
                'error' => $e->getMessage()
            ]);
        }
    }

    /**
     * Clean up temporary files
     */
    public function cleanupTempFiles(int $olderThanHours = 24): int
    {
        $tempDirectory = 'temp';
        $cutoffTime = now()->subHours($olderThanHours);
        $deletedCount = 0;

        try {
            $files = Storage::disk('public')->allFiles($tempDirectory);

            foreach ($files as $file) {
                $lastModified = Storage::disk('public')->lastModified($file);
                
                if ($lastModified < $cutoffTime->timestamp) {
                    if (Storage::disk('public')->delete($file)) {
                        $deletedCount++;
                    }
                }
            }

            Log::info('Temporary files cleanup completed', [
                'deleted_count' => $deletedCount,
                'older_than_hours' => $olderThanHours
            ]);

        } catch (\Exception $e) {
            Log::error('Temporary files cleanup failed', [
                'error' => $e->getMessage()
            ]);
        }

        return $deletedCount;
    }
}