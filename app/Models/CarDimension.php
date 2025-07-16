<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CarDimension extends Model
{
    protected $fillable = [
        'variant_id',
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

    public function CarVarient()
    {
        return $this->belongsTo(CarVarient::class);
    }
}
