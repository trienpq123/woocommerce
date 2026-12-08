<?php

namespace App\Enums;

enum ProductStatus: string
{
    case DRAFT = 'draft';
    case PUBLISHED = 'published';
    case UNPUBLISHED = 'unpublished';

    public static function getAllValue(): array
    {
        return array_column(self::cases(), 'value');
    }

    public function getLabel(): string
    {
        return match ($this) {
            self::DRAFT => __('admin.product.status.draft'),
            self::PUBLISHED => __('admin.product.status.published'),
            self::UNPUBLISHED => __('admin.product.status.unpublished'),
            default => __('admin.product.status.'.$this->value),
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::DRAFT => 'warning',
            self::PUBLISHED => 'success',
            self::UNPUBLISHED => 'danger',
            default => 'warning',
        };
    }

    public function getBadge(): string
    {
        return match ($this) {
            self::DRAFT => '<span class="badge bg-warning text-white">'.$this->getLabel().'</span>',
            self::PUBLISHED => '<span class="badge bg-success text-white">'.$this->getLabel().'</span>',
            self::UNPUBLISHED => '<span class="badge bg-danger text-white">'.$this->getLabel().'</span>',
            default => '<span class="badge bg-warning text-white">'.$this->getLabel().'</span>',
        };
    }
}
