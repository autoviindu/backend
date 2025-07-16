<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CarChassisSpec extends Model
{
    protected $fillable = [
        'variant_id',
        'front_suspension',
        'rear_suspension',
        'front_brake_type',
        'rear_brake_type',
        'tyre_size',
        'wheel_type',
        'spare_tyre',
    ];

    public function carVariant()
    {
        return $this->belongsTo(CarVarient::class, 'variant_id');
    }
}
