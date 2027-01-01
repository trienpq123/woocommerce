<?php

namespace App\Services\Admin;

use App\Models\Article;
use App\Repositories\Contracts\ArticleRepositoryInterface;
use App\Repositories\Contracts\TagRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

class ArticleService
{
    public function __construct(
        private readonly ArticleRepositoryInterface $articleRepo,
        private readonly TagRepositoryInterface $tagRepo,
    ) {}

    public function getAll(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        // Fix: interface dùng getALl (typo) — gọi đúng tên
        return $this->articleRepo->getALl($filters, $perPage);
    }

    public function findBySlug(string $slug): ?Article
    {
        return $this->articleRepo->findBySlug($slug);
    }

    public function createArticle(array $data): Article
    {
        $data['author_id'] = auth()->id();

        if (isset($data['image']) && $data['image'] !== null) {
            $data['image'] = $data['image']->store('article', 'public');
        }

        $article = $this->articleRepo->create($data);

        if (! empty($data['tags'])) {
            $article->tags()->sync($this->resolveTagIds($data['tags']));
        }

        return $article;
    }

    public function updateArticle(string $slug, array $data): ?Article
    {
        $article = $this->findBySlug($slug);

        if (! $article) {
            return null;
        }

        if (isset($data['image'])) {
            if ($article->image) {
                removeImage($article->image);
            }
            $data['image'] = $data['image']->store('article', 'public');
        }

        $article->update($data);

        if (! empty($data['tags'])) {
            $article->tags()->sync($this->resolveTagIds($data['tags']));
        }

        \Log::info('Article updated', ['slug' => $slug]);

        return $article;
    }

    /**
     * Fix: đổi tên từ deleteRole → deleteArticle cho đúng domain
     */
    public function deleteArticle(int $id): bool
    {
        return $this->articleRepo->delete($id);
    }

    public function getLatestArticles(int $limit = 10): Collection
    {
        return $this->articleRepo->getLastestArticles($limit);
    }

    /**
     * Tìm hoặc tạo tags từ comma-separated string, trả về array of IDs.
     */
    private function resolveTagIds(string $tags): array
    {
        return collect(explode(',', $tags))
            ->map(fn (string $tag) => $this->tagRepo->firstOrCreate(trim($tag))->id)
            ->toArray();
    }
}
