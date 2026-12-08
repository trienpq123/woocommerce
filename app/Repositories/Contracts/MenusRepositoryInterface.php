<?php

namespace App\Repositories\Contracts;

interface MenusRepositoryInterface
{
    public function getAll(array $filter = [], int $perPage = 10);
    // public function getMenuParent();
    // public function getMenuChild($parent_id);

    public function create(array $data);

    public function findById(int $id);

    public function update(int $id, array $data);

    public function getMenus(int $id);

    public function getMenusByLocation(int $location);

    //    public function delete(int $id);
}
