<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CarTechnologyInfotainment extends Model
{
    protected $fillable = [
        'car_id',
        'touchscreen_display_size',
        'audio_system_speakers',
        'bluetooth_usb_aux',
        'android_auto_apple_carplay',
        'digital_instrument_cluster',
    ];

    public function car()
    {
        return $this->belongsTo(NewCars::class, 'car_id');
    }
}
