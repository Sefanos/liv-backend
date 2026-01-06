<?php

declare(strict_types=1);

namespace App\Services\Query;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\Relation;

class QueryBuilder
{
    protected FilterManager $filterManager;

    public function __construct(?FilterManager $filterManager = null)
    {
        $this->filterManager = $filterManager ?? new FilterManager();
    }

    /**
     * Apply params to the base query builder and return the modified builder.
     * Supported params: filters => [field => value], sort => 'field' or ['field' => 'desc'], includes => ['relation']
     */
    public function apply(Builder|Relation $query, array $params = [], string $modelClass = null): Builder|Relation
    {
        // filters
        if (!empty($params['filters']) && is_array($params['filters'])) {
            if ($modelClass) {
                $query = $this->filterManager->apply($query, $modelClass, $params['filters']);
            } else {
                foreach ($params['filters'] as $field => $value) {
                    // naive where if no model config
                    $query->where($field, $value);
                }
            }
        }

        // sorts
        if (!empty($params['sort'])) {
            $sorts = $params['sort'];
            if (is_string($sorts)) {
                $sorts = [$sorts];
            }

            foreach ($sorts as $key => $dir) {
                if (is_int($key)) {
                    $field = $dir;
                    $direction = 'asc';
                } else {
                    $field = $key;
                    $direction = strtolower($dir) === 'desc' ? 'desc' : 'asc';
                }

                $query->orderBy($field, $direction);
            }
        }

        // includes
        if (!empty($params['includes']) && is_array($params['includes'])) {
            $query->with($params['includes']);
        }

        return $query;
    }
}
