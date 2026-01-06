<?php

declare(strict_types=1);

namespace App\Models\Concerns;

trait HasCaching
{
    /**
     * Return cache ttl seconds or null to disable caching for the model.
     *
     * @return int|null
     */
    public static function cacheTtl(): ?int
    {
        return null; // override in model
    }

    /**
     * Return cache key prefix for the model.
     */
    public static function cacheKeyPrefix(): string
    {
        return (new static())->getTable();
    }
}
