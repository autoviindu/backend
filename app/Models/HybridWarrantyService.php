<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class HybridWarrantyService extends Model
{
    use HasFactory;

    protected $fillable = [
        'variant_id',
        'vehicle_warranty',
        'battery_warranty',
        'charging_system_warranty',
    ];

    public function CarVarient()
    {
        return $this->belongsTo(CarVarient::class, 'variant_id');
    }
}

