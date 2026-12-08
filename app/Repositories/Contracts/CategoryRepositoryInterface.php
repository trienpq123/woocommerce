<?php

namespace App\Repositories\Contracts;

use App\Models\Category;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

interface CategoryRepositoryInterface
{
    public function getAll(array $filter, ?int $perPage): Collection|LengthAwarePaginator;

    public function getCategories(): Collection;

    public function create(array $data): Category;

    public function update(int $category, array $data): Category;

    public function delete(int $id): bool;

    public function findById(int $id): ?Category;

    public function findBySlug(string $slug): ?Category;
}
