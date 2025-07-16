<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class ElectricMotorPerformance extends Model
{
    use HasFactory;

    protected $fillable = [
        'variant_id',
        'motor_type',
        'max_power',
        'max_torque',
        'acceleration_0_100',
        'drive_type',
        'top_speed',
    ];

    public function CarVarient()
    {
        return $this->belongsTo(CarVarient::class, 'variant_id');
    }
}
