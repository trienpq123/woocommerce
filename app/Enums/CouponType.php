<?php

namespace App\Enums;

enum CouponType: string
{
    case PERCENT = 'percent';
    case FIXED = 'fixed';
    case FREE_SHIP = 'free_ship';

    public function label(): string
    {
        return match ($this) {
            self::PERCENT => 'Phần trăm',
            self::FIXED => 'Cố định',
            self::FREE_SHIP => 'Miễn phí vận chuyển',
        };
    }

    public static function random(): self
    {
        return self::cases()[array_rand(self::cases())];
    }
}
