<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Traits\Approvable;

class Blog extends Model
{
    use Approvable;
    protected $fillable = [
        'user_id',
        'car_id',
        'title',
        'slug',
        'cover_image',
        'expo_image',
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

    // ===== APPROVABLE TRAIT IMPLEMENTATIONS =====

    protected function getApprovableData(): array
    {
        return [
            'title' => $this->title,
            'slug' => $this->slug,
            'type' => $this->type,
            'status' => $this->status,
            'featured' => $this->featured,
            'author_name' => $this->author_name,
            'car_id' => $this->car_id,
            'car_model' => $this->car?->model,
            'excerpt' => $this->excerpt,
            'external_url' => $this->external_url,
            'seo_title' => $this->seo_title,
            'seo_description' => $this->seo_description,
            'reading_time' => $this->reading_time,
        ];
    }

    protected function getApprovalPriority(): string
    {
        if ($this->featured) {
            return 'high';
        }
        
        if ($this->type === 'review' && $this->car_id) {
            return 'high';
        }
        
        if ($this->type === 'news') {
            return 'normal';
        }
        
        return 'normal';
    }

    protected function getApprovalCategory(): string
    {
        if ($this->wasRecentlyCreated) {
            return 'new_listing';
        }
        
        if ($this->isDirty(['content_blocks', 'title', 'excerpt'])) {
            return 'content_update';
        }
        
        if ($this->isDirty(['featured', 'status'])) {
            return 'status_change';
        }
        
        if ($this->isDirty(['seo_title', 'seo_description', 'seo_keywords'])) {
            return 'seo_update';
        }
        
        return 'general_update';
    }

    protected function getChangesSummary(?array $originalData): array
    {
        if (!$originalData) {
            return ['action' => 'created'];
        }
        
        $changes = [];
        $changedFields = [];
        
        foreach ($this->getDirty() as $field => $newValue) {
            $oldValue = $originalData[$field] ?? null;
            
            if ($oldValue !== $newValue) {
                $changedFields[] = $field;
                $changes['changes'][$field] = [
                    'from' => $oldValue,
                    'to' => $newValue
                ];
            }
        }
        
        $changes['action'] = 'updated';
        $changes['fields_changed'] = $changedFields;
        $changes['change_count'] = count($changedFields);
        
        return $changes;
    }

    protected function getApprovalMetadata(): array
    {
        return [
            'model_type' => 'blog',
            'blog_type' => $this->type,
            'featured' => $this->featured,
            'has_car_relation' => $this->car_id !== null,
            'car_model' => $this->car?->model,
            'author_name' => $this->author_name,
            'reading_time' => $this->reading_time,
            'has_cover_image' => $this->cover_image !== null,
            'has_external_url' => $this->external_url !== null,
            'content_blocks_count' => is_array($this->content_blocks) ? count($this->content_blocks['blocks'] ?? []) : 0,
        ];
    }

    protected function hasPendingApprovalStatus(): bool
    {
        return in_array('status', $this->fillable) && 
               in_array($this->status, ['draft', 'pending_approval', 'published', 'archived']);
    }
}