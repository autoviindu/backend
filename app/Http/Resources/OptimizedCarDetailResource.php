<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OptimizedCarDetailResource extends JsonResource
{
    /**
     * Transform the resource into an array for detailed car information.
     */
    public function toArray(Request $request): array
    {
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
            'is_upcoming' => (bool) $this->is_upcoming,
            'launch_date' => $this->launch_date,
            'popularity_score' => $this->popularity_score,
            'status' => $this->status,
            'descriptions' => $this->descriptions,
            'warranty_period' => $this->warranty_period,
            'payment_mode' => $this->payment_mode,
            'display_name' => ($this->brandRelation?->name ?? 'Unknown Brand') . ' ' . $this->model,
            
            // Brand information
            'brand_info' => $this->when($this->relationLoaded('brandRelation'), function () {
                return [
                    'id' => $this->brandRelation->id,
                    'name' => $this->brandRelation->name,
                    'logo' => $this->brandRelation->logo_path ? asset('storage/' . $this->brandRelation->logo_path) : null,
                ];
            }),
            
            // Images
            'images' => $this->when($this->relationLoaded('images'), function () {
                return $this->images->map(function ($image) {
                    return [
                        'id' => $image->id,
                        'url' => asset('storage/' . $image->url),
                        'type' => $image->type,
                        'is_primary' => (bool) $image->is_primary,
                        'alt_text' => $image->alt_text ?? null,
                        'caption' => $image->caption ?? null,
                    ];
                });
            }),
            
            // Primary image
            'primary_image' => $this->when($this->relationLoaded('images'), function () {
                return $this->getPrimaryImageUrl();
            }),
            
            // Car variants with detailed information
            'variants' => $this->when($this->relationLoaded('carVarients'), function () {
                return $this->carVarients->map(function ($variant) {
                    return [
                        'id' => $variant->id,
                        'variant_name' => $variant->varient_name,
                        'price' => $variant->price,
                        'is_available_in_nepal' => (bool) $variant->is_available_in_nepal,
                        'powertrain' => $this->when($variant->relationLoaded('powertrain'), function () use ($variant) {
                            return [
                                'id' => $variant->powertrain->id,
                                'fuel_type' => $variant->powertrain->fuel_type,
                            ];
                        }),
                        // Add chassis specs if loaded
                        'chassis_specs' => $this->when($variant->relationLoaded('CarChassisSpec'), function () use ($variant) {
                            $chassis = $variant->CarChassisSpec;
                            return $chassis ? [
                                'engine_displacement' => $chassis->engine_displacement,
                                'power' => $chassis->power,
                                'torque' => $chassis->torque,
                            ] : null;
                        }),
                        // Add dimensions if loaded
                        'dimensions' => $this->when($variant->relationLoaded('CarDimension'), function () use ($variant) {
                            $dimension = $variant->CarDimension;
                            return $dimension ? [
                                'length' => $dimension->length,
                                'width' => $dimension->width,
                                'height' => $dimension->height,
                                'wheelbase' => $dimension->wheelbase,
                            ] : null;
                        }),
                    ];
                });
            }),
            
            // Price information
            'price_range' => $this->when($this->relationLoaded('carVarients'), function () {
                return $this->getPriceRange();
            }),
            
            // Car contents (specifications, features, etc.)
            'contents' => $this->when($this->relationLoaded('carContents'), function () {
                return $this->carContents->map(function ($content) {
                    return [
                        'id' => $content->id,
                        'type' => $content->type,
                        'title' => $content->title,
                        'content' => $content->content,
                        'display_order' => $content->display_order,
                    ];
                })->sortBy('display_order')->values();
            }),
            
            // Brochure
            'brochure' => $this->brochure ? asset('storage/' . $this->brochure) : null,
            
            // Timestamps
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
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
            'max' => $max > $min ? $max : $min,
            'formatted' => $this->formatPriceRange($min, $max),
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
        if ($price >= 10000000) { // 1 crore
            return number_format($price / 10000000, 2) . ' Cr';
        } elseif ($price >= 100000) { // 1 lakh
            return number_format($price / 100000, 2) . ' L';
        } else {
            return number_format($price);
        }
    }
}