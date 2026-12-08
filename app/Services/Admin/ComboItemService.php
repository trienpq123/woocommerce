<?php

namespace App\Services\Admin;

use App\Models\Product;
use App\Repositories\Contracts\ComboItemRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

class ComboItemService
{
    protected $productRepo;

    public function __construct(
        ComboItemRepositoryInterface $productRepo,
    ) {
        $this->productRepo = $productRepo;
    }

    // public function getAll(array $filter = [], ?int $perPage = null): Collection|LengthAwarePaginator
    // {
    //     return $this->productRepo->getAll($filter, $perPage);
    // }

    public function create(array $data, Product $product): Product
    {
        return $this->productRepo->create($data);
    }

    // public function updateProduct(string $uuid, array $data): bool
    // {
    //     return $this->productRepo->updateProduct($uuid, $data);
    // }

    // public function findByUuid(string $uuid): Product
    // {
    //     return $this->productRepo->findByUuid($uuid);
    // }

    // public function findBySlug(string $slug): Product
    // {
    //     return $this->productRepo->findBySlug($slug);
    // }

    // public function mergeImages(array $oldImages, array $newImages)
    // {
    //     $images = array_merge($oldImages, $newImages);

    //     return $images;
    // }
}
