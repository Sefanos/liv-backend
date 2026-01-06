<?php

declare(strict_types=1);

namespace App\Contracts\Crud;

use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Model;

interface CrudServiceInterface
{
    public function index(array $params = []): LengthAwarePaginator;

    public function show(int|string $id): Model;

    public function store(array $data): Model;

    public function update(int|string $id, array $data): Model;

    public function delete(int|string $id): bool;
}
