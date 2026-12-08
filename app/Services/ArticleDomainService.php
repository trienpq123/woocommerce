<?php

namespace App\Services;

use App\Models\Article;
use App\Repositories\Contracts\ArticleRepositoryInterface;
use App\Repositories\Contracts\TagRepositoryInterface;
use App\Services\Contracts\ArticleServiceInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Storage;

class ArticleDomainService extends BaseDomainService implements ArticleServiceInterface
{
    /**
     * @var TagRepositoryInterface
     */
    protected $tagRepository;

    public function __construct(
        ArticleRepositoryInterface $repository,
        TagRepositoryInterface $tagRepository
    ) {
        parent::__construct($repository);
        $this->tagRepository = $tagRepository;
    }

    /**
     * {@inheritdoc}
     */
    public function getAll(array $request = [], int $perPage = 15): LengthAwarePaginator
    {
        return $this->repository->getAll($request, $perPage);
    }

    /**
     * {@inheritdoc}
     */
    public function findBySlug(string $slug): ?Article
    {
        return $this->repository->findBySlug($slug);
    }

    /**
     * {@inheritdoc}
     */
    public function createArticle(array $data): Article
    {
        $data['author_id'] = auth()->id();

        if (isset($data['image']) && $data['image'] !== null) {
            $data['image'] = $this->handleImageUpload($data['image']);
        }

        $article = $this->repository->create($data);

        if (! empty($data['tags'])) {
            $this->syncArticleTags($article, $data['tags']);
        }

        return $article;
    }

    /**
     * {@inheritdoc}
     */
    public function updateArticle(string $slug, array $data): ?Article
    {
        $article = $this->findBySlug($slug);

        if (! $article) {
            return null;
        }

        if (isset($data['image'])) {
            $this->deleteExistingImage($article->image);
            $data['image'] = $this->handleImageUpload($data['image']);
        }

        $article->update($data);

        if (! empty($data['tags'])) {
            $this->syncArticleTags($article, $data['tags']);
        }

        return $article;
    }

    /**
     * {@inheritdoc}
     */
    public function deleteRole(int $id): bool
    {
        return $this->repository->delete($id);
    }

    /**
     * {@inheritdoc}
     */
    public function getValidationRules(): array
    {
        return [
            'title' => 'required|string|max:255',
            'content' => 'required|string',
            'status' => 'required|in:draft,published',
            'image' => 'nullable|image|max:2048',
            'tags' => 'nullable|string',
        ];
    }

    /**
     * Handle image upload for article
     *
     * @param  mixed  $image
     */
    protected function handleImageUpload($image): string
    {
        return $image->store('article', 'public');
    }

    /**
     * Delete existing image if exists
     */
    protected function deleteExistingImage(?string $imagePath): void
    {
        if ($imagePath && Storage::disk('public')->exists($imagePath)) {
            Storage::disk('public')->delete($imagePath);
        }
    }

    /**
     * Sync article tags
     */
    protected function syncArticleTags(Article $article, string $tags): void
    {
        $tagIds = collect(explode(',', $tags))
            ->map(fn ($tag) => $this->tagRepository->firstOrCreate(trim($tag))->id)
            ->toArray();

        $article->tags()->sync($tagIds);
    }
}
