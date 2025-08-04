<?php

namespace App\Services;

use App\Models\HeroSection;
use App\Repositories\HeroSectionRepository;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class HeroSectionService extends BaseService
{
    protected string $cachePrefix = 'hero_sections';
    protected int $cacheTime = 1800; // 30 minutes

    public function __construct(HeroSectionRepository $repository)
    {
        $this->repository = $repository;
    }

    /**
     * Get hero sections with caching
     */
    public function getHeroSections(bool $activeOnly = true): Collection
    {
        $cacheKey = $this->cachePrefix . '.list.' . ($activeOnly ? 'active' : 'all');

        return Cache::remember($cacheKey, $this->cacheTime, function () use ($activeOnly) {
            if ($activeOnly) {
                return $this->repository->getActiveHeroSections();
            }
            
            return $this->repository->all();
        });
    }

    /**
     * Get hero section by ID with caching
     */
    public function getHeroSectionById(int $id): ?Model
    {
        $cacheKey = $this->cachePrefix . '.item.' . $id;

        return Cache::remember($cacheKey, $this->cacheTime, function () use ($id) {
            return $this->repository->find($id);
        });
    }

    /**
     * Get active hero sections for homepage
     */
    public function getActiveHeroSectionsForHomepage(): Collection
    {
        $cacheKey = $this->cachePrefix . '.homepage';

        return Cache::remember($cacheKey, $this->cacheTime, function () {
            return $this->repository->getActiveHeroSections();
        });
    }

    /**
     * Clear hero sections cache
     */
    public function clearCache(?int $id = null): void
    {
        $tags = [
            $this->cachePrefix . '.list.active',
            $this->cachePrefix . '.list.all',
            $this->cachePrefix . '.homepage'
        ];

        foreach ($tags as $tag) {
            Cache::forget($tag);
        }

        // Clear specific item cache if ID provided
        if ($id) {
            Cache::forget($this->cachePrefix . '.item.' . $id);
        } else {
            // Clear all individual item caches (this is a simple approach)
            // In production, you might want to use cache tags for more efficient clearing
            for ($i = 1; $i <= 100; $i++) {
                Cache::forget($this->cachePrefix . '.item.' . $i);
            }
        }
    }

    /**
     * After create hook - clear cache
     */
    protected function afterCreate(Model $model, array $data): void
    {
        $this->clearCache();
    }

    /**
     * After update hook - clear cache
     */
    protected function afterUpdate(Model $model, array $data): void
    {
        $this->clearCache();
    }

    /**
     * After delete hook - clear cache
     */
    protected function afterDelete(Model $model): void
    {
        $this->clearCache();
    }
}