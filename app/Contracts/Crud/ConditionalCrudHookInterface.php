<?php

declare(strict_types=1);

namespace App\Contracts\Crud;

use Illuminate\Database\Eloquent\Model;
use App\Enums\Crud\CrudPhase;

interface ConditionalCrudHookInterface extends CrudHookInterface
{
    /**
     * Determine if the hook should run for the given context.
     */
    public function shouldRun(?Model $model, array $data, CrudPhase $phase): bool;
}
