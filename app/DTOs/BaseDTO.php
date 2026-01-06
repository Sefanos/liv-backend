<?php

namespace App\DTOs;

use Spatie\LaravelData\Data;

abstract class BaseDTO extends Data
{
    /**
     * Default validation rules for the DTO.
     * Override in child classes for specific rules.
     *
     * @return array
     */
    public static function rules(): array
    {
        return [];
    }
}
