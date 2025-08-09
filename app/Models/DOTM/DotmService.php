<?php

namespace App\Models\DOTM;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;

class DotmService extends Model
{
    use HasFactory;

    protected $table = 'dotm_services';

    protected $fillable = [
        'category_id',
        'name',
        'slug',
        'description',
        'detailed_description',
        'required_documents',
        'processing_time_days',
        'government_fee',
        'service_fee',
        'total_estimated_cost',
        'prerequisites',
        'important_notes',
        'is_active',
        'popularity_score',
        'difficulty_level',
        'requires_physical_visit',
        'can_be_expedited',
        'sort_order',
        'meta_data',
    ];

    protected $casts = [
        'required_documents' => 'array',
        'meta_data' => 'array',
        'is_active' => 'boolean',
        'requires_physical_visit' => 'boolean',
        'can_be_expedited' => 'boolean',
        'processing_time_days' => 'integer',
        'government_fee' => 'decimal:2',
        'service_fee' => 'decimal:2',
        'total_estimated_cost' => 'decimal:2',
        'popularity_score' => 'integer',
        'sort_order' => 'integer',
    ];

    /**
     * Get the category that owns the service.
     */
    public function category()
    {
        return $this->belongsTo(DotmServiceCategory::class, 'category_id');
    }

    /**
     * Get the service requests for this service.
     */
    public function requests()
    {
        return $this->hasMany(DotmServiceRequest::class, 'service_id');
    }

    /**
     * Get the FAQs for this service.
     * TODO: Create DotmFaq model
     */
    // public function faqs()
    // {
    //     return $this->hasMany(DotmFaq::class, 'service_id');
    // }

    /**
     * Get analytics for this service.
     * TODO: Create DotmServiceAnalytic model
     */
    // public function analytics()
    // {
    //     return $this->hasMany(DotmServiceAnalytic::class, 'service_id');
    // }

    /**
     * Scope to get only active services.
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope to order by popularity.
     */
    public function scopePopular($query)
    {
        return $query->orderBy('popularity_score', 'desc');
    }

    /**
     * Scope to filter by difficulty level.
     */
    public function scopeByDifficulty($query, $difficulty)
    {
        return $query->where('difficulty_level', $difficulty);
    }

    /**
     * Scope to filter by category.
     */
    public function scopeByCategory($query, $categoryId)
    {
        return $query->where('category_id', $categoryId);
    }

    /**
     * Scope for search functionality.
     */
    public function scopeSearch($query, $term)
    {
        return $query->where(function (Builder $query) use ($term) {
            $query->where('name', 'like', "%{$term}%")
                  ->orWhere('description', 'like', "%{$term}%")
                  ->orWhere('detailed_description', 'like', "%{$term}%");
        });
    }

    /**
     * Get the route key for the model.
     */
    public function getRouteKeyName()
    {
        return 'slug';
    }

    /**
     * Get the formatted price for display.
     */
    public function getFormattedPriceAttribute()
    {
        return 'NPR ' . number_format($this->total_estimated_cost, 2);
    }

    /**
     * Get the estimated completion date from now.
     */
    public function getEstimatedCompletionDateAttribute()
    {
        return now()->addDays($this->processing_time_days)->format('M j, Y');
    }

    /**
     * Check if service can be expedited.
     */
    public function isExpeditable()
    {
        return $this->can_be_expedited;
    }

    /**
     * Get expedited processing time.
     */
    public function getExpeditedProcessingTime()
    {
        return $this->can_be_expedited ? ceil($this->processing_time_days * 0.5) : $this->processing_time_days;
    }
}