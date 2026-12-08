<?php

namespace App\Repositories\Contracts;

interface MenuItemRepositoryInterface
{
    public function create(array $data);

    public function delete(int $id);

    public function update(int $id, array $data);

    public function getMenuParent(int $id);

    public function getMenuChild($parent_id);

    public function getMenusItem(int $id);

    public function findById(int $id);
    // public function update(int $id, array $data);
}
