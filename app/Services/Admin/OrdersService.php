<?php

namespace App\Services\Admin;

use App\Contracts\CancelsOrders;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Orders;
use App\Repositories\Contracts\OrdersRepositoryInterface;
use BackedEnum;
use DomainException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrdersService
{
    /** Fields an admin may edit besides the two status fields. */
    public const EDITABLE_FIELDS = ['name', 'phone', 'address', 'province', 'district', 'ward', 'note'];

    /** Payment states that mean money was received. */
    private const PAID_STATES = [PaymentStatus::CONFIRM, PaymentStatus::DELIVERING, PaymentStatus::COMPLETE];

    protected $orderRepo;

    public function __construct(OrdersRepositoryInterface $orderRepo, private CancelsOrders $canceller)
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

    /**
     * Admin edit: only status, payment status, recipient info and note.
     * Order lines (orderDetails), totals, user and payment method are never touched here.
     */
    public function update(int $id, array $data, ?Model $admin = null): Orders
    {
        return DB::transaction(function () use ($id, $data, $admin) {
            $order = $this->orderRepo->findForUpdate($id);

            $fromStatus = $order->status;
            $fromPayment = $order->payment_status;
            $toStatus = isset($data['status']) ? OrderStatus::from((int) $data['status']) : $fromStatus;
            $toPayment = isset($data['payment_status']) ? PaymentStatus::from((int) $data['payment_status']) : $fromPayment;

            // Re-check under the row lock: the FormRequest check ran on unlocked data.
            $errors = self::transitionErrors($fromStatus, $toStatus, $fromPayment, $toPayment);
            if ($fromPayment === PaymentStatus::PROCESS && $toPayment === PaymentStatus::CONFIRM
                && in_array($order->payment_method, [PaymentMethod::MOMO, PaymentMethod::VNPAY], true)) {
                $errors['payment_status'] = __('Đơn thanh toán qua cổng chỉ được xác nhận bởi cổng thanh toán.');
            }
            if ($errors !== []) {
                throw ValidationException::withMessages($errors);
            }

            // Either choice cancels an open order. The canceller writes both statuses itself, so they must not
            // be saved beforehand or it would see a cancelled order and skip restoring stock and coupon.
            $cancelling = $fromStatus === OrderStatus::PROCESS
                && ($toStatus === OrderStatus::CANCEL || $toPayment === PaymentStatus::CANCELLED);

            $fields = Arr::only($data, self::EDITABLE_FIELDS);
            if (! $cancelling && $toPayment !== $fromPayment) {
                $fields['payment_status'] = $toPayment;
            }
            if ($toStatus !== $fromStatus && $toStatus !== OrderStatus::CANCEL) {
                $fields['status'] = $toStatus;
            }

            $order->fill($fields)->save();

            $reason = null;
            if ($cancelling) {
                $reason = $data['cancel_reason'] ?? 'Cancelled by admin';
                $this->canceller->cancel($order, $reason);
                $order->refresh();
            }

            $this->logChange($order, $admin, 'status', $fromStatus, $order->status, $reason);
            $this->logChange($order, $admin, 'payment_status', $fromPayment, $order->payment_status, $reason);

            return $order;
        });
    }

    /**
     * Only cancelled orders without payment transactions can be deleted (hard delete: orders has no soft deletes).
     */
    public function delete(int $id): bool
    {
        return DB::transaction(function () use ($id) {
            $order = $this->orderRepo->findForUpdate($id);

            if ($order->status !== OrderStatus::CANCEL) {
                throw new DomainException(__('Chỉ được xóa đơn đã hủy.'));
            }
            if ($order->paymentTransactions()->exists()) {
                throw new DomainException(__('Không thể xóa đơn đã có giao dịch thanh toán.'));
            }

            return $this->orderRepo->delete($id);
        });
    }

    /**
     * Allowed order status transitions (same-state is always allowed).
     *
     * @return array<int, list<OrderStatus>>
     */
    public static function orderTransitions(): array
    {
        return [
            OrderStatus::PROCESS->value => [OrderStatus::DELIVERED, OrderStatus::CANCEL],
            OrderStatus::DELIVERED->value => [],
            OrderStatus::CANCEL->value => [],
        ];
    }

    /**
     * Allowed payment status transitions (same-state is always allowed).
     * CONFIRM means "paid" (set by IPN); DELETED is never set by admin.
     *
     * @return array<int, list<PaymentStatus>>
     */
    public static function paymentTransitions(): array
    {
        return [
            PaymentStatus::PROCESS->value => [PaymentStatus::CONFIRM, PaymentStatus::CANCELLED],
            PaymentStatus::CONFIRM->value => [PaymentStatus::DELIVERING, PaymentStatus::COMPLETE],
            PaymentStatus::DELIVERING->value => [PaymentStatus::COMPLETE],
            PaymentStatus::COMPLETE->value => [],
            PaymentStatus::CANCELLED->value => [],
            PaymentStatus::DELETED->value => [],
        ];
    }

    /**
     * @return array<string, string> field => message; empty when the change is allowed
     */
    public static function transitionErrors(
        OrderStatus $fromStatus,
        OrderStatus $toStatus,
        ?PaymentStatus $fromPayment,
        PaymentStatus $toPayment,
    ): array {
        $errors = [];

        if ($toStatus !== $fromStatus && ! in_array($toStatus, self::orderTransitions()[$fromStatus->value], true)) {
            $errors['status'] = __('Không thể chuyển trạng thái đơn từ :from sang :to.', [
                'from' => $fromStatus->label(),
                'to' => $toStatus->label(),
            ]);
        }

        if ($toPayment !== $fromPayment
            && ($fromPayment === null || ! in_array($toPayment, self::paymentTransitions()[$fromPayment->value], true))) {
            $errors['payment_status'] = __('Không thể chuyển trạng thái thanh toán từ :from sang :to.', [
                'from' => $fromPayment?->label() ?? '-',
                'to' => $toPayment->label(),
            ]);
        }

        if ($toStatus === OrderStatus::CANCEL) {
            if ($toPayment !== $fromPayment && $toPayment !== PaymentStatus::CANCELLED) {
                $errors['payment_status'] = __('Đơn đã hủy không thể đổi trạng thái thanh toán sang :to.', [
                    'to' => $toPayment->label(),
                ]);
            }
            if ($fromStatus !== OrderStatus::CANCEL && in_array($fromPayment, self::PAID_STATES, true)) {
                $errors['status'] = __('Đơn đã thanh toán không thể hủy tại đây (cần hoàn tiền).');
            }
        }

        return $errors;
    }

    private function logChange(Orders $order, ?Model $admin, string $field, ?BackedEnum $from, ?BackedEnum $to, ?string $reason): void
    {
        if ($from === $to) {
            return;
        }

        activity('orders')
            ->performedOn($order)
            ->causedBy($admin)
            ->event($field.'_changed')
            ->withProperties(array_filter([
                'field' => $field,
                'from' => $from?->value,
                'to' => $to?->value,
                'reason' => $reason,
            ], fn ($v) => $v !== null))
            ->log(sprintf('Order #%d %s: %s -> %s', $order->id, $field, $from?->value ?? 'null', $to?->value ?? 'null'));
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
