<?php

namespace App\Enums;

enum ProductCondition: string
{
    case LIVE = 'live';
    case FRESH = 'fresh';
    case FROZEN = 'frozen';
    case MARINATED = 'marinated';
    case PROCESSED = 'processed';

    public function label(): string
    {
        return match ($this) {
            self::LIVE => __('product.condition.live'),
            self::FRESH => __('product.condition.fresh'),
            self::FROZEN => __('product.condition.frozen'),
            self::MARINATED => __('product.condition.marinated'),
            self::PROCESSED => __('product.condition.processed'),
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::LIVE => 'bg-green-500',
            self::FRESH => 'bg-yellow-500',
            self::FROZEN => 'bg-red-500',
            self::MARINATED => 'bg-red-500',
            self::PROCESSED => 'bg-red-500',
        };
    }
}
