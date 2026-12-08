<?php

namespace App\Services\Admin;

use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Orders;
use App\Repositories\Contracts\OrdersRepositoryInterface;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class OrdersService
{
    protected $orderRepo;

    public function __construct(OrdersRepositoryInterface $orderRepo)
    {
        $this->orderRepo = $orderRepo;
    }

    /**
     * Create a new topic.
     *
     * @return \App\Models\Orders
     */
    public function create(array $data)
    {
        $order = $this->orderRepo->create($data);
        if ($order) {
            $data['order_id'] = $order->id;

            $orderDetails = $this->dataOrderDetails($data);
            $order->orderDetails()->createMany($orderDetails);
        }

        return $order;
    }

    /**
     * Retrieve all topics.
     */
    public function getAll(array $filters = [], ?int $perPage = null): LengthAwarePaginator|Collection
    {
        return $this->orderRepo->getAll($filters, $perPage);
    }

    public function getById(int $id): Orders
    {
        return $this->orderRepo->getById($id);
    }

    public function update(int $id, array $data): bool
    {
        $order = $this->orderRepo->update($id, $data);
        if ($order) {
            $data['order_id'] = $id;

            $orderDetails = $this->dataOrderDetails($data);
            $order->orderDetails()->delete();
            $order->orderDetails()->createMany($orderDetails);
        }

        return true;
    }

    public function delete(int $id): bool
    {
        return $this->orderRepo->delete($id);
    }

    public function getColumns(): array
    {
        return [
            ['field' => 'id', 'label' => '#'],
            ['field' => 'name', 'label' => __('admin.orders.name')],
            ['field' => 'phone', 'label' => __('admin.orders.phone')],
            ['field' => 'email', 'label' => __('admin.orders.email')],
            ['field' => 'address', 'label' => __('admin.orders.address')],
            ['field' => 'order_status', 'label' => __('admin.orders.status'), 'render' => true],
            ['field' => 'p_status', 'label' => __('admin.orders.payment_status'), 'render' => true],
            ['field' => 'p_method', 'label' => __('admin.orders.payment_method'), 'render' => true],
            ['field' => 'total_amount', 'label' => __('admin.orders.total')],
        ];
    }

    public function getPaymentMethod(): array
    {
        return PaymentMethod::cases();
    }

    public function getPaymentStatus(): array
    {
        return PaymentStatus::cases();
    }

    private function dataOrderDetails(array $data): array
    {
        $orderDetails = [];
        if (isset($data['products']) && is_array($data['products'])) {
            foreach ($data['products'] as $product) {
                $orderDetails[] = [
                    'order_id' => $data['order_id'],
                    'product_id' => $product['id'],
                    'quantity' => $product['quantity'],
                    'price' => $product['price'],
                    'sub_total' => $product['sub_total'] ?? 0,
                ];
            }

            return $orderDetails;
        }

        return [];
    }
}
