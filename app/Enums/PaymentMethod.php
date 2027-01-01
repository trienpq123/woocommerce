<?php

namespace App\Enums;

enum PaymentMethod: int
{
    case COD = 1;
    case BANK_TRANSFER = 2;
    case MOMO = 3;
    case VNPAY = 4;

    public function isEnabled(): bool
    {
        return in_array(strtolower($this->name), config('payment.enabled_methods', ['cod']), true);
    }

    /** @return list<self> */
    public static function enabledCases(): array
    {
        return array_values(array_filter(self::cases(), fn (self $method) => $method->isEnabled()));
    }

    public function label(): string
    {
        return match ($this) {
            self::COD => __('admin.orders.cod'),
            self::BANK_TRANSFER => __('admin.orders.bank_transfer'),
            self::MOMO => __('admin.orders.momo'),
            self::VNPAY => __('admin.orders.vnpay'),
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::COD => 'primary',
            self::BANK_TRANSFER => 'success',
            self::MOMO => 'warning',
            self::VNPAY => 'info',
        };
    }

    public function image(): string
    {
        return match ($this) {
            self::COD => 'https://placehold.co/40x25/F5F5F5/333333?text=COD',
            self::BANK_TRANSFER => 'https://placehold.co/40x25/F5F5F5/333333?text=Bank',
            self::MOMO => 'https://placehold.co/40x25/F5F5F5/333333?text=Momo',
            self::VNPAY => 'https://placehold.co/40x25/F5F5F5/333333?text=VNPAY',
        };
    }
}
