<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class ElectricMotorPerformance extends Model
{
    use HasFactory;

    protected $fillable = [
        'car_id',
        'motor_type',
        'max_power',
        'max_torque',
        'acceleration_0_100',
        'drive_type',
        'top_speed',
    ];

    public function car()
    {
        return $this->belongsTo(NewCars::class, 'car_id');
    }
}
