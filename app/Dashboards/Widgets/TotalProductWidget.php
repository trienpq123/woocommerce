<?php

namespace App\Dashboards\Widgets;

use App\Models\Product;

class TotalProductWidget extends BaseWidget
{
    public function getWidget(array $config = []): array
    {
        $count_product = Product::count();

        return [
            'view' => 'widgets.total-product',
            'config' => $config,
            'data' => [
                'total' => $count_product,
            ],
        ];
    }
}
