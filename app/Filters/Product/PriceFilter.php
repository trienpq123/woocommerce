<?php

namespace App\Filters\Product;

use Illuminate\Database\Eloquent\Builder;

class PriceFilter
{
    public static function apply(Builder $query, $value): Builder
    {
        // value format: "min,max" e.g. "0,5000000"
        $parts = explode(',', $value);
        if (count($parts) === 2) {
            [$min, $max] = $parts;
            if ($min !== '' && $min !== null) {
                $query->where(function ($q) use ($min) {
                    $q->whereRaw('COALESCE(sale_price, price) >= ?', [(int) $min]);
                });
            }
            if ($max !== '' && $max !== null && (int) $max > 0) {
                $query->where(function ($q) use ($max) {
                    $q->whereRaw('COALESCE(sale_price, price) <= ?', [(int) $max]);
                });
            }
        }

        return $query;
    }
}
