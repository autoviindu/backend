<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CarResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'brand' => $this->brandRelation?->name ?? $this->brand,
            'brand_id' => $this->brand_id,
            'model' => $this->model,
            'slug' => $this->slug,
            'year' => $this->manufacture_year,
            'display_name' => ($this->brandRelation?->name ?? $this->brand) . ' ' . $this->model . ' (' . $this->manufacture_year . ')',
            'body_type' => optional($this->bodyType)->type ?? '',
            'body_type_id' => $this->body_type_id,
            'car_type' => $this->car_type,
            'price' => $this->price,
            'descriptions' => $this->descriptions,
            'warranty_period' => $this->warranty_period,
            'payment_mode' => $this->payment_mode,
            'is_upcoming' => (bool) $this->is_upcoming,
            'launch_date' => $this->launch_date,
            'is_featured' => (bool) $this->is_featured,
            'status' => $this->status,
            'popularity_score' => $this->popularity_score,
            'brochure' => $this->brochure ? asset('storage/' . $this->brochure) : null,
            'primary_image' => $this->whenLoaded('primaryImage', function () {
                return $this->primaryImage ? asset('storage/' . $this->primaryImage->url) : null;
            }),
            'images' => ImageResource::collection($this->whenLoaded('images')),
            'variants' => CarVariantResource::collection($this->whenLoaded('carVarients')),
            'brand_info' => $this->whenLoaded('brandRelation', function () {
                return new BrandResource($this->brandRelation);
            }),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}