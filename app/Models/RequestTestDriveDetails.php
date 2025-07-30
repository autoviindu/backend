<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class RequestTestDriveDetails extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'car_id',
        'full_name',
        'email',
        'phone',
        'preferred_date',
        'message',
        'status',
        'address',
        'requestType',  
    ];

    public const STATUS_PENDING = 'pending';
    public const STATUS_APPROVED = 'approved';
    public const STATUS_REJECTED = 'rejected';
    public const STATUS_COMPLETE = 'complete';
    public const STATUS_CANCELLED = 'cancelled';

    public static array $activeStatuses = [
        self::STATUS_PENDING,
        self::STATUS_APPROVED,
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function car()
    {
        return $this->belongsTo(NewCars::class);
    }
}