<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BrandResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     */
    public function toArray(Request $request): array
    {
        // Handle case where a string is passed instead of a Brand model
        if (is_string($this->resource)) {
            return [
                'id' => null,
                'name' => $this->resource,
                'description' => null,
                'logo' => null,
                'logo_path' => null,
                'country_of_origin' => null,
                'is_active' => true,
                'cars_count' => null,
                'created_at' => null,
                'updated_at' => null,
            ];
        }

        return [
            'id' => $this->id,
            'name' => $this->name,
            'description' => $this->description,
            'logo' => $this->logo_path ? asset('storage/' . $this->logo_path) : null,
            'logo_path' => $this->logo_path,
            'country_of_origin' => $this->country_of_origin,
            'is_active' => (bool) $this->is_active,
            'cars_count' => $this->when(isset($this->cars_count), $this->cars_count),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}