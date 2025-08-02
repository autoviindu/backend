<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ImageResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'url' => asset('storage/' . $this->url),
            'type' => $this->type,
            'alt_text' => $this->alt_text,
            'caption' => $this->caption,
            'is_primary' => (bool) $this->is_primary,
            'car_id' => $this->car_id,
            'variant_id' => $this->variant_id,
        ];
    }
}