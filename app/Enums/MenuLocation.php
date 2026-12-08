<?php

namespace App\Enums;

enum MenuLocation: int
{
    case HEADER = 1;
    case FOOTER = 2;
    case SIDEBAR = 3;

    public function label(): string
    {
        return match ($this) {
            self::HEADER => 'header',
            self::FOOTER => 'footer',
            self::SIDEBAR => 'sidebar',
        };
    }

    public function class(): string
    {
        return match ($this) {
            self::HEADER => 'header',
            self::FOOTER => 'footer',
            self::SIDEBAR => 'sidebar',
        };
    }
}
