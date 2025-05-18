<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Role extends Model
{
    protected $fillable = ['role', 'abilities'];
    protected $casts = [
        'abilities' => 'array',
    ];
    public function users()
    {
        return $this->belongsToMany(User::class);
    }
}
