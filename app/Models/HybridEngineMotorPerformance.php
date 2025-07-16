<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class HybridEngineMotorPerformance extends Model
{
    use HasFactory;

    protected $fillable = [
        'variant_id',
        'engine_type',
        'engine_displacement_cc',
        'max_engine_power',
        'max_engine_torque',
        'electric_motor_type',
        'max_motor_power',
        'max_motor_torque',
        'combined_output',
        'drive_type',
        'acceleration_0_100_kmh',
        'drive_modes',
        'hybrid_vehicle_type',
    ];

    public function CarVarient()
    {
        return $this->belongsTo(CarVarient::class, 'variant_id');
    }
}

