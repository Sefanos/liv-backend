<?php

declare(strict_types=1);

namespace App\Enums\Crud;

enum CrudAction: string
{
    case INDEX = 'index';
    case SHOW = 'show';
    case STORE = 'store';
    case UPDATE = 'update';
    case DELETE = 'delete';
}
