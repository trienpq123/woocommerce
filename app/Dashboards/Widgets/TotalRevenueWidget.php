<?php

namespace App\Dashboards\Widgets;

use App\Models\Orders;

class TotalRevenueWidget extends BaseWidget
{
    public function getWidget(array $config = []): array
    {
        $total_revenue = Orders::sum('total');

        return [
            'view' => 'widgets.total-revenue',
            'config' => $config,
            'data' => [
                'total' => $total_revenue,
            ],
        ];
    }
}
