<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;


class NewCars extends Model
{
    protected $fillable = [
        'brand_id', // Foreign key to brands table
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
        'is_featured',
        'status',
    ];


    public function bodyType()
    {
        return $this->belongsTo(BodyType::class, 'body_type_id');
    }

    public function brand()
    {
        return $this->belongsTo(Brand::class, 'brand_id');
    }

    // Keep the old method for backward compatibility during migration
    public function brandRelation()
    {
        return $this->brand();
    }
    public function carVarients()
    {
        return $this->hasMany(CarVarient::class, 'car_id');
    }

    public function images()
    {
        return $this->hasMany(Images::class, 'car_id', 'id');
    }

    public function primaryImages()
    {
        return $this->hasMany(Images::class, 'car_id', 'id')
            ->where('is_primary', true);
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

    public function carContents()
    {
        return $this->hasMany(CarContent::class, 'car_id');
    }

    public function primaryImage() {
        return $this->hasOne(Images::class, 'car_id')->where('is_primary', 1);
    }


}
