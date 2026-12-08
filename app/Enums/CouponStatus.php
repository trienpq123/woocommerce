<?php

namespace App\Enums;

enum CouponStatus: int
{
    case ACTIVE = 1;
    case INACTIVE = 0;
    case EXPIRED = 2;
    case USED = 3;

    public function label(): string
    {
        return match ($this) {
            self::ACTIVE => 'Active',
            self::INACTIVE => 'Inactive',
            self::EXPIRED => 'Expired',
            self::USED => 'Used',
        };
    }

    public static function random(): self
    {
        return self::cases()[array_rand(self::cases())];
    }
}
