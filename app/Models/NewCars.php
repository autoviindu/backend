<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;


class NewCars extends Model
{
    protected $fillable = [
        'brand',
        'model',
        'slug',
        'price',
        'body_type_id',
        'car_type',
        'manufacture_year',
        'manufacture_company',
        'descriptions',
        'warranty_period',
        'payment_mode',
        'brochure',
        'is_upcoming',
        'launch_date',
        'popularity_score',
        'is_featured', // Assuming you want to add a featured flag
    ];


    public function bodyType()
    {
        return $this->belongsTo(BodyType::class, 'body_type_id');
    }
    public function carVarients()
    {
        return $this->hasMany(CarVarient::class, 'car_id');
    }

    public function images()
    {
        return $this->hasMany(NewCarImages::class, 'car_id');
    }

    public function IceWarrantyAndAssistance()
    {
        return $this->hasOne(IceWarrantyAndAssistance::class, 'car_id');
    }
    public function HybridWarrantyService()
    {
        return $this->hasOne(HybridWarrantyService::class, 'car_id');
    }
    public function ElectricWarrantyService()
    {
        return $this->hasOne(ElectricWarrantyService::class, 'car_id');
    }

    public function blogs()
    {
        return $this->hasMany(Blog::class, 'car_id');
    }


}
