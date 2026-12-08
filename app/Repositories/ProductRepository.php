<?php

namespace App\Repositories;

use App\Filters\Common\TitleFilter;
use App\Models\Product;
use App\Repositories\Contracts\ProductRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class ProductRepository extends BaseRepository implements ProductRepositoryInterface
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
            ->with('category')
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
        return $this->model->create($this->extractPersistableData($data));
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
        return $this->model->with([
            'attributes',
            'attributeValues',
            'productVariants',
            'productVariants.attributeValues',
            'comboItems',
            'specs',
        ])->where('uuid', $uuid)->first();
    }

    public function updateProduct(string $uuid, array $data): Product
    {
        $product = $this->model->where('uuid', $uuid)->first();
        if (! $product) {
            throw new \Exception('Product not found');
        }
        $product->update($this->extractPersistableData($data));

        return $product;
    }

    public function findBySlug(string $slug): ?Product
    {
        return $this->model->with('category', 'comboItems', 'attributes', 'attributeValues', 'productVariants.attributeValues')->where('slug', $slug)->first();
    }

    public function getProducts(array $filters = []): Collection
    {
        return $this->getAll($filters, null);
    }

    private function extractPersistableData(array $data): array
    {
        return collect($data)->only([
            'title',
            'uuid',
            'slug',
            'sale_price',
            'price',
            'status',
            'description',
            'image',
            'category_id',
            'meta_title',
            'meta_description',
            'meta_keywords',
            'types',
        ])->all();
    }
}
