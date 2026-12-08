<?php

namespace App\Enums;

enum PaymentStatus: int
{
    case PROCESS = 1;
    case CONFIRM = 2;
    case DELIVERING = 3;
    case COMPLETE = 4;
    case CANCELLED = 5;
    case DELETED = 6;

    public function label(): string
    {
        return match ($this) {
            self::PROCESS => __('admin.orders.process'),
            self::CONFIRM => __('admin.orders.confirm'),
            self::DELIVERING => __('admin.orders.delivering'),
            self::COMPLETE => __('admin.orders.complete'),
            self::CANCELLED => __('admin.orders.cancelled'),
            self::DELETED => __('admin.orders.deleted'),
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::PROCESS => 'primary',
            self::CONFIRM => 'success',
            self::DELIVERING => 'warning',
            self::COMPLETE => 'info',
            self::CANCELLED => 'danger',
            self::DELETED => 'secondary',
        };
    }
}
