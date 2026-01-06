<?php

declare(strict_types=1);

namespace App\Models\Concerns;

trait HasRelationships
{
    /**
     * Return an array of allowed includes (relationship names).
     *
     * @return array<int, string>
     */
    public static function getAllowedIncludes(): array
    {
        return [];
    }
}
