<?php

declare(strict_types=1);

namespace App\Services\Query\Filters;

use App\Contracts\Query\FilterInterface;
use Illuminate\Database\Eloquent\Builder;

class ExactMatchFilter implements FilterInterface
{
    public function apply(Builder $query, string $field, mixed $value): Builder
    {
        return $query->where($field, $value);
    }

    public function supports(string $field, mixed $value): bool
    {
        return !is_array($value);
    }
}
