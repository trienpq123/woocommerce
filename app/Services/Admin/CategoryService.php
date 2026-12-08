<?php

namespace App\Services\Admin;

use App\Enums\ProductCondition;
use App\Enums\ProductStockStatus;
use App\Models\Category;
use App\Repositories\Contracts\CategoryRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

class CategoryService
{
    protected CategoryRepositoryInterface $cateRepo;

    public function __construct(
        CategoryRepositoryInterface $cateRepo,
    ) {
        $this->cateRepo = $cateRepo;
    }

    public function getAll(array $filters = [], ?int $paginate = null): Collection|LengthAwarePaginator
    {
        return $this->cateRepo->getAll($filters, $paginate);
    }

    public function getCategories()
    {
        return $this->cateRepo->getCategories();
    }

    /**
     * Create a new user with the given data.
     */
    public function createCategory(array $data): Category
    {
        return $this->cateRepo->create($data);
    }

    /**
     * Update the specified user with new data.
     *
     * @param  int  $categoryId  The user to update.
     * @param  array  $data  The new data for the user.
     * @return Category The updated user instance.
     */
    public function updateCategory(int $categoryId, array $data): Category
    {
        $categoryUpdateData = [
            'name' => $data['name'],
            'slug' => $data['slug'],
            'description' => $data['description'],
            'image' => $data['image'] ?? null,
        ];
        $category = $this->cateRepo->update($categoryId, $categoryUpdateData);

        return $category;
    }

    /**
     * Delete the specified user.
     *
     * @param  int  $categoryId  The user to delete.
     * @return bool True if the user was successfully deleted, false otherwise.
     */
    public function deleteCategory(int $categoryId): bool
    {
        return $this->cateRepo->delete($categoryId);
    }

    public function findBySlug(string $slug): ?Category
    {
        return $this->cateRepo->findBySlug($slug);
    }

    public function getFilters()
    {
        return [
            'price' => [
                'title' => 'Khoảng giá',
                'type' => 'price_range',
                'name' => 'price',
                'ranges' => [
                    ['label' => 'Dưới 3 triệu', 'value' => '0,3000000'],
                    ['label' => '3 - 7 triệu', 'value' => '3000000,7000000'],
                    ['label' => '7 - 15 triệu', 'value' => '7000000,15000000'],
                    ['label' => 'Trên 15 triệu', 'value' => '15000000,0'],
                ],
            ],
            'stock_status' => [
                'title' => 'Tình trạng',
                'data' => ProductStockStatus::cases(),
                'name' => 'stock_status',
                'type' => 'checkbox',
            ],
            'condition' => [
                'title' => 'Tình trạng máy',
                'data' => ProductCondition::cases(),
                'name' => 'condition',
                'type' => 'checkbox',
            ],
        ];
    }
}
