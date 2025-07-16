<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CarExteriorInterior extends Model
{
    protected $fillable = [
        'variant_id',
        'headlamps',
        'tail_lamps',
        'interior_color_scheme',
        'fabric_upholstery',
    ];

    public function CarVarient()
    {
        return $this->belongsTo(CarVarient::class, 'varient_id');
    }
}
