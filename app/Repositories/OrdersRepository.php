<?php

namespace App\Repositories;

use App\Models\Orders;
use App\Repositories\Contracts\OrdersRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator as PaginationLengthAwarePaginator;

class OrdersRepository extends BaseRepository implements OrdersRepositoryInterface
{
    protected $model;

    public function __construct(Orders $model)
    {
        $this->model = $model;
    }

    public function create(array $data): Orders
    {
        return $this->model->create($data);
    }

    public function getAll(array $filter = [], ?int $perPage = null): PaginationLengthAwarePaginator|Collection
    {
        return $this->model
            ->when(isset($filter['s']), function ($query) use ($filter) {
                $query->where(function ($q) use ($filter) {
                    $q->where('order_number', 'like', '%'.$filter['s'].'%')
                        ->orWhere('customer_name', 'like', '%'.$filter['s'].'%')
                        ->orWhere('customer_email', 'like', '%'.$filter['s'].'%')
                        ->orWhere('customer_phone', 'like', '%'.$filter['s'].'%');
                });
            })
            ->orderByDesc('created_at')
            ->paginate($perPage)
            ->withQueryString();
    }

    public function getById(int $id): Orders
    {
        return $this->model->findOrFail($id)->load('orderDetails', 'orderDetails.product');
    }

    /**
     * Fetch an order with a row lock; must be called inside a DB transaction.
     */
    public function findForUpdate(int $id): Orders
    {
        return $this->model->newQuery()->whereKey($id)->lockForUpdate()->firstOrFail();
    }

    public function update(int $id, array $data): Orders
    {
        $order = $this->model->findOrFail($id);
        $order->update($data);
        $order->refresh();

        return $order;
    }

    public function delete(int $id): bool
    {
        return (bool) $this->model->findOrFail($id)->delete();
    }
}
