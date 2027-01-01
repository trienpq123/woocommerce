<?php

namespace App\Services\Admin;

use App\Models\MenuItem;
use App\Models\Menus;
use App\Repositories\Contracts\MenuItemRepositoryInterface;
use App\Repositories\Contracts\MenusRepositoryInterface;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class MenuService
{
    protected $menuRepo;

    protected $menuItemRepo;

    public function __construct(
        MenusRepositoryInterface $menuRepo,
        MenuItemRepositoryInterface $menuItemRepo
    ) {
        $this->menuRepo = $menuRepo;
        $this->menuItemRepo = $menuItemRepo;
    }

    /**
     * Get a paginated list of menus filtered by the given filters.
     */
    public function getAll(array $filters = []): LengthAwarePaginator
    {
        return $this->menuRepo->getALl($filters);
    }

    /**
     * Create a new menu with the given data.
     */
    public function create(array $data): Menus
    {
        return $this->menuRepo->create($data);
    }

    /**
     * Recursively build a menu tree from a collection of menu items.
     *
     * @param  Collection  $items
     */
    public function buildMenuTree($items, ?int $parentId = null): array
    {
        $children = $items->filter(function ($item) use ($parentId) {
            $itemParentId = (int) ($item->parent_id ?? 0);
            $expectedParentId = (int) ($parentId ?? 0);

            return $itemParentId === $expectedParentId;
        })->values();

        if ($children->isNotEmpty()) {
            $children = $children->map(function ($item) use ($items) {
                $item['children'] = $this->buildMenuTree($items, $item['id']);

                return $item;
            });
        }

        return $children->toArray();
    }

    /**
     * Get a menu by its ID along with its associated menu items.
     */
    public function getMenus(int $id): array
    {
        $menuItems = $this->menuItemRepo->getMenusItem($id);
        $menuItems = $this->buildMenuTree($menuItems);

        return $menuItems;
    }

    public function getMenusByLocation(int $location): array
    {
        $menus = $this->menuRepo->getMenusByLocation($location);
        if (! $menus) {
            return [];
        }
        $menuItems = $this->buildMenuTree($menus->menuItems);

        return $menuItems;
    }

    public function getMenuItem(int $id): ?MenuItem
    {
        return $this->menuItemRepo->findById($id);
    }

    /**
     * Retrieve a menu by its ID.
     */
    public function findById(int $id): ?Menus
    {
        return $this->menuRepo->findById($id);
    }

    /**
     * Update a menu with the given data.
     */
    public function update(int $id, array $data): bool
    {
        return $this->menuRepo->update($id, $data);
    }

    /**
     * Create a new menu item.
     */
    public function createMenuItem(array $data): MenuItem
    {
        return $this->menuItemRepo->create($this->normalizeMenuItemPayload($data));
    }

    /**
     * Update a menu item tree.
     *
     * @return void
     */
    public function updateMenuItemTree(array $items, int $menuId, ?int $parentId = null)
    {
        foreach ($items as $key => $item) {
            $menu = $this->menuItemRepo->findById($item['id']);
            $menu->update([
                'order' => $key,
                'parent_id' => $parentId ?: null,
            ]);

            if (isset($item['children'])) {
                $this->updateMenuItemTree($item['children'], $menuId, $item['id']);
            }
        }
    }

    /**
     * Update order menu item.
     */
    public function updateOrderMenuItem(array $data, int $id): bool
    {
        DB::transaction(function () use ($data, $id) {
            $this->updateMenuItemTree($data, $id);
        });

        return true;
    }

    /**
     * Update a menu item.
     */
    public function updateMenuItem(array $data, int $id): bool
    {
        return $this->menuItemRepo->update($id, $this->normalizeMenuItemPayload($data, false));
    }

    /**
     * Delete a menu item by ID.
     */
    public function deleteItem(int $id): bool
    {
        return $this->menuItemRepo->delete($id);
    }

    private function normalizeMenuItemPayload(array $data, bool $isCreate = true): array
    {
        $payload = [
            'menu_id' => Arr::get($data, 'menu_id'),
            'parent_id' => Arr::get($data, 'parent_id'),
            'label' => Arr::get($data, 'label'),
            'link' => Arr::get($data, 'link', Arr::get($data, 'url')),
            'target' => Arr::get($data, 'target', '_self'),
            'icon' => Arr::get($data, 'icon'),
            'order' => (int) Arr::get($data, 'order', 0),
            'status' => filter_var(Arr::get($data, 'status', true), FILTER_VALIDATE_BOOL, FILTER_NULL_ON_FAILURE),
            'type' => Arr::get($data, 'type'),
            'layout' => Arr::get($data, 'layout'),
            'referenced_id' => (int) Arr::get($data, 'referenced_id', 0),
        ];

        $payload['status'] = $payload['status'] ?? (bool) Arr::get($data, 'status', true);
        $payload['parent_id'] = blank($payload['parent_id']) || (int) $payload['parent_id'] === 0
            ? null
            : (int) $payload['parent_id'];

        if (! $isCreate) {
            unset($payload['menu_id']);
        }

        return array_filter($payload, function ($value, $key) {
            if (in_array($key, ['parent_id', 'icon', 'link'], true)) {
                return true;
            }

            return $value !== null;
        }, ARRAY_FILTER_USE_BOTH);
    }
}
