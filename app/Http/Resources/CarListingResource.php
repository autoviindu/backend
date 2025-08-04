<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CarListingResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'slug' => $this->slug,
            'model' => $this->model,
            'brand' => $this->brandRelation?->name ?? $this->brand,
            'brand_id' => $this->brand_id,
            'body_type' => $this->bodyType?->type,
            'body_type_id' => $this->body_type_id,
            'car_type' => $this->car_type,
            'manufacture_year' => $this->manufacture_year,
            'is_featured' => (bool) $this->is_featured,
            'is_upcoming' => (bool) $this->is_upcoming,
            'launch_date' => $this->when($this->is_upcoming, function () {
                return $this->launch_date?->format('Y-m-d');
            }),
            'popularity_score' => $this->popularity_score,
            'status' => $this->status,
            
            // Price information from variants
            'price_range' => $this->getPriceRange(),
            
            // Primary image
            'image' => $this->getPrimaryImage(),
            
            // Variant count
            'variants_count' => $this->carVarients?->count() ?? 0,
            
            // Available fuel types
            'fuel_types' => $this->getAvailableFuelTypes(),
            
            // Timestamps
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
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

        $prices = $this->carVarients->pluck('price')->filter();
        
        if ($prices->isEmpty()) {
            return null;
        }

        $min = $prices->min();
        $max = $prices->max();

        return [
            'min' => $min,
            'max' => $max > $min ? $max : null,
            'formatted' => $this->formatPriceRange($min, $max),
        ];
    }

    /**
     * Get primary image
     */
    protected function getPrimaryImage(): ?array
    {
        $image = $this->images?->where('is_primary', true)->first() 
                ?? $this->images?->where('type', 'exterior')->first()
                ?? $this->images?->first();

        if (!$image) {
            return null;
        }

        return [
            'url' => $image->url ? url('storage/' . $image->url) : null,
            'alt' => $image->alt_text ?? $this->model,
            'type' => $image->type,
        ];
    }

    /**
     * Get available fuel types from variants
     */
    protected function getAvailableFuelTypes(): array
    {
        if (!$this->carVarients) {
            return [];
        }

        return $this->carVarients
            ->load('powertrain')
            ->pluck('powertrain.fuel_type')
            ->filter()
            ->unique()
            ->values()
            ->toArray();
    }

    /**
     * Format price range
     */
    protected function formatPriceRange(int $min, int $max): string
    {
        $minFormatted = 'NPR ' . number_format($min / 100000, 1) . 'L';
        
        if ($max > $min) {
            $maxFormatted = 'NPR ' . number_format($max / 100000, 1) . 'L';
            return "{$minFormatted} - {$maxFormatted}";
        }
        
        return $minFormatted;
    }
}