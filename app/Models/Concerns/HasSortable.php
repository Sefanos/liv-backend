<?php

declare(strict_types=1);

namespace App\Models\Concerns;

trait HasSortable
{
    /**
     * Return an array of sortable fields.
     *
     * @return array<int, string>
     */
    public static function getSortableFields(): array
    {
        return [];
    }
}
