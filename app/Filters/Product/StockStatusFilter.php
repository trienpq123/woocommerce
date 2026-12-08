<?php

namespace App\Filters\Product;

use Illuminate\Database\Eloquent\Builder;

class StockStatusFilter
{
    public static function apply(Builder $query, $value): Builder
    {
        $value = explode(',', $value);

        return $query->whereIn('stock_status', $value);
    }
}
