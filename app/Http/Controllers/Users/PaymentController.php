<?php

namespace App\Http\Controllers\Users;

use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Users\Payments\StoreRequest;
use App\Models\Orders;
use App\Services\Payment\Exceptions\PaymentConfigurationException;
use App\Services\Payment\MoMoService;
use App\Services\Payment\PaymentService;
use App\Services\Payment\VNPayService;
use App\Services\Users\OrderCancellationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class PaymentController extends Controller
{
    public function __construct(
        protected PaymentService $paymentService,
        protected MoMoService $momoService,
        protected VNPayService $vnPayService,
        protected OrderCancellationService $cancellation,
    ) {}

    /**
     * Payment page
     */
    public function index($id)
    {
        if (! auth()->check()) {
            return redirect()->route('login');
        }

        $order = Orders::where('id', $id)
            ->where('user_id', auth()->id())
            ->first();

        if (! $order) {
            return redirect()->route('index')->with('error', 'Không tìm thấy đơn hàng.');
        }

        if ($order->payment_status->value === PaymentStatus::CONFIRM->value) {
            return redirect()->route('order.success', $order->id);
        }

        if (in_array($order->payment_status->value, [
            PaymentStatus::CANCELLED->value,
            PaymentStatus::DELETED->value,
        ])) {
            return redirect()->route('order.show', $order->id)
                ->with('error', 'Đơn hàng này đã bị hủy.');
        }

        $order->load('orderDetails.product');
        $paymentMethods = PaymentMethod::enabledCases();

        return view('users.pages.payment.index', compact('order', 'paymentMethods'));
    }

    /**
     * handle submit payment
     */
    public function submit(StoreRequest $request, int $id)
    {
        $validated = $request->validated();

        try {
            $order = Orders::where('id', $id)
                ->where('user_id', auth()->id())
                ->first();

            if (! $order) {
                return redirect()->route('index')->with('error', 'Không tìm thấy đơn hàng.');
            }

            if ($order->payment_status->value === PaymentStatus::CONFIRM->value) {
                return redirect()->route('order.success', $order->id);
            }

            if (in_array($order->payment_status->value, [
                PaymentStatus::CANCELLED->value,
                PaymentStatus::DELETED->value,
            ])) {
                return redirect()->route('order.show', $order->id)
                    ->with('error', 'Đơn hàng này đã bị hủy.');
            }

            $order->update([
                'payment_method' => $validated['payment_method'],
            ]);

            // Build payment URL (COD → success route, MoMo/VNPay → external URL)
            $paymentUrl = $this->paymentService->buildPaymentGateway($order);

            if (str_starts_with($paymentUrl, 'http')) {
                return redirect()->away($paymentUrl);
            }

            return redirect($paymentUrl);
        } catch (\Throwable $th) {
            return redirect()->route('order.show', $id)
                ->with('error', 'Có lỗi xảy ra khi xử lý thanh toán.');
        }
    }

    public function bankTransfer(int $id)
    {
        abort_unless(PaymentMethod::BANK_TRANSFER->isEnabled(), 404);

        $order = Orders::where('id', $id)
            ->where('user_id', auth()->id())
            ->with('orderDetails.product')
            ->firstOrFail();

        return view('users.pages.payment.bank-transfer', compact('order'));
    }

    /**
     * MoMo IPN (POST). The only place, together with the VNPay IPN, that confirms a payment.
     */
    public function momoIpn(Request $request): JsonResponse
    {
        abort_unless(PaymentMethod::MOMO->isEnabled(), 404);

        [$status, $message] = $this->momoService->handleIpn($request->all());

        return response()->json(['message' => $message], $status);
    }

    /**
     * VNPay IPN (GET per VNPay spec; POST kept for compatibility).
     */
    public function vnpayIpn(Request $request): JsonResponse
    {
        abort_unless(PaymentMethod::VNPAY->isEnabled(), 404);

        return response()->json($this->vnPayService->handleIpn($request->all()));
    }

    /**
     * MoMo return URL: verifies the signature and the order owner, then only displays the result.
     */
    public function momoReturn(Request $request): RedirectResponse
    {
        abort_unless(PaymentMethod::MOMO->isEnabled(), 404);

        $data = $request->query();
        $order = Orders::query()->where('order_number', (string) ($data['orderId'] ?? ''))->first();

        if (! $order || ! $this->isVerified(fn () => $this->momoService->verifySignature($data))) {
            return redirect()->route('index')->with('error', 'Thông tin thanh toán không hợp lệ.');
        }

        if (! $this->isViewableByCurrentUser($order)) {
            return redirect()->route('index')->with('error', 'Không tìm thấy đơn hàng.');
        }

        return $this->showPaymentResult(
            $order,
            (int) ($data['resultCode'] ?? -1) === 0,
            fn () => $this->momoService->applyIpn($order, $data, 'return'),
        );
    }

    /**
     * MoMo status polling (AJAX, owner only, throttled).
     * Reads the state written by the IPN; asks MoMo only when confirm_on_return is enabled, at most every 15s.
     */
    public function momoStatus(string $orderNumber): JsonResponse
    {
        abort_unless(PaymentMethod::MOMO->isEnabled(), 404);

        $order = Orders::query()
            ->where('order_number', $orderNumber)
            ->where('user_id', auth()->id())
            ->firstOrFail();

        if ($this->isPaid($order)) {
            return response()->json(['status' => 'paid', 'redirect_url' => route('order.success', $order->id)]);
        }

        if (! $order->isAwaitingPayment()) {
            return response()->json(['status' => 'failed']);
        }

        if (config('payment.confirm_on_return')) {
            try {
                $result = Cache::remember(
                    'payment:momo:query:'.$order->id,
                    now()->addSeconds(15),
                    fn () => $this->momoService->queryTransaction($order),
                );

                if ((int) ($result['resultCode'] ?? -1) === 0) {
                    $this->momoService->applyIpn($order, $result, 'query');

                    if ($this->isPaid($order)) {
                        return response()->json(['status' => 'paid', 'redirect_url' => route('order.success', $order->id)]);
                    }
                }
            } catch (\Throwable $e) {
                Log::error('[MoMo] Query exception: '.$e->getMessage());
            }
        }

        return response()->json(['status' => 'pending']);
    }

    /**
     * VNPay return URL: signature + TxnRef of this order + owner, then only displays the result.
     */
    public function success(Request $request, int $id): RedirectResponse
    {
        abort_unless(PaymentMethod::VNPAY->isEnabled(), 404);

        $order = Orders::find($id);
        $data = $request->query();

        if (! $order || ! $request->has('vnp_ResponseCode')) {
            return redirect()->route('index')->with('error', 'Không tìm thấy thông tin thanh toán.');
        }

        if (! $this->isVerified(fn () => $this->vnPayService->verifyReturnFor($order, $data))) {
            return redirect()->route('index')->with('error', 'Thông tin thanh toán không hợp lệ.');
        }

        if (! $this->isViewableByCurrentUser($order)) {
            return redirect()->route('index')->with('error', 'Không tìm thấy đơn hàng.');
        }

        $gatewaySuccess = ($data['vnp_ResponseCode'] ?? '') === '00'
            && ($data['vnp_TransactionStatus'] ?? '00') === '00';

        return $this->showPaymentResult(
            $order,
            $gatewaySuccess,
            fn () => $this->vnPayService->applyIpn($order, $data, 'return'),
        );
    }

    /**
     * Customer abandons the payment: cancels the own order if it is still awaiting payment
     * (stock and coupon restored once).
     */
    public function fail(int $id): RedirectResponse
    {
        $order = Orders::query()->whereKey($id)->where('user_id', auth()->id())->first();

        if (! $order) {
            return redirect()->route('index')->with('error', 'Không tìm thấy đơn hàng.');
        }

        $this->cancellation->cancel($order, 'customer abandoned payment');

        return redirect()->route('order.show', $order->id)
            ->with('error', 'Thanh toán không thành công. Vui lòng thử lại.');
    }

    /**
     * Redirect according to the stored order state. The return URL confirms the payment itself only
     * when payment.confirm_on_return is enabled, and then through the same checks as the IPN.
     */
    private function showPaymentResult(Orders $order, bool $gatewaySuccess, callable $confirm): RedirectResponse
    {
        if ($gatewaySuccess && config('payment.confirm_on_return') && $order->isAwaitingPayment()) {
            $confirm();
        }

        if ($this->isPaid($order)) {
            return redirect()->route('order.success', $order->id)->with('success', 'Thanh toán thành công!');
        }

        if (! $order->isAwaitingPayment()) {
            return redirect()->route('order.show', $order->id)->with('error', 'Đơn hàng này đã bị hủy.');
        }

        if ($gatewaySuccess) {
            return redirect()->route('order.show', $order->id)
                ->with('success', 'Đã nhận kết quả thanh toán, hệ thống đang chờ cổng thanh toán xác nhận.');
        }

        return redirect()->route('order.show', $order->id)
            ->with('error', 'Thanh toán không thành công. Bạn có thể thử thanh toán lại.');
    }

    private function isPaid(Orders $order): bool
    {
        return in_array($order->payment_status, [
            PaymentStatus::CONFIRM,
            PaymentStatus::DELIVERING,
            PaymentStatus::COMPLETE,
        ], true);
    }

    /**
     * Guests may see the result (the session can expire at the gateway); a logged in user only their own order.
     */
    private function isViewableByCurrentUser(Orders $order): bool
    {
        return ! auth()->check() || (int) $order->user_id === (int) auth()->id();
    }

    private function isVerified(callable $check): bool
    {
        try {
            return (bool) $check();
        } catch (PaymentConfigurationException $e) {
            Log::critical('[Payment] '.$e->getMessage());

            return false;
        }
    }
}
