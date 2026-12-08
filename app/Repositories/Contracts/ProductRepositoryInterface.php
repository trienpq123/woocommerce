<?php

namespace App\Repositories\Contracts;

use App\Models\Product;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

interface ProductRepositoryInterface
{
    public function getALl(array $filter, ?int $perPage): Collection|LengthAwarePaginator;

    public function getCategories(): Collection;

    public function create(array $data): Product;

    public function updateProduct(string $uuid, array $data): Product;

    public function delete(int $id): bool;

    public function findByUuid(string $uuid): ?Product;

    public function findBySlug(string $slug): ?Product;

    public function getProducts(array $filters = []): Collection;
}
