<?php

namespace App\Enums;

enum TypePaymentMethod: int
{
    case CASH = 1;
    case VNPAY = 2;
    case MOMO = 3;

    public function label(): string
    {
        return match ($this) {
            self::CASH => __('admin.orders.cash'),
            self::VNPAY => __('admin.orders.vnpay'),
            self::MOMO => __('admin.orders.momo'),
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::CASH => 'info',
            self::VNPAY => 'dark',
            self::MOMO => 'primary',
        };
    }
}
