<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class ElectricWarrantyService extends Model
{
    use HasFactory;

    protected $fillable = [
        'variant_id',
        'standard_warranty',
        'battery_warranty',
        'roadside_assistance_available',
        'roadside_assistance_duration',
        'free_service_count',
    ];

    public function CarVarient()
    {
        return $this->belongsTo(CarVarient::class, 'variant_id');
    }
}

