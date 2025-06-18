<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class AdasFeature extends Model
{
    use HasFactory;

    protected $fillable = [
        'car_id',
        'lane_departure_warning',
        'adaptive_cruise_control',
        'forward_collision_warning',
    ];

    public function car()
    {
        return $this->belongsTo(NewCars::class, 'car_id');
    }
}

