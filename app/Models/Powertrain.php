<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\NewCars;


class Powertrain extends Model
{

    protected $fillable = ['fuel_type'];
    public function carVarients()
    {
        return $this->hasMany(CarVarient::class, 'powertrain_id');
    }
}
