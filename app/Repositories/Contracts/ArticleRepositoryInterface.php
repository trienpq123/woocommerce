<?php

namespace App\Repositories\Contracts;

use App\Models\Article;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

interface ArticleRepositoryInterface
{
    public function getAll(array $filter, int $perPage): LengthAwarePaginator;

    public function create(array $data): Article;

    public function update(int $articleSlug, array $data): Article;

    public function delete(int $articleSlug): bool;

    public function findBySlug(string $articleSlug): ?Article;

    public function get7LatestArticles($createdAt);

    public function getLastestArticles(int $limit = 10): Collection;
}
