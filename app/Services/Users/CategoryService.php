<?php

namespace App\Services\Users;

use App\Enums\ProductCondition;
use App\Enums\ProductStockStatus;
use App\Models\Category;
use App\Repositories\Contracts\CategoryRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;

class CategoryService
{
    public function __construct(
        private readonly CategoryRepositoryInterface $categoryRepository,
    ) {}

    public function getCategories(): Collection
    {
        return $this->categoryRepository->getCategories();
    }

    public function findBySlug(string $slug): ?Category
    {
        return $this->categoryRepository->findBySlug($slug);
    }

    public function getFilters(): array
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
