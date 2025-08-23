<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CarVarientColors extends Model
{
    protected $fillable = [
        'variant_id',
        'color_code',
    ];

    protected $casts = [
        'color_code' => 'array',
    ];

    public function CarVarient()
    {
        return $this->belongsTo(CarVarient::class, 'variant_id');
    }

    public function images()
    {
        return $this->hasMany(Images::class, 'color_id', 'id');
    }
}
