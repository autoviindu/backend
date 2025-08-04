<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class HeroSectionResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'subtitle' => $this->subtitle,
            'description' => $this->description,
            'cta_text' => $this->cta_text,
            'image_url' => $this->image_url, // Using the model's accessor
            'image_alt' => $this->image_alt,
            'is_active' => $this->is_active,
            'display_order' => $this->display_order,
            'link_type' => $this->link_type,
            'link_url' => $this->link_url, // Using the model's accessor
            'gradient_overlay' => $this->gradient_overlay,
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}