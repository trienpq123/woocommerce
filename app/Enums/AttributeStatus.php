<?php

namespace App\Enums;

enum AttributeStatus: string
{
    case ACTIVE = 'active';
    case INACTIVE = 'inactive';

    public function label(): string
    {
        return match ($this) {
            self::ACTIVE => __('admin.attribute.status.active'),
            self::INACTIVE => __('admin.attribute.status.inactive'),
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::ACTIVE => 'primary',
            self::INACTIVE => 'danger',
        };
    }

    public function badge(): string
    {
        return match ($this) {
            self::ACTIVE => '<span class="badge badge-primary">'.$this->label().'</span>',
            self::INACTIVE => '<span class="badge badge-danger">'.$this->label().'</span>',
        };
    }
}
