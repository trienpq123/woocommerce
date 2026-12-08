<?php

namespace App\Enums;

enum ArticlesStatus: int
{
    case DRAFT = 0;
    case PUBLIC = 1;
    case ARCHIVED = 2;

    public static function getAllValue(): array
    {
        return [
            self::DRAFT->value,
            self::PUBLIC->value,
            self::ARCHIVED->value,
        ];
    }
}
