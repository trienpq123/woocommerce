<?php

namespace App\Enums;

enum ArticleStatus: int
{
    case DRAFT = 0;
    case PUBLISHED = 1;

    case ARCHIVED = 2;

    public static function getAllValue()
    {
        return [
            self::DRAFT->value,
            self::PUBLISHED->value,
            self::ARCHIVED->value,
        ];
    }

    public static function all()
    {
        return [
            self::PUBLISHED,
            self::ARCHIVED,
        ];
    }
}
