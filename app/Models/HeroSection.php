<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HeroSection extends Model
{
    protected $fillable = [
        'title',
        'subtitle',
        'cta_text',
        'image_path',
        'image_alt',
        'is_active',
        'display_order',
        'link_type',
        'link_value',
        'gradient_overlay',
        'description',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'gradient_overlay' => 'array',
        'display_order' => 'integer',
    ];

    protected $appends = [
        'image_url',
        'link_url'
    ];

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeOrdered($query)
    {
        return $query->orderBy('display_order', 'asc');
    }

    public function car(): BelongsTo
    {
        return $this->belongsTo(NewCars::class, 'link_value', 'id')
            ->where('link_type', 'car');
    }

    public function getImageUrlAttribute(): string
    {
        return $this->image_path ? asset('storage/' . $this->image_path) : '';
    }

    public function getLinkUrlAttribute(): ?string
    {
        return match($this->link_type) {
            'car' => $this->car ? "/cars/{$this->car->id}" : null,
            'url' => $this->link_value,
            'page' => $this->link_value,
            default => null,
        };
    }
}
