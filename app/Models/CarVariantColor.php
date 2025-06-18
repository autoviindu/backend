<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CarVariantColor extends Model
{
    protected $fillable = [
        'car_id',
        'variant_name',
        'body_color_type',
    ];

    public function car()
    {
        return $this->belongsTo(NewCars::class, 'car_id');
    }
}
