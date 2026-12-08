<?php

namespace App\Dashboards\Widgets;

use App\Models\Article;

class TotalArticleWidget extends BaseWidget
{
    public function getWidget(array $config = []): array
    {
        $count_article = Article::count();

        return [
            'view' => 'widgets.total-article',
            'config' => $config,
            'data' => [
                'total' => $count_article,
            ],
        ];
    }
}
