<?php

namespace App\Filters\Product;

use Illuminate\Database\Eloquent\Builder;

class ConditionFilter
{
    public static function apply(Builder $query, $value): Builder
    {
        $value = explode(',', $value);

        return $query->whereIn('condition', $value);
    }
}
