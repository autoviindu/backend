<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Support\Facades\Storage;

class UsedCarMedia extends Model
{
    use HasFactory;

    protected $table = 'used_car_media';

    protected $fillable = [
        'used_car_id',
        'media_type',
        'file_path',
        'file_name',
        'file_type',
        'file_size',
        'title',
        'description',
        'alt_text',
        'caption',
        'sort_order',
        'is_primary',
        'is_featured',
        'view_angle',
        'width',
        'height',
        'meta',
    ];

    protected $casts = [
        'file_size' => 'integer',
        'sort_order' => 'integer',
        'is_primary' => 'boolean',
        'is_featured' => 'boolean',
        'width' => 'integer',
        'height' => 'integer',
        'meta' => 'array',
    ];

    protected $appends = [
        'full_url',
        'formatted_size',
        'aspect_ratio',
    ];

    // === RELATIONSHIPS ===

    public function usedCar(): BelongsTo
    {
        return $this->belongsTo(UsedCars::class, 'used_car_id');
    }

    // === ACCESSORS ===

    public function fullUrl(): Attribute
    {
        return Attribute::make(
            get: fn() => $this->file_path ? asset('storage/' . $this->file_path) : null
        );
    }

    public function formattedSize(): Attribute
    {
        return Attribute::make(
            get: function() {
                if (!$this->file_size) return 'Unknown';
                
                $bytes = $this->file_size;
                $units = ['B', 'KB', 'MB', 'GB'];
                
                for ($i = 0; $bytes > 1024 && $i < count($units) - 1; $i++) {
                    $bytes /= 1024;
                }
                
                return round($bytes, 2) . ' ' . $units[$i];
            }
        );
    }

    public function aspectRatio(): Attribute
    {
        return Attribute::make(
            get: function() {
                if (!$this->width || !$this->height) return null;
                
                $gcd = $this->gcd($this->width, $this->height);
                return ($this->width / $gcd) . ':' . ($this->height / $gcd);
            }
        );
    }

    // === SCOPES ===

    public function scopePhotos($query)
    {
        return $query->where('media_type', 'photo');
    }

    public function scopeVideos($query)
    {
        return $query->where('media_type', 'video');
    }

    public function scopeDocuments($query)
    {
        return $query->where('media_type', 'document');
    }

    public function scopePrimary($query)
    {
        return $query->where('is_primary', true);
    }

    public function scopeFeatured($query)
    {
        return $query->where('is_featured', true);
    }

    public function scopeByViewAngle($query, $angle)
    {
        return $query->where('view_angle', $angle);
    }

    public function scopeOrdered($query)
    {
        return $query->orderBy('sort_order')->orderBy('created_at');
    }

    public function scopeExterior($query)
    {
        return $query->where('media_type', 'photo')->whereIn('view_angle', ['front', 'rear', 'side_left', 'side_right', 'wheel', 'other']);
    }

    public function scopeInterior($query)
    {
        return $query->where('media_type', 'photo')->whereIn('view_angle', ['interior', 'dashboard', 'trunk']);
    }

    public function scopeOfType($query, $type)
    {
        return $query->where('media_type', $type);
    }

    // === HELPER METHODS ===

    public function makesPrimary()
    {
        // Remove primary flag from other media of the same car
        self::where('used_car_id', $this->used_car_id)
            ->where('media_type', $this->media_type)
            ->where('id', '!=', $this->id)
            ->update(['is_primary' => false]);
        
        // Set this as primary
        $this->update(['is_primary' => true]);
    }

    public function getDownloadName()
    {
        $car = $this->usedCar;
        $carName = $car ? "{$car->brand->name}_{$car->model}_{$car->manufacture_year}" : 'car';
        $carName = str_replace(' ', '_', $carName);
        
        $extension = pathinfo($this->file_name, PATHINFO_EXTENSION);
        
        return $carName . '_' . $this->view_angle . '_' . $this->id . '.' . $extension;
    }

    public function isImage()
    {
        return $this->media_type === 'photo' && 
               in_array(strtolower($this->file_type), ['jpg', 'jpeg', 'png', 'gif', 'webp']);
    }

    public function isVideo()
    {
        return $this->media_type === 'video' && 
               in_array(strtolower($this->file_type), ['mp4', 'avi', 'mov', 'wmv', 'flv']);
    }

    public function isDocument()
    {
        return $this->media_type === 'document' && 
               in_array(strtolower($this->file_type), ['pdf', 'doc', 'docx', 'txt']);
    }

    public function getThumbnailUrl($size = 'medium')
    {
        if (!$this->isImage()) {
            return $this->getDefaultThumbnail();
        }
        
        // Generate thumbnail path based on size
        $sizeMap = [
            'small' => '150x150',
            'medium' => '300x300',
            'large' => '600x600',
        ];
        
        $dimensions = $sizeMap[$size] ?? $sizeMap['medium'];
        $thumbnailPath = 'thumbnails/' . $dimensions . '/' . $this->file_path;
        
        if (Storage::disk('public')->exists($thumbnailPath)) {
            return asset('storage/' . $thumbnailPath);
        }
        
        // If thumbnail doesn't exist, return the original image
        return $this->full_url;
    }

    public function getDefaultThumbnail()
    {
        $defaults = [
            'video' => '/images/video-thumbnail.png',
            'document' => '/images/document-thumbnail.png',
            '360_view' => '/images/360-thumbnail.png',
            'virtual_tour' => '/images/tour-thumbnail.png',
        ];
        
        return asset($defaults[$this->media_type] ?? '/images/file-thumbnail.png');
    }

    // === STATIC METHODS ===

    public static function getMediaTypes()
    {
        return [
            'photo' => 'Photo',
            'video' => 'Video',
            'document' => 'Document',
            '360_view' => '360° View',
            'virtual_tour' => 'Virtual Tour',
        ];
    }

    public static function getViewAngles()
    {
        return [
            'front' => 'Front View',
            'rear' => 'Rear View',
            'side_left' => 'Left Side',
            'side_right' => 'Right Side',
            'interior' => 'Interior',
            'engine' => 'Engine Bay',
            'dashboard' => 'Dashboard',
            'trunk' => 'Trunk/Boot',
            'wheel' => 'Wheels',
            'other' => 'Other',
        ];
    }

    public static function getAllowedFileTypes()
    {
        return [
            'photo' => ['jpg', 'jpeg', 'png', 'gif', 'webp'],
            'video' => ['mp4', 'avi', 'mov', 'wmv', 'flv'],
            'document' => ['pdf', 'doc', 'docx', 'txt'],
            '360_view' => ['jpg', 'jpeg', 'png'],
            'virtual_tour' => ['html', 'zip'],
        ];
    }

    public static function getMaxFileSizes()
    {
        return [
            'photo' => 10 * 1024 * 1024, // 10MB
            'video' => 100 * 1024 * 1024, // 100MB
            'document' => 20 * 1024 * 1024, // 20MB
            '360_view' => 50 * 1024 * 1024, // 50MB
            'virtual_tour' => 200 * 1024 * 1024, // 200MB
        ];
    }

    // === PRIVATE METHODS ===

    private function gcd($a, $b)
    {
        return $b === 0 ? $a : $this->gcd($b, $a % $b);
    }
}