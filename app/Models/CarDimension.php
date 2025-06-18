<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CarDimension extends Model
{
    protected $fillable = [
        'car_id',
        'overall_length',
        'overall_width',
        'overall_height',
        'wheelbase',
        'ground_clearance',
        'boot_space',
        'seating_capacity',
        'kerb_weight',
        'turning_radius',
        'gross_vehicle_weight',
    ];

    public function car()
    {
        return $this->belongsTo(NewCars::class);
    }
}
