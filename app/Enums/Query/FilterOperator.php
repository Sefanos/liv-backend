<?php

declare(strict_types=1);

namespace App\Enums\Query;

enum FilterOperator: string
{
    case EQUAL = 'eq';
    case NOT_EQUAL = 'ne';
    case GREATER_THAN = 'gt';
    case LESS_THAN = 'lt';
    case LIKE = 'like';
    case IN = 'in';
    case BETWEEN = 'between';
    case IS_NULL = 'null';
    case IS_NOT_NULL = 'not_null';
}
