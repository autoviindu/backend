<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class IceWarrantyAndAssistance extends Model
{
    use HasFactory;

    protected $fillable = [
        'variant_id',
        'standard_vehicle_warranty',
        'roadside_assistance',
    ];

    public function car()
    {
        return $this->belongsTo(NewCars::class, 'variant_id');
    }
}