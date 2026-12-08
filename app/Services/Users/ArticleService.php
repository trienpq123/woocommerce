<?php

namespace App\Services\Users;

use App\Models\Article;
use App\Models\Topic;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

class ArticleService
{
    public function getPublishedArticles(int $perPage = 12): LengthAwarePaginator
    {
        return Article::query()
            ->published()
            ->whereHas('topic', fn ($query) => $query->active())
            ->with(['user', 'topic'])
            ->latest('published_at')
            ->paginate($perPage);
    }

    public function getPublishedArticlesByTopic(Topic $topic, int $perPage = 12): LengthAwarePaginator
    {
        return $topic->articles()
            ->published()
            ->with(['user', 'topic'])
            ->latest('published_at')
            ->paginate($perPage);
    }

    public function findPublishedBySlug(string $slug): ?Article
    {
        return Article::query()
            ->published()
            ->whereHas('topic', fn ($query) => $query->active())
            ->with(['user', 'topic'])
            ->where('slug', $slug)
            ->first();
    }

    public function getLatestPublishedArticles(int $limit = 6): Collection
    {
        return Article::query()
            ->published()
            ->whereHas('topic', fn ($query) => $query->active())
            ->with('topic')
            ->latest('published_at')
            ->limit($limit)
            ->get();
    }
}
