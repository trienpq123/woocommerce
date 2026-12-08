<?php

namespace App\Dashboards\Widgets;

use App\Models\Orders;

class TotalOrderWidget extends BaseWidget
{
    public function getWidget(array $config = []): array
    {
        $count_order = Orders::count();

        return [
            'view' => 'widgets.total-order',
            'config' => $config,
            'data' => [
                'total' => $count_order,
            ],
        ];
    }
}
