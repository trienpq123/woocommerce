<?php

namespace App\Services\Users;

use App\Enums\ProductStatus;
use App\Models\Product;
use App\Services\Ai\Search\SemanticProductSearch;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

class ProductCatalogService
{
    public function __construct(private SemanticProductSearch $semantic) {}

    /**
     * @param  string|null  $actor  người đang tìm (AiActor::fromRequest). Có thì được thử tìm theo ý nghĩa (nếu AI bật);
     *                              lỗi hoặc không có kết quả thì quay về tìm từ khóa như cũ.
     */
    public function search(string $query, array $filters = [], int $perPage = 20, ?string $actor = null): LengthAwarePaginator
    {
        $query = trim($query);

        if ($actor !== null && ($ids = $this->semantic->rankedIds($query, $actor))) {
            $ranked = $this->paginateRanked($ids, $filters, $perPage);
            if ($ranked->total() > 0) { // chỉ mục cũ chỉ còn sản phẩm đã ẩn hoặc bị lọc hết: quay về tìm từ khóa
                return $ranked;
            }
        }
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

    /**
     * Danh sách theo thứ tự liên quan. Vẫn áp bộ lọc (giá, tình trạng...) và chỉ lấy sản phẩm đang bán,
     * nên chỉ mục cũ có sót sản phẩm đã ẩn cũng không lộ ra. Khách chọn `sort` thì thứ tự của khách thắng.
     *
     * @param  list<int>  $ids
     */
    private function paginateRanked(array $ids, array $filters, int $perPage): LengthAwarePaginator
    {
        unset($filters['s']);
        $ids = array_map('intval', $ids);

        $query = Product::query()
            ->with('category')
            ->where('status', ProductStatus::PUBLISHED)
            ->whereIn('id', $ids)
            ->applyFilters($filters);

        if (empty($filters['sort'])) {
            $case = 'CASE id '.implode(' ', array_map(fn ($id, $pos) => "WHEN $id THEN $pos", $ids, array_keys($ids))).' END';
            $query->orderByRaw($case); // id đã ép int ở trên nên an toàn, và chạy được cả MySQL lẫn SQLite
        }

        return $query->paginate($perPage)->withQueryString();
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
