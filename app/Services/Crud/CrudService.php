<?php

declare(strict_types=1);

namespace App\Services\Crud;

use App\Contracts\Crud\CrudServiceInterface;
use App\Services\Crud\Traits\ResolvesHooks;
use App\Services\Query\QueryBuilder as CustomQueryBuilder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

abstract class CrudService implements CrudServiceInterface
{
    use ResolvesHooks;

    protected CustomQueryBuilder $queryBuilder;

    public function __construct(?CustomQueryBuilder $queryBuilder = null)
    {
        $this->queryBuilder = $queryBuilder ?? new CustomQueryBuilder();
    }

    // Child must implement these
    abstract protected function model(): string;

    /**
     * Optional: provide a base query (scopes, withs)
     */
    protected function query(): \Illuminate\Database\Eloquent\Builder
    {
        $model = $this->model();
        return $model::query();
    }

    /**
     * Declare hooks as ['store.before' => [HookClass::class, ...], ...]
     */
    protected function hooks(): array
    {
        return [];
    }

    // Public CRUD API
    public function index(array $params = []): LengthAwarePaginator
    {
        $data = $params;
        $this->runHooks('index.before', null, $data);

        $baseQuery = $this->query();
        $builder = $this->queryBuilder->apply($baseQuery, $params, $this->model());
        $result = $builder->paginate($this->perPage ?? 15);

        $this->runHooks('index.after', null, $data);

        return $result;
    }

    public function show(int|string $id): Model
    {
        $data = ['id' => $id];
        $this->runHooks('show.before', null, $data);

        $baseQuery = $this->query();
        $builder = $this->queryBuilder->apply($baseQuery, ['includes' => $this->allowedIncludes ?? []], $this->model());
        $model = $builder->findOrFail($id);

        $this->runHooks('show.after', $model, $data);

        return $model;
    }

    public function store(array $data): Model
    {
        $this->runHooks('store.before', null, $data);

        return DB::transaction(function () use ($data) {
            $modelClass = $this->model();
            /** @var Model $model */
            $model = $modelClass::create($data);

            $this->runHooks('store.after', $model, $data);

            return $model;
        });
    }

    public function update(int|string $id, array $data): Model
    {
        $model = $this->show($id); // show will run show hooks
        $this->runHooks('update.before', $model, $data);

        return DB::transaction(function () use ($model, $data) {
            $model->update($data);
            $model->refresh();

            $this->runHooks('update.after', $model, $data);

            return $model;
        });
    }

    public function delete(int|string $id): bool
    {
        $model = $this->show($id);
        $data = ['id' => $id];
        $this->runHooks('delete.before', $model, $data);

        return DB::transaction(function () use ($model, $data) {
            $result = (bool) $model->delete();
            $this->runHooks('delete.after', $model, $data);
            return $result;
        });
    }
}
