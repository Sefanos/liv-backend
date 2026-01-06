<?php

namespace App\Traits;

use Illuminate\Pagination\LengthAwarePaginator;
use Spatie\QueryBuilder\QueryBuilder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\ModelNotFoundException;

trait CrudTrait
{
    /**
     * Retrieve all records with pagination, filters, sorts, and includes.
     *
     * @param array $params Query parameters (filters, sorts, includes)
     * @return LengthAwarePaginator
     */
    protected function performIndex(array $params = []): LengthAwarePaginator
    {
        // Prefer a custom QueryBuilder if the service provides one (injected)
        $baseQuery = method_exists($this, 'query') ? $this->query() : $this->modelClass::query();

        if (property_exists($this, 'queryBuilder') && $this->queryBuilder && method_exists($this->queryBuilder, 'apply')) {
            $builder = $this->queryBuilder->apply($baseQuery, $params, $this->modelClass);
            return $builder->paginate($this->perPage);
        }

        // Fallback to Spatie QueryBuilder
        $query = QueryBuilder::for($baseQuery)
            ->allowedFilters($this->allowedFilters)
            ->allowedIncludes($this->allowedIncludes)
            ->allowedSorts($this->allowedSorts);

        return $query->paginate($this->perPage);
    }

    /**
     * Retrieve a single record by ID.
     *
     * @param int|string $id
     * @return Model
     * @throws ModelNotFoundException
     */
    protected function performShow($id): Model
    {
        $baseQuery = method_exists($this, 'query') ? $this->query() : $this->modelClass::query();

        if (property_exists($this, 'queryBuilder') && $this->queryBuilder && method_exists($this->queryBuilder, 'apply')) {
            // Only apply includes/sorts/filters relevant for a single record
            $builder = $this->queryBuilder->apply($baseQuery, $params = ['includes' => $this->allowedIncludes], $this->modelClass);
            return $builder->findOrFail($id);
        }

        $query = QueryBuilder::for($baseQuery)
            ->allowedIncludes($this->allowedIncludes);

        return $query->findOrFail($id);
    }

    /**
     * Create a new record.
     *
     * @param array $data
     * @return Model
     */
    protected function performCreate(array $data): Model
    {
        return $this->modelClass::create($data);
    }

    /**
     * Update an existing record.
     *
     * @param Model $model
     * @param array $data
     * @return Model
     */
    protected function performUpdate(Model $model, array $data): Model
    {
        $model->update($data);
        return $model->fresh();
    }

    /**
     * Delete a record.
     *
     * @param Model $model
     * @return bool
     */
    protected function performDelete(Model $model): bool
    {
        return (bool) $model->delete();
    }
}
