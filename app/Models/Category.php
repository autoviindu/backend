<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Category extends Model
{
    protected $fillable = [
        'name',
        'slug',
        'description',
        'color',
        'icon',
        'sort_order',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'sort_order' => 'integer',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * Blogs belonging to this category (many-to-many)
     */
    public function blogs()
    {
        return $this->belongsToMany(Blog::class, 'blog_category');
    }

    /**
     * Published blogs in this category
     */
    public function publishedBlogs()
    {
        return $this->blogs()->published();
    }

    // Mutators
    public function setNameAttribute($value)
    {
        $this->attributes['name'] = $value;
        if (empty($this->attributes['slug'])) {
            $this->attributes['slug'] = \Str::slug($value);
        }
    }

    // Scopes
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeWithBlogCount($query)
    {
        return $query->withCount([
            'blogs',
            'blogs as published_blogs_count' => function ($query) {
                $query->where('status', 'published')->whereNotNull('published_at');
            }
        ]);
    }

    public function scopeOrdered($query)
    {
        return $query->orderBy('sort_order')->orderBy('name');
    }
}