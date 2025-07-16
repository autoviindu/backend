<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CarComfortConvenience extends Model
{
    protected $fillable = [
        'variant_id',
        'power_windows_front',
        'power_windows_rear',
        'air_conditioning',
        'remote_central_locking',
        'steering_adjustment',
        'electric_orvm',
        'rear_defogger',
        'cabin_lamps',
        'adjustable_headrests',
        'split_folding_seat_60_40',
    ];

    public function CarVarient()
    {
        return $this->belongsTo(CarVarient::class, 'varient_id');
    }
}
