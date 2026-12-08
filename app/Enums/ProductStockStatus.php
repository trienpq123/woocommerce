<?php

namespace App\Enums;

enum ProductStockStatus: string
{
    case IN_STOCK = 'in_stock';
    case OUT_OF_STOCK = 'out_of_stock';

    public function label(): string
    {
        return match ($this) {
            self::IN_STOCK => __('product.stock_status.in_stock'),
            self::OUT_OF_STOCK => __('product.stock_status.out_of_stock'),
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::IN_STOCK => 'bg-green-500',
            self::OUT_OF_STOCK => 'bg-red-500',
        };
    }
}
