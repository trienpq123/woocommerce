<?php

namespace App\Services\Admin;

use App\Factories\WidgetFactory;

class DashboardService
{
    protected $widgetFactory;

    public function __construct(WidgetFactory $widgetFactory)
    {
        $this->widgetFactory = $widgetFactory;
    }

    public function getWidgets()
    {
        return $this->widgetFactory->getWidgets();
    }
}
