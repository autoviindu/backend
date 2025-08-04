<?php

namespace App\Repositories;

use App\Contracts\RepositoryInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\ModelNotFoundException;

abstract class BaseRepository implements RepositoryInterface
{
    protected Model $model;
    protected Builder $query;

    public function __construct(Model $model)
    {
        $this->model = $model;
        $this->resetQuery();
    }

    /**
     * Reset the query builder
     */
    protected function resetQuery(): void
    {
        $this->query = $this->model->newQuery();
    }

    /**
     * Get all records
     */
    public function all(array $columns = ['*']): Collection
    {
        $result = $this->query->get($columns);
        $this->resetQuery();
        return $result;
    }

    /**
     * Find a record by ID
     */
    public function find(int $id, array $columns = ['*']): ?Model
    {
        $result = $this->query->find($id, $columns);
        $this->resetQuery();
        return $result;
    }

    /**
     * Find a record by ID or fail
     */
    public function findOrFail(int $id, array $columns = ['*']): Model
    {
        try {
            $result = $this->query->findOrFail($id, $columns);
            $this->resetQuery();
            return $result;
        } catch (ModelNotFoundException $e) {
            $this->resetQuery();
            throw $e;
        }
    }

    /**
     * Find records by criteria
     */
    public function findBy(array $criteria, array $columns = ['*']): Collection
    {
        foreach ($criteria as $key => $value) {
            $this->query->where($key, $value);
        }
        
        $result = $this->query->get($columns);
        $this->resetQuery();
        return $result;
    }

    /**
     * Find one record by criteria
     */
    public function findOneBy(array $criteria, array $columns = ['*']): ?Model
    {
        foreach ($criteria as $key => $value) {
            $this->query->where($key, $value);
        }
        
        $result = $this->query->first($columns);
        $this->resetQuery();
        return $result;
    }

    /**
     * Create a new record
     */
    public function create(array $data): Model
    {
        return $this->model->create($data);
    }

    /**
     * Update a record
     */
    public function update(int $id, array $data): Model
    {
        $model = $this->findOrFail($id);
        $model->update($data);
        return $model->fresh();
    }

    /**
     * Delete a record
     */
    public function delete(int $id): bool
    {
        $model = $this->findOrFail($id);
        return $model->delete();
    }

    /**
     * Get paginated records
     */
    public function paginate(int $perPage = 15, array $columns = ['*']): LengthAwarePaginator
    {
        $result = $this->query->paginate($perPage, $columns);
        $this->resetQuery();
        return $result;
    }

    /**
     * Get records with relationships
     */
    public function with(array $relations): self
    {
        $this->query->with($relations);
        return $this;
    }

    /**
     * Apply where clause
     */
    public function where(string $column, $operator, $value = null): self
    {
        if ($value === null) {
            $this->query->where($column, $operator);
        } else {
            $this->query->where($column, $operator, $value);
        }
        return $this;
    }

    /**
     * Apply orderBy clause
     */
    public function orderBy(string $column, string $direction = 'asc'): self
    {
        $this->query->orderBy($column, $direction);
        return $this;
    }

    /**
     * Apply limit
     */
    public function limit(int $limit): self
    {
        $this->query->limit($limit);
        return $this;
    }

    /**
     * Get count of records
     */
    public function count(): int
    {
        $result = $this->query->count();
        $this->resetQuery();
        return $result;
    }

    /**
     * Check if record exists
     */
    public function exists(array $criteria): bool
    {
        foreach ($criteria as $key => $value) {
            $this->query->where($key, $value);
        }
        
        $result = $this->query->exists();
        $this->resetQuery();
        return $result;
    }

    /**
     * Apply search functionality
     */
    public function search(string $term, array $columns): self
    {
        $this->query->where(function ($query) use ($term, $columns) {
            foreach ($columns as $column) {
                $query->orWhere($column, 'LIKE', "%{$term}%");
            }
        });
        return $this;
    }

    /**
     * Apply advanced filters
     */
    public function filter(array $filters): self
    {
        foreach ($filters as $filter => $value) {
            if ($value !== null && $value !== '') {
                $this->applyFilter($filter, $value);
            }
        }
        return $this;
    }

    /**
     * Apply individual filter (can be overridden in child classes)
     */
    protected function applyFilter(string $filter, $value): void
    {
        $this->query->where($filter, $value);
    }

    /**
     * Get fresh model instance
     */
    protected function getModel(): Model
    {
        return $this->model->newInstance();
    }
}