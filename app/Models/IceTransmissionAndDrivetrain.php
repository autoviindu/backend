<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

use Illuminate\Database\Eloquent\Factories\HasFactory;

class IceTransmissionAndDrivetrain extends Model
{
    use HasFactory;

    protected $fillable = [
        'car_id',
        'transmission_type',
        'number_of_gears',
        'drivetrain_type',
        'steering_type',
    ];

    public function car()
    {
        return $this->belongsTo(NewCars::class, 'car_id');
    }
}
