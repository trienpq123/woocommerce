<?php

namespace App\Repositories\Contracts;

use App\Models\Orders;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

interface OrdersRepositoryInterface extends BaseRepositoryInterface
{
    public function create(array $data): Orders;

    public function getAll(array $filter = [], ?int $perPage = null): LengthAwarePaginator|Collection;

    public function getById(int $id): Orders;

    public function findForUpdate(int $id): Orders;

    public function update(int $id, array $data): Orders;

    public function delete(int $id): bool;
}
