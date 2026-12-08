<?php

namespace App\Factories;

use App\Repositories\Contracts\DashboardWidgetRepositoryInterface;

class WidgetFactory
{
    public function __construct(
        protected DashboardWidgetRepositoryInterface $repo
    ) {}

    public function getWidgets(): array
    {
        $rows = $this->repo->allActiveOrdered();
        $widgets = [];

        foreach ($rows as $row) {
            $baseNamespace = config('constants.widgets.dashboard');
            $widgetClass = $baseNamespace.'\\'.$row->key;
            $instance = app($widgetClass);

            $widgets[] = [
                'key' => $row->key,
                'title' => $row->title,
                'payload' => $instance->getWidget($row->config ?? []),
            ];
        }

        return $widgets;
    }
}
