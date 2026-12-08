<?php

namespace App\Enums;

enum OrderStatus: int
{
    case PROCESS = 1;
    case DELIVERED = 2;
    case CANCEL = 3;

    public function label(): string
    {
        return match ($this) {
            self::PROCESS => __('admin.orders.status.process'),
            self::DELIVERED => __('admin.orders.status.delivered'),
            self::CANCEL => __('admin.orders.status.cancel'),
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::PROCESS => 'primary',
            self::DELIVERED => 'success',
            self::CANCEL => 'danger',
        };
    }
}
