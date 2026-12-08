<?php

namespace App\Enums;

enum Position: string
{
    case TOP = 'homepage';
    case FOOTER = 'footer';
    case SIDEBAR = 'sidebar';
    case CATEGORY = 'category';
    case PRODUCT = 'product';

    public static function getAllValue(): array
    {
        return array_column(self::cases(), 'value');
    }

    public function getLabel(): string
    {
        return match ($this) {
            self::TOP => __('admin.position.top'),
            self::FOOTER => __('admin.position.footer'),
            self::SIDEBAR => __('admin.position.sidebar'),
            self::CATEGORY => __('admin.position.category'),
            self::PRODUCT => __('admin.position.product'),
            default => __('admin.position.'.$this->value),
        };
    }
}
