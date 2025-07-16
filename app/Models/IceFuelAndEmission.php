<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class IceFuelAndEmission extends Model
{
    use HasFactory;

    protected $fillable = [
        'variant_id',
        'fuel_type',
        'fuel_tank_capacity',
        'mileage',
        'emission_standard',
    ];

    public function CarVarient()
    {
        return $this->belongsTo(CarVarient::class, 'variant_id');
    }
}

