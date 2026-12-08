<?php

namespace App\Repositories;

use App\Filters\Common\TitleFilter;
use App\Models\Product;
use App\Repositories\Contracts\ComboItemRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class ComboItemRepository extends BaseRepository implements ComboItemRepositoryInterface
{
    protected $model;

    public function __construct(Product $model)
    {
        $this->model = $model;
    }

    /**
     * @param  array  $filter  Optional filters to apply to the query.
     * @param  int  $perPage  Number of results per page for pagination.
     * @return Collection|LengthAwarePaginator Paginated list of admins with roles.
     */
    public function getAll(array $filter, ?int $perPage): Collection|LengthAwarePaginator
    {
        $query = $this->model
            ->when(isset($filter['s']), function ($query) use ($filter) {
                $query = (new TitleFilter)($query, $filter['s']);
            })
            ->orderByDesc('created_at');

        if ($perPage) {
            return $query->paginate($perPage);
        }

        return $query->get();
    }

    /**
     * Retrieve all categories.
     */
    public function getCategories(): Collection
    {
        return $this->model->select('slug', 'name', 'image')->get();
    }

    public function create(array $data): Product
    {
        return $this->model->create($data);
    }

    /**
     * Update the specified user with new data.
     *
     * @param  int  $categoryId
     */
    public function update(int $productId, array $data): Product
    {
        $product = $this->model->find($productId);

        return DB::transaction(function () use ($product, $data) {
            $product->update([
                'title' => $data['title'],
                'price' => $data['price'],
                'sale_price' => $data['sale_price'],
                'description' => $data['description'],
                'category_id' => $data['category_id'],
                'image' => $data['image'],
                'status' => $data['status'],
                'slug' => $data['slug'],
            ]);

            return $product;
        });
    }

    public function delete(int $id): bool
    {
        return $this->findById($id)->delete() > 0;
    }

    public function findById(int $id): ?Product
    {
        return $this->model->findOrFail($id);
    }

    public function findByUuid(string $uuid): ?Product
    {
        return $this->model->where('uuid', $uuid)->first();
    }

    public function updateProduct(string $uuid, array $data): bool
    {
        return $this->model->where('uuid', $uuid)->update([
            'title' => $data['title'],
            'price' => $data['price'],
            'sale_price' => $data['sale_price'],
            'description' => $data['description'],
            'category_id' => $data['category_id'],
            'image' => $data['image'],
            'status' => $data['status'],
            'slug' => $data['slug'],
            'meta_title' => $data['meta_title'],
            'meta_description' => $data['meta_description'],
            'meta_keywords' => $data['meta_keywords'],
        ]);
    }

    public function findBySlug(string $slug): ?Product
    {
        return $this->model->with('category')->where('slug', $slug)->first();
    }
}
