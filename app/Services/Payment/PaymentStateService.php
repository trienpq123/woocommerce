<?php

namespace App\Services\Payment;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\AdminNotification;
use App\Models\Orders;
use App\Models\PaymentTransaction;
use App\Services\Users\OrderCancellationService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * The only place that writes the payment state of an order coming from a gateway.
 *
 * Every transition runs in a transaction on the locked order row and only leaves
 * PaymentStatus::PROCESS (awaiting payment). Replays of the same gateway transaction are no-ops.
 * Side effects run after commit.
 */
class PaymentStateService
{
    public function __construct(protected OrderCancellationService $cancellation) {}

    /**
     * @param  int  $amount  amount confirmed by the gateway, integer VND (VNPay: vnp_Amount / 100)
     * @param  string  $type  ipn | return | query (where the confirmation came from)
     */
    public function markPaid(Orders $order, string $gateway, ?string $txnId, int $amount, array $payload, string $type = 'ipn'): PaymentStateResult
    {
        $result = DB::transaction(function () use ($order, $gateway, $txnId, $amount, $payload, $type) {
            $locked = Orders::query()->whereKey($order->id)->lockForUpdate()->first();

            if (! $locked) {
                return PaymentStateResult::ORDER_NOT_FOUND;
            }

            if ($this->transactionAlreadyRecorded($gateway, $txnId)) {
                return PaymentStateResult::ALREADY_PROCESSED;
            }

            if ($amount !== $locked->payableAmount()) {
                Log::warning('[Payment] Amount mismatch', [
                    'order' => $locked->id,
                    'gateway' => $gateway,
                    'expected' => $locked->payableAmount(),
                    'received' => $amount,
                ]);

                return PaymentStateResult::AMOUNT_MISMATCH;
            }

            if (! $locked->isAwaitingPayment()) {
                if ($locked->payment_status === PaymentStatus::CANCELLED || $locked->payment_status === PaymentStatus::DELETED) {
                    // Money was taken for an order that is already cancelled (stock/coupon released): keep a record for refund.
                    $this->record($locked, $gateway, $txnId, $amount, PaymentTransaction::STATUS_NEEDS_REFUND, $this->gatewayCode($payload), 'Paid after order was cancelled', $payload, $type);
                    Log::critical('[Payment] Paid callback for a cancelled order, refund required', [
                        'order' => $locked->id,
                        'gateway' => $gateway,
                        'txn' => $txnId,
                    ]);

                    return PaymentStateResult::NEEDS_REFUND;
                }

                return PaymentStateResult::ALREADY_PROCESSED;
            }

            $this->record($locked, $gateway, $txnId, $amount, PaymentTransaction::STATUS_PAID, $this->gatewayCode($payload), 'Payment successful', $payload, $type);

            $locked->update([
                'payment_status' => PaymentStatus::CONFIRM->value,
                'status' => OrderStatus::PROCESS->value,
            ]);

            DB::afterCommit(fn () => $this->afterPaid($locked, $gateway));

            return PaymentStateResult::PAID;
        }, 3);

        $order->refresh();

        return $result;
    }

    /**
     * Payment failed at the gateway: cancel the order (stock + coupon restored) if it is still awaiting payment.
     */
    public function markFailed(
        Orders $order,
        string $gateway,
        ?string $txnId,
        int $amount,
        array $payload,
        ?string $resultCode = null,
        ?string $message = null,
        string $type = 'ipn',
    ): PaymentStateResult {
        $result = DB::transaction(function () use ($order, $gateway, $txnId, $amount, $payload, $resultCode, $message, $type) {
            $locked = Orders::query()->whereKey($order->id)->lockForUpdate()->first();

            if (! $locked) {
                return PaymentStateResult::ORDER_NOT_FOUND;
            }

            if ($this->transactionAlreadyRecorded($gateway, $txnId) || ! $locked->isAwaitingPayment()) {
                return PaymentStateResult::ALREADY_PROCESSED;
            }

            $this->record($locked, $gateway, $txnId, $amount, PaymentTransaction::STATUS_FAILED, $resultCode, $message ?? 'Payment failed', $payload, $type);
            $this->cancellation->cancelLocked($locked, "{$gateway} payment failed");

            return PaymentStateResult::FAILED;
        }, 3);

        $order->refresh();

        return $result;
    }

    /**
     * A gateway transaction id that already produced a final record must not be applied again.
     * Works without a unique index (the order row lock serialises callbacks of the same order).
     */
    private function transactionAlreadyRecorded(string $gateway, ?string $txnId): bool
    {
        if ($txnId === null || $txnId === '') {
            return false;
        }

        return PaymentTransaction::query()
            ->where('gateway', $gateway)
            ->where('gateway_transaction_id', $txnId)
            ->whereIn('status', [
                PaymentTransaction::STATUS_PAID,
                PaymentTransaction::STATUS_FAILED,
                PaymentTransaction::STATUS_NEEDS_REFUND,
            ])
            ->exists();
    }

    /** Result code exactly as the gateway sent it (MoMo: resultCode, VNPay: vnp_ResponseCode). */
    private function gatewayCode(array $payload): string
    {
        return (string) ($payload['resultCode'] ?? $payload['vnp_ResponseCode'] ?? '00');
    }

    private function record(Orders $order, string $gateway, ?string $txnId, int $amount, string $status, ?string $resultCode, ?string $message, array $payload, string $type): PaymentTransaction
    {
        return PaymentTransaction::create([
            'order_id' => $order->id,
            'gateway' => $gateway,
            'gateway_transaction_id' => $txnId !== '' ? $txnId : null,
            'request_id' => $payload['requestId'] ?? $payload['vnp_TxnRef'] ?? null,
            'amount' => max(0, $amount),
            'status' => $status,
            'result_code' => $resultCode,
            'message' => $message !== null ? mb_substr($message, 0, 255) : null,
            'raw_response' => $payload,
            'type' => $type,
            'gateway_ip' => app()->runningInConsole() ? null : request()->ip(),
        ]);
    }

    private function afterPaid(Orders $order, string $gateway): void
    {
        Log::info('[Payment] Order paid', ['order' => $order->id, 'gateway' => $gateway]);

        try {
            AdminNotification::create([
                'type' => 'order_paid',
                'title' => 'Đơn hàng #'.$order->order_number.' đã thanh toán',
                'body' => 'Thanh toán qua '.strtoupper($gateway).' đã được xác nhận.',
                'icon' => 'mdi mdi-cash-check',
                'color' => 'bg-success',
                'url' => route('admin.orders.show', $order->id),
                'related_id' => $order->id,
            ]);
        } catch (\Throwable $e) {
            Log::warning('[Payment] Admin notification failed: '.$e->getMessage());
        }
    }
}
