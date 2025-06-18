<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CarSafetyFeature extends Model
{
    protected $fillable = [
        'car_id',
        'airbags_count',
        'abs_ebd',
        'rear_parking_sensors',
        'isofix_child_seat_mounts',
        'seat_belt_reminder',
        'central_locking',
        'safety_rating',
    ];

    public function car()
    {
        return $this->belongsTo(NewCars::class, 'car_id');
    }
}
