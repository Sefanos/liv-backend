<?php

declare(strict_types=1);

namespace App\Services\Users\Hooks;

use App\Contracts\Crud\ConditionalCrudHookInterface;
use Illuminate\Database\Eloquent\Model;
use App\Enums\Crud\CrudPhase;

class ConditionalForceHook implements ConditionalCrudHookInterface
{
    public function shouldRun(?Model $model, array $data, CrudPhase $phase): bool
    {
        return isset($data['force']) && (bool) $data['force'] === true;
    }

    public function handle(?Model $model, array &$data, CrudPhase $phase): void
    {
        // Example action: record forced operation time
        $data['forced_at'] = now()->toDateTimeString();
    }
}
