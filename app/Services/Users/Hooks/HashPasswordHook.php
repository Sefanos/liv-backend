<?php

declare(strict_types=1);

namespace App\Services\Users\Hooks;

use App\Contracts\Crud\CrudHookInterface;
use Illuminate\Database\Eloquent\Model;
use App\Enums\Crud\CrudPhase;
use Illuminate\Support\Facades\Hash;

class HashPasswordHook implements CrudHookInterface
{
    public function handle(?Model $model, array &$data, CrudPhase $phase): void
    {
        if ($phase->value === CrudPhase::BEFORE->value && isset($data['password'])) {
            $data['password'] = Hash::make($data['password']);
        }
    }
}
