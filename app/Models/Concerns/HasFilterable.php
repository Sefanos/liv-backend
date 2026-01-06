<?php

declare(strict_types=1);

namespace App\Models\Concerns;

trait HasFilterable
{
    /**
     * Return an array mapping field => [FilterClass, ...]
     * Example: ['name' => [\App\Services\Query\Filters\LikeFilter::class]]
     *
     * @return array<string, array<string>>
     */
    public static function getFilterableFields(): array
    {
        return [];
    }
}
