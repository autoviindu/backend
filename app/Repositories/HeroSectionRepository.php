<?php

namespace App\Repositories;

use App\Models\HeroSection;
use Illuminate\Database\Eloquent\Collection;

class HeroSectionRepository extends BaseRepository
{
    public function __construct(HeroSection $model)
    {
        $this->model = $model;
        parent::__construct();
    }

    /**
     * Get active hero sections ordered by display_order
     */
    public function getActiveHeroSections(): Collection
    {
        return $this->model
            ->where('is_active', true)
            ->orderBy('display_order')
            ->orderBy('created_at', 'desc')
            ->get();
    }

    /**
     * Get hero sections by status
     */
    public function getByStatus(bool $isActive): Collection
    {
        return $this->model
            ->where('is_active', $isActive)
            ->orderBy('display_order')
            ->orderBy('created_at', 'desc')
            ->get();
    }

    /**
     * Get hero sections with specific order
     */
    public function getOrdered(): Collection
    {
        return $this->model
            ->orderBy('display_order')
            ->orderBy('created_at', 'desc')
            ->get();
    }

    /**
     * Update display order for multiple hero sections
     */
    public function updateDisplayOrder(array $orderData): bool
    {
        try {
            foreach ($orderData as $item) {
                $this->model
                    ->where('id', $item['id'])
                    ->update(['display_order' => $item['order']]);
            }
            return true;
        } catch (\Exception $e) {
            return false;
        }
    }

    /**
     * Get next display order
     */
    public function getNextDisplayOrder(): int
    {
        $lastOrder = $this->model->max('display_order');
        return $lastOrder ? $lastOrder + 1 : 1;
    }

    /**
     * Bulk update status
     */
    public function bulkUpdateStatus(array $ids, bool $status): int
    {
        return $this->model->whereIn('id', $ids)->update(['is_active' => $status]);
    }
}