<?php

namespace App\Services\Users;

use App\Enums\ProductStatus;
use App\Models\Product;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class ProductCatalogService
{
    public function search(string $query, array $filters = [], int $perPage = 20): LengthAwarePaginator
    {
        $query = trim($query);
        $filters = array_merge($filters, ['s' => $query]);
        $hasAdvancedFilters = ! empty(array_filter($filters, fn ($value, $key) => $key !== 's' && $value !== null && $value !== '', ARRAY_FILTER_USE_BOTH));

        if ($query !== '' && ! $hasAdvancedFilters) {
            try {
                return Product::search($query)
                    ->where('status', ProductStatus::PUBLISHED->value)
                    ->paginate($perPage)
                    ->withQueryString();
            } catch (\Throwable) {
                // Fall back to database filters when Scout is unavailable.
            }
        }

        return $this->paginatePublishedProducts($filters, $perPage);
    }

    public function paginatePublishedProducts(array $filters = [], int $perPage = 20): LengthAwarePaginator
    {
        return Product::query()
            ->with('category')
            ->where('status', ProductStatus::PUBLISHED)
            ->when(! empty($filters['s']), function ($query) use ($filters) {
                $query->where(function ($builder) use ($filters) {
                    $builder->where('title', 'like', '%'.$filters['s'].'%')
                        ->orWhere('description', 'like', '%'.$filters['s'].'%');
                });
            })
            ->applyFilters($filters)
            ->latest()
            ->paginate($perPage)
            ->withQueryString();
    }

    public function getFeaturedProducts(int $limit = 10): Collection
    {
        return Product::query()
            ->with('category')
            ->where('status', ProductStatus::PUBLISHED)
            ->latest()
            ->limit($limit)
            ->get();
    }
}
