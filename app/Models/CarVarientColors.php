<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CarVarientColors extends Model
{
    protected $fillable = [
        'variant_id',
        'color_code',
    ];

    public function CarVarient()
    {
        return $this->belongsTo(CarVarient::class, 'variant_id');
    }

    public function images()
    {
        return $this->hasMany(CarColorImage::class, 'car_variant_color_id');
    }
}
