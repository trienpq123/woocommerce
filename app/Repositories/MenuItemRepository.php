<?php

namespace App\Repositories;

use App\Models\MenuItem;
use App\Repositories\Contracts\MenuItemRepositoryInterface;

class MenuItemRepository extends BaseRepository implements MenuItemRepositoryInterface
{
    public function __construct(MenuItem $menuItem)
    {
        $this->model = $menuItem;
    }

    public function getMenuChild($parent_id)
    {
        return $this->model->where('parent_id', $parent_id)->orderBy('order', 'asc')->get();
    }

    public function getMenuParent(int $id)
    {
        return $this->model->where('id', $id)->orderBy('order', 'asc')->get();
    }

    public function getMenusItem(int $id)
    {
        return $this->model->where('menu_id', $id)->orderBy('order', 'asc')->get();
    }

    public function create(array $data): MenuItem
    {

        return $this->model->create($data);
    }

    public function findById(int $id): ?MenuItem
    {
        return $this->model->find($id);
    }

    public function update(int $id, array $data): bool
    {
        return $this->model->find($id)->update($data);
    }

    public function delete(int $id): bool
    {
        $menuItem = $this->findById($id);
        if ($menuItem) {
            return $menuItem->delete();
        }

        return false;
    }
}
