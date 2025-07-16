<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class AdasFeature extends Model
{
    use HasFactory;

    protected $fillable = [
        'variant_id',
        'lane_departure_warning',
        'adaptive_cruise_control',
        'forward_collision_warning',
    ];

    public function carVariant()
    {
        return $this->belongsTo(CarVarient::class, 'variant_id');
    }
}

