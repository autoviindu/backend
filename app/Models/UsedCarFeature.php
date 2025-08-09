<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UsedCarFeature extends Model
{
    use HasFactory;

    protected $table = 'used_car_features';

    protected $fillable = [
        'used_car_id',
        
        // Safety Features
        'airbags',
        'active_safety',
        'passive_safety',
        'adas_features',
        'safety_rating',
        
        // Comfort & Convenience
        'ac_features',
        'seating_features',
        'interior_features',
        'exterior_features',
        
        // Technology & Infotainment
        'infotainment_system',
        'connectivity',
        'audio_system',
        'navigation_system',
        
        // Performance & Efficiency
        'fuel_efficiency_city',
        'fuel_efficiency_highway',
        'fuel_efficiency_combined',
        'fuel_tank_capacity',
        'acceleration_0_100',
        'top_speed',
    ];

    protected $casts = [
        'airbags' => 'json',
        'active_safety' => 'json',
        'passive_safety' => 'json',
        'adas_features' => 'json',
        'safety_rating' => 'integer',
        'ac_features' => 'json',
        'seating_features' => 'json',
        'interior_features' => 'json',
        'exterior_features' => 'json',
        'infotainment_system' => 'json',
        'connectivity' => 'json',
        'audio_system' => 'json',
        'navigation_system' => 'json',
        'fuel_efficiency_city' => 'decimal:2',
        'fuel_efficiency_highway' => 'decimal:2',
        'fuel_efficiency_combined' => 'decimal:2',
        'fuel_tank_capacity' => 'integer',
        'acceleration_0_100' => 'decimal:2',
        'top_speed' => 'integer',
    ];

    // === RELATIONSHIPS ===

    public function usedCar(): BelongsTo
    {
        return $this->belongsTo(UsedCars::class, 'used_car_id');
    }

    // === HELPER METHODS ===

    public function hasFeature($category, $feature)
    {
        $features = $this->{$category};
        if (!$features || !is_array($features)) {
            return false;
        }
        
        return in_array($feature, $features);
    }

    public function getSafetyScore()
    {
        $score = 0;
        
        // Airbags score (max 30 points)
        $airbagCount = is_array($this->airbags) ? count($this->airbags) : 0;
        $score += min($airbagCount * 5, 30);
        
        // Active safety score (max 40 points)
        $activeSafetyCount = is_array($this->active_safety) ? count($this->active_safety) : 0;
        $score += min($activeSafetyCount * 5, 40);
        
        // ADAS features score (max 30 points)
        $adasCount = is_array($this->adas_features) ? count($this->adas_features) : 0;
        $score += min($adasCount * 6, 30);
        
        return min($score, 100); // Cap at 100
    }

    public function getComfortScore()
    {
        $score = 0;
        
        // AC features
        $acCount = is_array($this->ac_features) ? count($this->ac_features) : 0;
        $score += min($acCount * 8, 25);
        
        // Seating features
        $seatingCount = is_array($this->seating_features) ? count($this->seating_features) : 0;
        $score += min($seatingCount * 6, 30);
        
        // Interior features
        $interiorCount = is_array($this->interior_features) ? count($this->interior_features) : 0;
        $score += min($interiorCount * 5, 25);
        
        // Exterior features
        $exteriorCount = is_array($this->exterior_features) ? count($this->exterior_features) : 0;
        $score += min($exteriorCount * 4, 20);
        
        return min($score, 100);
    }

    public function getTechnologyScore()
    {
        $score = 0;
        
        // Infotainment system
        if ($this->infotainment_system && is_array($this->infotainment_system)) {
            $score += min(count($this->infotainment_system) * 8, 35);
        }
        
        // Connectivity
        if ($this->connectivity && is_array($this->connectivity)) {
            $score += min(count($this->connectivity) * 10, 35);
        }
        
        // Navigation system
        if ($this->navigation_system && is_array($this->navigation_system)) {
            $score += min(count($this->navigation_system) * 6, 30);
        }
        
        return min($score, 100);
    }

    // === COMMON FEATURES LISTS ===

    public static function getAirbagsOptions()
    {
        return [
            'driver_airbag',
            'passenger_airbag',
            'side_airbags',
            'curtain_airbags',
            'knee_airbag',
            'rear_airbags'
        ];
    }

    public static function getActiveSafetyOptions()
    {
        return [
            'abs',
            'ebd',
            'esp',
            'traction_control',
            'hill_start_assist',
            'hill_descent_control',
            'electronic_brake_assist',
            'brake_override_system'
        ];
    }

    public static function getAdasOptions()
    {
        return [
            'lane_departure_warning',
            'lane_keeping_assist',
            'adaptive_cruise_control',
            'collision_warning',
            'automatic_emergency_braking',
            'blind_spot_monitoring',
            'rear_cross_traffic_alert',
            'parking_sensors',
            'rearview_camera',
            '360_degree_camera'
        ];
    }

    public static function getConnectivityOptions()
    {
        return [
            'bluetooth',
            'android_auto',
            'apple_carplay',
            'wifi_hotspot',
            'wireless_charging',
            'usb_ports',
            'aux_input',
            'sd_card_slot'
        ];
    }
}