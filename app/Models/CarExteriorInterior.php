<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CarExteriorInterior extends Model
{
    protected $fillable = [
        'car_id',
        'headlamps',
        'tail_lamps',
        'interior_color_scheme',
        'fabric_upholstery',
    ];

    public function car()
    {
        return $this->belongsTo(NewCars::class, 'car_id');
    }
}
