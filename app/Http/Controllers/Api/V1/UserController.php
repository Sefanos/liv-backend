<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Services\Users\UserCrudService;
use App\Http\Controllers\Api\CrudController;

class UserController extends CrudController
{
    public function __construct(UserCrudService $service)
    {
        $this->service = $service;
    }
}
