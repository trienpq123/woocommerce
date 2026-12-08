<?php

namespace App\Enums;

enum BannersStatus: int
{
    case ACTIVE = 1;
    case INACTIVE = 0;

    public static function getAllValue(): array
    {
        return array_column(self::cases(), 'value');
    }

    public function getLabel(): string
    {
        return match ($this) {
            self::ACTIVE => __('admin.banners.active'),
            self::INACTIVE => __('admin.banners.inactive'),
        };
    }
}
