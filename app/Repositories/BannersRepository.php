<?php

namespace App\Repositories;

use App\Enums\BannersStatus;
use App\Enums\Position;
use App\Models\Banners;
use App\Repositories\Contracts\BannersRepositoryInterface;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

class BannersRepository extends BaseRepository implements BannersRepositoryInterface
{
    private const CACHE_TTL = 60 * 60 * 24; // 24 hours

    public function __construct(Banners $banners)
    {
        $this->model = $banners;
    }

    /**
     * Create a new banner.
     */
    public function create(array $data): Banners
    {
        return $this->model->create($data);
    }

    /**
     * @param  array  $filter  Optional filters to apply to the query.
     * @param  int  $perPage  Number of results per page for pagination.
     * @return LengthAwarePaginator | Collection Paginated list of admins with roles.
     */
    public function getAll(array $filter = [], ?int $perPage = null): LengthAwarePaginator|Collection
    {
        $query = $this->model;

        $query->where('status', BannersStatus::ACTIVE);

        // Apply position filter if provided
        if (isset($filter['position'])) {
            $query->where('position', $filter['position']);
        }

        // Apply search filter if provided
        if (isset($filter['s'])) {
            $query->where('title', 'like', '%'.$filter['s'].'%');
        }

        // Apply sorting
        $query->orderBy('sort', 'asc');

        // Apply pagination if perPage is specified
        if ($perPage && $perPage > 0) {
            return $query->paginate($perPage);
        }

        // Apply pagination if perPage is specified
        if ($perPage && $perPage > 0) {
            return $query->paginate($perPage);
        }

        // Return collection if no pagination requested
        return $query->get();
    }

    public function getById(int $id): Banners
    {
        return $this->model->findOrFail($id);
    }

    public function update(int $id, array $data): Banners
    {
        $banner = $this->model->findOrFail($id);
        $banner->update($data);
        $this->clearHomepageCache();

        return $banner;
    }

    public function getBannerHome()
    {
        return Cache::remember($this->keyCache(), self::CACHE_TTL, fn () => $this->model
            ->where('status', BannersStatus::ACTIVE)
            ->where('position', Position::TOP)
            ->orderBy('sort')
            ->get());
    }

    public function keyCache(): string
    {
        return 'homepage:banners';
    }

    public function delete(int $id)
    {
        $banner = $this->model->findOrFail($id);
        $result = $banner->delete();
        $this->clearHomepageCache();

        return $result;
    }

    public function clearHomepageCache(): void
    {
        Cache::forget($this->keyCache());
    }
}
