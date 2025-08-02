<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PowertrainResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'fuel_type' => $this->fuel_type,
            'engine_configuration' => $this->engine_configuration,
            'displacement' => $this->displacement,
            'power' => $this->power,
            'torque' => $this->torque,
            'transmission_type' => $this->transmission_type,
            'drivetrain' => $this->drivetrain,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}