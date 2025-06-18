<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CarChassisSpec extends Model
{
    protected $fillable = [
        'car_id',
        'front_suspension',
        'rear_suspension',
        'front_brake_type',
        'rear_brake_type',
        'tyre_size',
        'wheel_type',
        'spare_tyre',
    ];

    public function car()
    {
        return $this->belongsTo(NewCars::class, 'car_id');
    }
}
