<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CarColorImage extends Model
{
    protected $fillable = [
        'image_path',
    ];

    public function carColor()
    {
        return $this->belongsTo(CarVarientColors::class, 'car_variant_color_id');
    }
}
