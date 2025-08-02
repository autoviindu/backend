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
        'published_at',
        'featured',
        'view_count',
        'author_name',
        'seo_title',
        'seo_description',
        'seo_keywords',
        'reading_time',
        'sort_order',
    ];

    // Cast JSON columns to arrays
    protected $casts = [
        'content_blocks' => 'array',
        'media' => 'array',
        'meta' => 'array',
        'published_at' => 'datetime',
        'featured' => 'boolean',
        'view_count' => 'integer',
        'reading_time' => 'integer',
        'sort_order' => 'integer',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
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

    /**
     * Tags the blog belongs to (many-to-many)
     */
    public function tags()
    {
        return $this->belongsToMany(BlogTag::class, 'blog_tag');
    }

    // Scopes
    public function scopePublished($query)
    {
        return $query->where('status', 'published')->whereNotNull('published_at');
    }

    public function scopeFeatured($query)
    {
        return $query->where('featured', true);
    }

    public function scopeByType($query, $type)
    {
        return $query->where('type', $type);
    }

    // Mutators
    public function setTitleAttribute($value)
    {
        $this->attributes['title'] = $value;
        if (empty($this->attributes['slug'])) {
            $this->attributes['slug'] = \Str::slug($value);
        }
    }

    // Accessors
    public function getImageUrlAttribute()
    {
        return $this->cover_image ? url('storage/' . $this->cover_image) : null;
    }

    public function getExcerptOrContentAttribute()
    {
        if (!empty($this->excerpt)) {
            return $this->excerpt;
        }
        
        // Extract text from content_blocks
        if (is_array($this->content_blocks) && !empty($this->content_blocks['blocks'])) {
            $text = '';
            foreach ($this->content_blocks['blocks'] as $block) {
                if ($block['type'] === 'paragraph' && !empty($block['data']['text'])) {
                    $text .= strip_tags($block['data']['text']) . ' ';
                }
            }
            return \Str::limit(trim($text), 160);
        }
        
        return '';
    }
}