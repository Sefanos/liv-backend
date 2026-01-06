<?php

declare(strict_types=1);

namespace App\Contracts\Query;

use Illuminate\Database\Eloquent\Builder;

interface FilterInterface
{
    /**
     * Apply the filter to the query builder.
     */
    public function apply(Builder $query, string $field, mixed $value): Builder;

    /**
     * Whether this filter supports the given value/operator combination.
     */
    public function supports(string $field, mixed $value): bool;
}
