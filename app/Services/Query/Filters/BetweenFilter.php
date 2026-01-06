<?php

declare(strict_types=1);

namespace App\Services\Query\Filters;

use App\Contracts\Query\FilterInterface;
use Illuminate\Database\Eloquent\Builder;

class BetweenFilter implements FilterInterface
{
    public function apply(Builder $query, string $field, mixed $value): Builder
    {
        if (is_string($value) && str_contains($value, ',')) {
            [$start, $end] = array_map('trim', explode(',', $value));
        } elseif (is_array($value)) {
            [$start, $end] = $value + [null, null];
        } else {
            return $query;
        }

        if ($start !== null && $end !== null) {
            return $query->whereBetween($field, [$start, $end]);
        }

        if ($start !== null) {
            return $query->where($field, '>=', $start);
        }

        if ($end !== null) {
            return $query->where($field, '<=', $end);
        }

        return $query;
    }

    public function supports(string $field, mixed $value): bool
    {
        return is_array($value) || (is_string($value) && str_contains($value, ','));
    }
}
