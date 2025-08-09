<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OptimizedCarResource extends JsonResource
{
    /**
     * Transform the resource into an array for optimized car listings.
     */
    public function toArray(Request $request): array
    {
        // Cache expensive computations per instance
        static $priceRangeCache = [];
        static $imageCache = [];
        
        $priceRange = null;
        if ($this->relationLoaded('carVarients')) {
            $cacheKey = $this->id . '_price';
            if (!isset($priceRangeCache[$cacheKey])) {
                $priceRangeCache[$cacheKey] = $this->getPriceRange();
            }
            $priceRange = $priceRangeCache[$cacheKey];
        }
        
        $primaryImage = null;
        if ($this->relationLoaded('images')) {
            $cacheKey = $this->id . '_image';
            if (!isset($imageCache[$cacheKey])) {
                $imageCache[$cacheKey] = $this->getPrimaryImageUrl();
            }
            $primaryImage = $imageCache[$cacheKey];
        }
        
        return [
            'id' => $this->id,
            'slug' => $this->slug,
            'model' => $this->model,
            'brand' => $this->brandRelation?->name ?? 'Unknown Brand',
            'brand_id' => $this->brand_id,
            'body_type' => $this->bodyType?->type,
            'body_type_id' => $this->body_type_id,
            'car_type' => $this->car_type,
            'manufacture_year' => $this->manufacture_year,
            'is_featured' => (bool) $this->is_featured,
            'popularity_score' => $this->popularity_score,
            'display_name' => ($this->brandRelation?->name ?? 'Unknown Brand') . ' ' . $this->model,
            'price_range' => $priceRange,
            'primary_image' => $primaryImage,
        ];
    }

    /**
     * Get price range from variants
     */
    protected function getPriceRange(): ?array
    {
        if (!$this->carVarients || $this->carVarients->isEmpty()) {
            return null;
        }

        // More efficient price extraction using whereNotNull
        $prices = $this->carVarients->whereNotNull('price')->pluck('price');
        
        if ($prices->isEmpty()) {
            return null;
        }

        // Use collection methods for better performance
        $min = $prices->min();
        $max = $prices->max();

        return [
            'min' => $min,
            'max' => $max > $min ? $max : $min,
            'formatted' => $this->formatPriceRange($min, $max),
            'count' => $prices->count(),
        ];
    }

    /**
     * Get primary image URL
     */
    protected function getPrimaryImageUrl(): ?string
    {
        if (!$this->images || $this->images->isEmpty()) {
            return null;
        }

        $primaryImage = $this->images->where('is_primary', true)->first() 
                     ?? $this->images->first();

        return $primaryImage ? asset('storage/' . $primaryImage->url) : null;
    }

    /**
     * Format price range for display
     */
    protected function formatPriceRange(int $min, int $max): string
    {
        if ($max <= $min) {
            return $this->formatPrice($min);
        }

        return $this->formatPrice($min) . ' - ' . $this->formatPrice($max);
    }

    /**
     * Format price for display
     */
    protected function formatPrice(int $price): string
    {
        // Optimized price formatting with fewer decimal places for better readability
        if ($price >= 10000000) { // 1 crore
            $formatted = $price / 10000000;
            return number_format($formatted, $formatted == (int)$formatted ? 0 : 1) . ' Cr';
        } elseif ($price >= 100000) { // 1 lakh
            $formatted = $price / 100000;
            return number_format($formatted, $formatted == (int)$formatted ? 0 : 1) . ' L';
        } else {
            return number_format($price);
        }
    }
}