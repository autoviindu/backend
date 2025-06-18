<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class IceEngineAndPerformance extends Model
{
    use HasFactory;

    protected $fillable = [
        'car_id',
        'engine_type',
        'displacement_cc',
        'max_power',
        'max_torque',
        'fuel_system',
        'drive_modes',
    ];

    public function car()
    {
        return $this->belongsTo(NewCars::class, 'car_id');
    }
}
