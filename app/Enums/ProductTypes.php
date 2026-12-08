<?php

namespace App\Enums;

enum ProductTypes: string
{
    case DEFAULT = 'default';
    case COMBO = 'combo';

    public static function getAllValue(): array
    {
        return array_column(self::cases(), 'value');
    }

    public function getLabel(): string
    {
        return match ($this) {
            self::DEFAULT => __('admin.product.type.default'),
            self::COMBO => __('admin.product.type.combo'),
            default => __('admin.product.type.'.$this->value),
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::DEFAULT => 'primary',
            self::COMBO => 'danger',
            default => 'dark',
        };
    }
}
