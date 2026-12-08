<?php

namespace App\Enums;

enum MenuItemLayout: int
{
    case DEFAULT = 1;
    case DROPDOWN = 2;
    case MEGAMENU = 3;

    public function label(): string
    {
        return match ($this) {
            self::DEFAULT => 'default',
            self::DROPDOWN => 'dropdown',
            self::MEGAMENU => 'megamenu',
        };
    }

    public function class(): string
    {
        return match ($this) {
            self::DEFAULT => 'default',
            self::DROPDOWN => 'dropdown',
            self::MEGAMENU => 'megamenu',
        };
    }
}
