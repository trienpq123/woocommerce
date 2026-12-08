<?php

namespace App\Dashboards\Widgets;

use App\Models\ProductVariants;

class ProductVariantsWidget extends BaseWidget
{
    public function getWidget(array $config = []): array
    {
        $count = ProductVariants::count();

        return [
            'view' => 'widgets.product-variants',
            'config' => $config,
            'data' => [
                'total' => $count,
            ],
        ];
    }
}
