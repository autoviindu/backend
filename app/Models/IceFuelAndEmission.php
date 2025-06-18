<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class IceFuelAndEmission extends Model
{
    use HasFactory;

    protected $fillable = [
        'car_id',
        'fuel_type',
        'fuel_tank_capacity',
        'mileage',
        'emission_standard',
    ];

    public function car()
    {
        return $this->belongsTo(NewCars::class, 'car_id');
    }
}

