<?php

namespace App\Enums;

enum AiUsageStatus: string
{
    case OK = 'ok';
    case ERROR = 'error';

    public static function getAllValue(): array
    {
        return array_column(self::cases(), 'value');
    }
}
