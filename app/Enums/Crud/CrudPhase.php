<?php

declare(strict_types=1);

namespace App\Enums\Crud;

enum CrudPhase: string
{
    case BEFORE = 'before';
    case AFTER = 'after';
}
