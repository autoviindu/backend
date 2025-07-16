<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Blog extends Model
{
    protected $fillable = [
        'user_id',
        'car_id',
        'title',
        'slug',
        'cover_image',
        'excerpt',
        'content_blocks',
        'external_url',
        'media',
        'meta',
        'type',
        'status',
    ];

    // Cast JSON columns to arrays
    protected $casts = [
        'content_blocks' => 'array',
        'media' => 'array',
        'meta' => 'array',
    ];

    // Relationships

    /**
     * Author (user who posted the blog)
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * The car this blog is related to (optional)
     */
    public function car()
    {
        return $this->belongsTo(NewCars::class, 'car_id');
    }

    /**
     * Categories the blog belongs to (many-to-many)
     */
    public function categories()
    {
        return $this->belongsToMany(Category::class, 'blog_category');
    }
}