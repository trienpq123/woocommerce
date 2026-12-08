<?php

namespace App\Repositories;

use App\Models\Category;
use App\Repositories\Contracts\CategoryRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class CategoryRepository extends BaseRepository implements CategoryRepositoryInterface
{
    protected $model;

    private const CACHE_TTL = 60 * 60; // 1 hour

    public function __construct(Category $model)
    {
        $this->model = $model;
    }

    public function keyCache(): string
    {
        return 'categories';
    }

    public function clearCache(): void
    {
        logger()->info('Clearing category cache');

        Cache::tags(['homepage', 'categories'])->flush();
    }

    public function clearAllCache(): void
    {
        Cache::flush();
    }

    public function getKeyCache()
    {
        return Cache::get($this->keyCache());
    }

    public function existsCache(): bool
    {
        return Cache::has($this->keyCache());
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
                $query->where('name', 'like', '%'.$filter['s'].'%');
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
        return Cache::remember($this->keyCache(), self::CACHE_TTL, fn () => $this->model->select('slug', 'name', 'image')->limit(10)->get());
    }

    public function create(array $data): Category
    {
        $this->clearCache();

        return $this->model->create($data);
    }

    /**
     * Update the specified user with new data.
     */
    public function update(int $categoryId, array $data): Category
    {
        $category = $this->model->find($categoryId);
        $this->clearCache();

        return DB::transaction(function () use ($category, $data) {
            $category->update($data);

            return $category;
        });
    }

    public function delete(int $id): bool
    {
        $this->clearCache();

        return $this->findById($id)->delete() > 0;
    }

    public function findById(int $id): ?Category
    {
        return $this->model->findOrFail($id);
    }

    public function findBySlug(string $slug): ?Category
    {
        return $this->model->with('products')->where('slug', $slug)->first();
    }
}
