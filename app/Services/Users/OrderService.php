<?php

namespace App\Services\Users;

use App\Models\Orders;
use App\Repositories\Users\Contracts\OrdersRepositoryInterface;
use Illuminate\Pagination\LengthAwarePaginator;

class OrderService
{
    public function __construct(
        private readonly OrdersRepositoryInterface $orderRepository,
    ) {}

    public function getOrderHistoryForUser(int $userId, int $perPage = 10): LengthAwarePaginator
    {
        return Orders::query()
            ->with('orderDetails.product', 'orderDetails.productVariant.attributeValues.attribute')
            ->where('user_id', $userId)
            ->latest()
            ->paginate($perPage);
    }

    public function getLatestOrdersForUser(int $userId, int $limit = 10)
    {
        return Orders::query()
            ->where('user_id', $userId)
            ->latest()
            ->limit($limit)
            ->get();
    }

    /**
     * Order owned by $userId, or ModelNotFoundException (404) for any other order.
     */
    public function getOrderForUserOrFail(int $orderId, int $userId): Orders
    {
        return $this->orderRepository
            ->getOrderIdWithUserId($orderId, $userId)
            ->load('orderDetails.product', 'orderDetails.productVariant.attributeValues.attribute');
    }
}
