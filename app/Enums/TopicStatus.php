<?php

namespace App\Enums;

enum TopicStatus: int
{
    case ACTIVE = 1;
    case INACTIVE = 0;

    public function getSelectArray(): array
    {
        return [
            self::ACTIVE->value => __('admin.topic.active'),
            self::INACTIVE->value => __('admin.topic.inactive'),
        ];
    }

    public function getLabel(): string
    {
        return match ($this) {
            self::ACTIVE => __('admin.topic.active'),
            self::INACTIVE => __('admin.topic.inactive'),
        };
    }
}
