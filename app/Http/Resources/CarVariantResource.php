<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CarVariantResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'variant_name' => $this->variant_name,
            'price' => $this->price,
            'is_available_in_nepal' => (bool) $this->is_available_in_nepal,
            'powertrain' => new PowertrainResource($this->whenLoaded('powertrain')),
            'images' => ImageResource::collection($this->whenLoaded('images')),
            'dimensions' => new CarDimensionResource($this->whenLoaded('CarDimension')),
            'chassis_specs' => new ChassisSpecResource($this->whenLoaded('CarChassisSpec')),
            // TODO: Create missing Resource classes
            'safety_features' => $this->whenLoaded('CarSafetyFeature'),
            'comfort_convenience' => $this->whenLoaded('CarComfortConvenience'),
            'exterior_interior' => $this->whenLoaded('CarExteriorInterior'),
            'technology_infotainment' => $this->whenLoaded('CarTechnologyInfotainment'),
            'ice_engine' => $this->whenLoaded('IceEngineAndPerformance'),
            'ice_transmission' => $this->whenLoaded('IceTransmissionAndDrivetrain'),
            'ice_fuel' => $this->whenLoaded('IceFuelAndEmission'),
            'electric_motor' => $this->whenLoaded('ElectricMotorPerformance'),
            'electric_battery' => $this->whenLoaded('ElectricBatteryRange'),
            'hybrid_engine' => $this->whenLoaded('HybridEngineMotorPerformance'),
            'hybrid_battery' => $this->whenLoaded('HybridBatteryRange'),
            'adas_features' => $this->whenLoaded('AdasFeature'),
            'premium_features' => $this->whenLoaded('CarPremiumFeatureValue'),
            'colors' => $this->whenLoaded('CarColors'),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}