<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\NewCars;

class BodyType extends Model
{
    protected $fillable = ['type'];
    public function cars()
    {
        return $this->hasMany(NewCars::class, 'body_type_id');
    }

    public function usedCars()
    {
        return $this->hasMany(UsedCars::class, 'body_type_id');
    }
}
