<?php

namespace App\Services\Contracts;

use App\Models\Article;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface ArticleServiceInterface
{
    /**
     * Get all articles with pagination and filtering
     */
    public function getAll(array $request = [], int $perPage = 15): LengthAwarePaginator;

    /**
     * Find article by slug
     */
    public function findBySlug(string $slug): ?Article;

    /**
     * Create a new article
     */
    public function createArticle(array $data): Article;

    /**
     * Update an existing article
     */
    public function updateArticle(string $slug, array $data): ?Article;

    /**
     * Delete an article
     */
    public function deleteRole(int $id): bool;
}
