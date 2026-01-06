<?php

declare(strict_types=1);

namespace App\Models\Concerns;

trait HasColumns
{
    /**
     * Return an array of column metadata for UI or introspection.
     * Example: ['id' => ['label' => 'ID', 'type' => 'number']]
     *
     * @return array<string, array>
     */
    public static function getColumns(): array
    {
        return [];
    }
}
