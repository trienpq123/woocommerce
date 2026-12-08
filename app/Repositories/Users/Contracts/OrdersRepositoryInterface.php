<?php

namespace App\Repositories\Users\Contracts;

use App\Models\Orders;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

interface OrdersRepositoryInterface
{
    public function create(array $data): Orders;

    public function getAll(array $filter = [], ?int $perPage = null): LengthAwarePaginator|Collection;

    public function getOrderIdWithUserId(int $id): Orders;

    public function update(int $id, array $data): Orders;

    public function delete(int $id): bool;
}
