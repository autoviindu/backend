<?php


namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CarContent extends Model
{
    protected $fillable = [
        'car_id',
        'type',
        'title',
        'content',
        'video_url',
        'display_order',
    ];

    protected $casts = [
        'content' => 'array',
    ];

    public function car()
    {
        return $this->belongsTo(NewCars::class, 'car_id');
    }
}