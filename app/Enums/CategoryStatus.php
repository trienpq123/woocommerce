<?php

namespace App\Enums;

enum CategoryStatus: string
{
    case ACTIVE = '0';
    case INACTIVE = '1';

    public static function all(): array
    {
        return [
            self::ACTIVE,
            self::INACTIVE,
        ];
    }
}
