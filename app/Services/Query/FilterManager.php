<?php

declare(strict_types=1);

namespace App\Services\Query;

use Illuminate\Database\Eloquent\Builder;
use App\Contracts\Query\FilterInterface;

class FilterManager
{
    /**
     * Resolve and apply filters based on model configuration.
     *
     * @param Builder $query
     * @param string $modelClass
     * @param array $filters
     * @return Builder
     */
    public function apply(Builder $query, string $modelClass, array $filters): Builder
    {
        if (!method_exists($modelClass, 'getFilterableFields')) {
            return $query; // nothing to apply
        }

        $map = $modelClass::getFilterableFields();

        foreach ($filters as $field => $value) {
            if (!isset($map[$field])) {
                continue;
            }

            $candidates = (array) $map[$field];

            foreach ($candidates as $filterClass) {
                if (!class_exists($filterClass)) {
                    continue;
                }

                $filter = new $filterClass();
                if (!$filter instanceof FilterInterface) {
                    continue;
                }

                if ($filter->supports($field, $value)) {
                    $query = $filter->apply($query, $field, $value);
                    break; // stop at first matching filter
                }
            }
        }

        return $query;
    }
}
