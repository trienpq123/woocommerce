<?php

namespace App\Repositories;

use App\Models\Menus;
use App\Repositories\Contracts\MenusRepositoryInterface;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Cache;

class MenusRepository extends BaseRepository implements MenusRepositoryInterface
{
    private const CACHE_TTL = 60 * 60 * 24; // 24 hours

    public function __construct(Menus $menus)
    {
        $this->model = $menus;
    }

    public function getAll(array $filter = [], int $perPage = 10): LengthAwarePaginator
    {
        return $this->model
            ->when(isset($filter['s']), function ($query) use ($filter) {
                $query->whereFullText('s', $filter['s']);
            })
            ->orderByDesc('created_at')
            ->paginate($perPage)
            ->withQueryString();
    }

    public function create(array $data): Menus
    {
        return $this->model->create($data);
    }

    public function findById(int $id): ?Menus
    {
        return $this->model->find($id);
    }

    public function update(int $id, array $data): bool
    {
        return $this->model->find($id)->update($data);
    }

    /**
     * Retrieve a menu by its ID along with its associated menu items.
     *
     * @param  int  $id  The ID of the menu to retrieve.
     * @return \App\Models\Menus|null The menu with the given ID, including its
     *                                associated menu items, or null if the menu is not found.
     */
    public function getMenus(int $id): ?Menus
    {
        // Use the findById method to search for the menu by its ID.
        // 'with' is used to eagerly load the 'menuItems' relationship for the menu.
        return $this->findById($id)?->with('menuItems');
    }

    public function getMenusByLocation(int $location): ?Menus
    {
        return $this->model
            ->where('location', $location)
            ->with(['menuItems' => fn ($query) => $query->orderBy('order')->orderBy('id')])
            ->first();
    }

    public function keyCache(): string
    {
        return 'homepage:menus';
    }

    public function clearCache(): void
    {
        Cache::forget($this->keyCache());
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
}
