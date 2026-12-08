<?php

namespace App\Dashboards\Widgets;

use App\Repositories\Contracts\ArticleRepositoryInterface;

class ArticlesLast7DaysWidget extends BaseWidget
{
    protected $articleRepository;

    public function __construct(ArticleRepositoryInterface $articleRepository)
    {
        $this->articleRepository = $articleRepository;
    }

    public function getWidget(array $config = []): array
    {
        $today = now()->startOfDay();
        $label = [];
        $data = [];

        for ($i = 0; $i < 7; $i++) {
            $date = $today->copy()->subDay($i)->toDateString();
            $label[] = $date;
            $data[] = $this->articleRepository->get7LatestArticles($date)->count();
        }
        $articles = compact('label', 'data');

        return [
            'title' => __('admin.dashboard.articles_last_7_days.title'),
            'view' => 'widgets.articles-last-7-days',
            'config' => $config,
            'data' => $articles,
        ];
    }
}
