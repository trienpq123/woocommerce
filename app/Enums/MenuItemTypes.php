<?php

namespace App\Enums;

enum MenuItemTypes: string
{
    case PAGE = 'page';
    case POST = 'post';
    case PRODUCT = 'product';
    case CATEGORY = 'category';
    case CUSTOM = 'custom';

    public function label(): string
    {
        return match ($this) {
            self::PAGE => 'page',
            self::POST => 'post',
            self::PRODUCT => 'product',
            self::CATEGORY => 'category',
            self::CUSTOM => 'custom',
        };
    }

    public function class(): string
    {
        return match ($this) {
            self::PAGE => 'page',
            self::POST => 'post',
            self::PRODUCT => 'product',
            self::CATEGORY => 'category',
            self::CUSTOM => 'custom',
        };
    }
}
