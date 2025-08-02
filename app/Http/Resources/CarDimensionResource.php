<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CarDimensionResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'length' => $this->length,
            'width' => $this->width,
            'height' => $this->height,
            'wheelbase' => $this->wheelbase,
            'ground_clearance' => $this->ground_clearance,
            'boot_space' => $this->boot_space,
            'fuel_tank_capacity' => $this->fuel_tank_capacity,
            'seating_capacity' => $this->seating_capacity,
            'doors' => $this->doors,
        ];
    }
}