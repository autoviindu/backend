<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class NewCarImages extends Model
{
    protected $fillable = ['car_id', 'image_path', 'type'];

    public function car()
    {
        return $this->belongsTo(NewCars::class, 'car_id');
    }
}