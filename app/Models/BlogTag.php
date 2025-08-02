<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BlogTag extends Model
{
    protected $fillable = [
        'name',
        'slug',
        'color',
        'description',
    ];

    protected $casts = [
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * Blogs belonging to this tag (many-to-many)
     */
    public function blogs()
    {
        return $this->belongsToMany(Blog::class, 'blog_tag');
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
    public function scopeWithBlogCount($query)
    {
        return $query->withCount('blogs');
    }
}