<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Category extends Model
{
    protected $fillable = [
        'name',
        'slug',
        'description',
    ];

    /**
     * Blogs belonging to this category (many-to-many)
     */
    public function blogs()
    {
        return $this->belongsToMany(Blog::class, 'blog_category');
    }
}