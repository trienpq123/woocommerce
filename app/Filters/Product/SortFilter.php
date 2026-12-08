<?php

namespace App\Filters\Product;

use Illuminate\Database\Eloquent\Builder;

class SortFilter
{
    public static function apply(Builder $query, $value): Builder
    {
        return match ($value) {
            'price_asc'  => $query->orderByRaw('COALESCE(sale_price, price) ASC'),
            'price_desc' => $query->orderByRaw('COALESCE(sale_price, price) DESC'),
            'newest'     => $query->orderBy('created_at', 'desc'),
            'bestseller' => $query->orderBy('id', 'desc'), // placeholder
            default      => $query->orderBy('id', 'desc'),
        };
    }
}
