<?php

declare(strict_types=1);

namespace App\Services\Query\Filters;

use App\Contracts\Query\FilterInterface;
use Illuminate\Database\Eloquent\Builder;

class DateRangeFilter implements FilterInterface
{
    /**
     * Expect value to be an array with [start, end] or a string 'start,end'
     */
    public function apply(Builder $query, string $field, mixed $value): Builder
    {
        if (is_string($value) && str_contains($value, ',')) {
            [$start, $end] = array_map('trim', explode(',', $value));
        } elseif (is_array($value)) {
            [$start, $end] = $value + [null, null];
        } else {
            $start = $value;
            $end = null;
        }

        if ($start) {
            $query->whereDate($field, '>=', $start);
        }

        if ($end) {
            $query->whereDate($field, '<=', $end);
        }

        return $query;
    }

    public function supports(string $field, mixed $value): bool
    {
        return is_array($value) || (is_string($value) && str_contains($value, ','));
    }
}
