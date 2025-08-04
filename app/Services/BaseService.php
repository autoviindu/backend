<?php

namespace App\Services;

use App\Contracts\RepositoryInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;

abstract class BaseService
{
    protected RepositoryInterface $repository;
    protected string $cachePrefix = '';
    protected int $cacheTime = 3600; // 1 hour default

    public function __construct(RepositoryInterface $repository)
    {
        $this->repository = $repository;
        $this->cachePrefix = strtolower(class_basename(static::class));
    }

    /**
     * Get all records with optional caching
     */
    public function getAll(bool $useCache = true): Collection
    {
        if (!$useCache) {
            return $this->repository->all();
        }

        return Cache::remember(
            "{$this->cachePrefix}.all",
            $this->cacheTime,
            fn() => $this->repository->all()
        );
    }

    /**
     * Find record by ID with optional caching
     */
    public function findById(int $id, bool $useCache = true): ?Model
    {
        if (!$useCache) {
            return $this->repository->find($id);
        }

        return Cache::remember(
            "{$this->cachePrefix}.{$id}",
            $this->cacheTime,
            fn() => $this->repository->find($id)
        );
    }

    /**
     * Create new record with cache invalidation
     */
    public function create(array $data): Model
    {
        try {
            DB::beginTransaction();
            
            $model = $this->repository->create($data);
            
            // Perform additional operations if needed
            $this->afterCreate($model, $data);
            
            DB::commit();
            
            // Clear relevant cache
            $this->clearCache();
            
            Log::info("Created {$this->cachePrefix}", [
                'id' => $model->id,
                'data' => $data
            ]);
            
            return $model;
            
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error("Failed to create {$this->cachePrefix}", [
                'error' => $e->getMessage(),
                'data' => $data
            ]);
            throw $e;
        }
    }

    /**
     * Update record with cache invalidation
     */
    public function update(int $id, array $data): Model
    {
        try {
            DB::beginTransaction();
            
            $model = $this->repository->update($id, $data);
            
            // Perform additional operations if needed
            $this->afterUpdate($model, $data);
            
            DB::commit();
            
            // Clear relevant cache
            $this->clearCache($id);
            
            Log::info("Updated {$this->cachePrefix}", [
                'id' => $id,
                'data' => $data
            ]);
            
            return $model;
            
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error("Failed to update {$this->cachePrefix}", [
                'id' => $id,
                'error' => $e->getMessage(),
                'data' => $data
            ]);
            throw $e;
        }
    }

    /**
     * Delete record with cache invalidation
     */
    public function delete(int $id): bool
    {
        try {
            DB::beginTransaction();
            
            // Perform pre-delete operations if needed
            $this->beforeDelete($id);
            
            $result = $this->repository->delete($id);
            
            DB::commit();
            
            // Clear relevant cache
            $this->clearCache($id);
            
            Log::info("Deleted {$this->cachePrefix}", ['id' => $id]);
            
            return $result;
            
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error("Failed to delete {$this->cachePrefix}", [
                'id' => $id,
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }

    /**
     * Get paginated records
     */
    public function getPaginated(int $perPage = 15, array $filters = []): LengthAwarePaginator
    {
        return $this->repository
            ->filter($filters)
            ->paginate($perPage);
    }

    /**
     * Search records
     */
    public function search(string $term, array $columns, int $perPage = 15): LengthAwarePaginator
    {
        return $this->repository
            ->search($term, $columns)
            ->paginate($perPage);
    }

    /**
     * Bulk operations
     */
    public function bulkAction(string $action, array $ids): bool
    {
        try {
            DB::beginTransaction();
            
            switch ($action) {
                case 'delete':
                    foreach ($ids as $id) {
                        $this->repository->delete($id);
                    }
                    break;
                    
                default:
                    $this->performBulkAction($action, $ids);
                    break;
            }
            
            DB::commit();
            
            // Clear cache
            $this->clearCache();
            
            Log::info("Bulk {$action} performed on {$this->cachePrefix}", [
                'ids' => $ids,
                'count' => count($ids)
            ]);
            
            return true;
            
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error("Bulk {$action} failed on {$this->cachePrefix}", [
                'ids' => $ids,
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }

    /**
     * Clear cache for this service
     */
    protected function clearCache(?int $id = null): void
    {
        if ($id) {
            Cache::forget("{$this->cachePrefix}.{$id}");
        }
        
        Cache::forget("{$this->cachePrefix}.all");
        
        // Clear additional cache keys if needed
        $this->clearAdditionalCache($id);
    }

    /**
     * Hook methods for extending functionality
     */
    protected function afterCreate(Model $model, array $data): void
    {
        // Override in child classes if needed
    }

    protected function afterUpdate(Model $model, array $data): void
    {
        // Override in child classes if needed
    }

    protected function beforeDelete(int $id): void
    {
        // Override in child classes if needed
    }

    protected function performBulkAction(string $action, array $ids): void
    {
        // Override in child classes if needed
        throw new \InvalidArgumentException("Bulk action '{$action}' not supported");
    }

    protected function clearAdditionalCache(?int $id = null): void
    {
        // Override in child classes if needed
    }

    /**
     * Get repository instance
     */
    public function getRepository(): RepositoryInterface
    {
        return $this->repository;
    }
}