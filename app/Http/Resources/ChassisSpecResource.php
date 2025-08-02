<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ChassisSpecResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'chassis_type' => $this->chassis_type,
            'platform' => $this->platform,
            'body_construction' => $this->body_construction,
            'suspension_front' => $this->suspension_front,
            'suspension_rear' => $this->suspension_rear,
            'brakes_front' => $this->brakes_front,
            'brakes_rear' => $this->brakes_rear,
            'steering_type' => $this->steering_type,
            'minimum_turning_radius' => $this->minimum_turning_radius,
        ];
    }
}