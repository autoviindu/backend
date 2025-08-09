<?php

namespace App\Models\DOTM;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DotmServiceCategory extends Model
{
    use HasFactory;

    protected $table = 'dotm_service_categories';

    protected $fillable = [
        'name',
        'slug',
        'description',
        'icon',
        'sort_order',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'sort_order' => 'integer',
    ];

    /**
     * Get the services for this category.
     */
    public function services()
    {
        return $this->hasMany(DotmService::class, 'category_id');
    }

    /**
     * Get active services for this category.
     */
    public function activeServices()
    {
        return $this->hasMany(DotmService::class, 'category_id')
                   ->where('is_active', true)
                   ->orderBy('sort_order')
                   ->orderBy('name');
    }

    /**
     * Scope to get only active categories.
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope to order by sort order and name.
     */
    public function scopeOrdered($query)
    {
        return $query->orderBy('sort_order')->orderBy('name');
    }

    /**
     * Get the route key for the model.
     */
    public function getRouteKeyName()
    {
        return 'slug';
    }
}