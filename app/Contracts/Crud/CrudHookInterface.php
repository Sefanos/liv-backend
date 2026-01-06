<?php

declare(strict_types=1);

namespace App\Contracts\Crud;

use Illuminate\Database\Eloquent\Model;
use App\Enums\Crud\CrudPhase;

interface CrudHookInterface
{
    /**
     * Handle the hook.
     *
     * @param Model|null $model The current model instance or null for index/store
     * @param array $data The input data
     * @param CrudPhase $phase BEFORE or AFTER
     * @return void
     */
    public function handle(?Model $model, array &$data, CrudPhase $phase): void;
}
