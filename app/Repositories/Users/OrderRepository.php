<?php

namespace App\Repositories\Users;

use App\Models\Orders;
use App\Repositories\Users\Contracts\OrdersRepositoryInterface;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class OrderRepository implements OrdersRepositoryInterface
{
    public function create(array $data): Orders
    {
        return Orders::create($data);
    }

    public function getAll(array $filter = [], ?int $perPage = null): LengthAwarePaginator|Collection
    {
        $query = Orders::query();

        if (! empty($filter['user_id'])) {
            $query->where('user_id', $filter['user_id']);
        }

        if (! empty($filter['status'])) {
            $query->where('status', $filter['status']);
        }

        if (! empty($filter['start_date'])) {
            $query->where('created_at', '>=', $filter['start_date']);
        }

        if (! empty($filter['end_date'])) {
            $query->where('created_at', '<=', $filter['end_date']);
        }

        $query->orderBy('created_at', 'desc');

        if ($perPage) {
            return $query->paginate($perPage);
        }

        return $query->get();
    }

    public function getOrderIdWithUserId(int $id, int $userId): Orders
    {
        return Orders::query()
            ->whereKey($id)
            ->where('user_id', $userId)
            ->firstOrFail();
    }

    public function update(int $id, array $data): Orders
    {
        $order = Orders::findOrFail($id);
        $order->update($data);

        return $order;
    }

    public function delete(int $id): bool
    {
        $order = Orders::findOrFail($id);

        return $order->delete();
    }
}
