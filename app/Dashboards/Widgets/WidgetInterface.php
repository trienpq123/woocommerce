<?php

namespace App\Dashboards\Widgets;

interface WidgetInterface
{
    public function getWidget(array $config = []): array;
}
