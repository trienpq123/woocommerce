<?php

namespace App\Enums;

enum AdminStatus: int
{
    case ACTIVE = 1;
    case INACTIVE = 0;

    public function label(): string
    {
        return match ($this) {
            self::ACTIVE => 'Đang hoạt động',
            self::INACTIVE => 'Không hoạt động',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::ACTIVE => 'success',
            self::INACTIVE => 'danger',
        };
    }

    public function badge(): string
    {
        return '<span class="badge bg-'.$this->color().'">'.$this->label().'</span>';
    }
}
