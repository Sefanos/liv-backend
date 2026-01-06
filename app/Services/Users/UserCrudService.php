<?php

declare(strict_types=1);

namespace App\Services\Users;

use App\Services\Crud\CrudService;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

class UserCrudService extends CrudService
{
    protected function model(): string
    {
        return User::class;
    }

    protected function query(): Builder
    {
        return User::query()->with(['profile', 'roles']);
    }

    protected function hooks(): array
    {
        return [
            'store.before' => [\App\Services\Users\Hooks\HashPasswordHook::class],
        ];
    }
}
