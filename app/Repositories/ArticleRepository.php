<?php

namespace App\Repositories;

use App\Enums\ArticleStatus;
use App\Enums\TopicStatus;
use App\Models\Article;
use App\Repositories\Contracts\ArticleRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class ArticleRepository extends BaseRepository implements ArticleRepositoryInterface
{
    private const CACHE_TTL = 60 * 60 * 24; // 24 hours

    public function __construct(Article $article)
    {
        $this->model = $article;
    }

    /**
     * Get all the roles.
     */
    public function getAll(array $filter = [], int $perPage = 15): LengthAwarePaginator
    {
        $articles = $this->model
            ->when(isset($filter['s']), function ($query) use ($filter) {
                $query->where('title', 'LIKE', "%{$filter['s']}%");
            })
            ->with(['user', 'categories'])
            ->orderBy('created_at', 'desc');

        return $articles->paginate($perPage);
    }

    /**
     * @return Article The newly created role.
     */
    public function create(array $data): Article
    {
        return DB::transaction(function () use ($data) {
            return $this->model->create($data);
        });
    }

    public function update(int $articleSlug, array $data): Article
    {
        return DB::transaction(function () use ($articleSlug, $data) {
            return $this->model->findOrFail($articleSlug)->update($data);
        });
    }

    public function delete(int $id): bool
    {
        return $this->model->where('id', $id)->delete() > 0;
    }

    /**
     * @return Article The article if found, otherwise null.
     */
    public function findBySlug(string $articleSlug): ?Article
    {
        return $this->model->with(['user', 'topic'])->where('slug', $articleSlug)->first();
    }

    public function get7LatestArticles($createdAt)
    {
        return $this->model->whereDate('created_at', $createdAt)
            ->orderBy('created_at', 'desc')
            ->get();
    }

    public function getLastestArticles(int $limit = 10): Collection
    {
        return Cache::remember($this->keyCache(), self::CACHE_TTL, fn () => $this->model
            ->whereHas('topic', fn ($q) => $q->where('status', TopicStatus::ACTIVE->value))
            ->with(['topic'])
            ->where('status', (string) ArticleStatus::PUBLISHED->value)
            ->limit($limit)
            ->get());
    }

    public function keyCache(): string
    {
        return 'homepage:articles';
    }
}
