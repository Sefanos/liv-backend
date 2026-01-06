<?php

declare(strict_types=1);

namespace App\Services\Query\Filters;

use App\Contracts\Query\FilterInterface;
use Illuminate\Database\Eloquent\Builder;

class InFilter implements FilterInterface
{
    public function apply(Builder $query, string $field, mixed $value): Builder
    {
        $values = is_array($value) ? $value : explode(',', (string) $value);
        return $query->whereIn($field, $values);
    }

    public function supports(string $field, mixed $value): bool
    {
        return is_array($value) || (is_string($value) && str_contains($value, ','));
    }
}
