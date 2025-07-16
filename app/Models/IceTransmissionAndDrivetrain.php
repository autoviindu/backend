<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

use Illuminate\Database\Eloquent\Factories\HasFactory;

class IceTransmissionAndDrivetrain extends Model
{
    use HasFactory;

    protected $fillable = [
        'variant_id',
        'transmission_type',
        'number_of_gears',
        'drivetrain_type',
        'steering_type',
    ];

    public function CarVarient()
    {
        return $this->belongsTo(CarVarient::class, 'variant_id');
    }
}
