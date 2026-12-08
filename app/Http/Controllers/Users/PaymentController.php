<?php

namespace App\Http\Controllers\Users;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Factories\PaymentGateFactory;
use App\Http\Controllers\Controller;
use App\Http\Requests\Users\Payments\StoreRequest;
use App\Jobs\ProcessIPNJob;
use App\Models\Orders;
use App\Models\PaymentTransaction;
use App\Services\Payment\MoMoService;
use App\Services\Payment\PaymentService;
use App\Services\Payment\VNPayService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class PaymentController extends Controller
{
    public function __construct(
        protected PaymentService $paymentService,
        protected PaymentGateFactory $paymentGateFactory,
        protected MoMoService $momoService,
        protected VNPayService $vnPayService,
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
        $paymentMethods = PaymentMethod::cases();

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
        $order = Orders::where('id', $id)
            ->where('user_id', auth()->id())
            ->with('orderDetails.product')
            ->firstOrFail();

        return view('users.pages.payment.bank-transfer', compact('order'));
    }

    /**
     * MoMo IPN — verify signature, dispatch job, return 200 ngay
     */
    public function momoIpn(Request $request)
    {
        $data = $request->all();

        // find order
        $order = Orders::where('order_number', $data['orderId'] ?? '')->first();

        if (! $order) {
            Log::warning('[MoMo IPN] Order not found', ['orderId' => $data['orderId'] ?? '']);

            return response()->json(['message' => 'Order not found'], 400);
        }

        // Verify signature
        if (! $this->momoService->verifySignature($data)) {
            Log::warning('[MoMo IPN] Invalid signature', ['order' => $order->id]);

            return response()->json(['message' => 'Invalid signature'], 400);
        }

        // Idempotency check
        $alreadyPaid = $order->paymentTransactions()
            ->where('gateway', 'momo')
            ->where('status', 'paid')
            ->exists();

        if ($alreadyPaid) {
            return response()->json(['message' => 'Already processed'], 200);
        }

        // Dispatch job
        ProcessIPNJob::dispatch($order->id, 'momo', $data);

        return response()->json(['message' => 'OK'], 200);
    }

    /**
     * VNPay IPN
     */
    public function vnpayIpn(Request $request)
    {
        $data = $request->all();

        if (! $this->vnPayService->verifySignature($data)) {
            return response()->json(['RspCode' => '97', 'Message' => 'Invalid signature'], 200);
        }

        $txnRef = $data['vnp_TxnRef'] ?? '';
        $orderId = $this->vnPayService->parseOrderId($txnRef);

        if (! $orderId) {
            return response()->json(['RspCode' => '01', 'Message' => 'Order not found'], 200);
        }

        $order = Orders::find($orderId);
        if (! $order) {
            return response()->json(['RspCode' => '01', 'Message' => 'Order not found'], 200);
        }

        // Idempotency check
        if ($order->payment_status === PaymentStatus::CONFIRM) {
            return response()->json(['RspCode' => '02', 'Message' => 'Already confirmed'], 200);
        }

        // Dispatch job
        ProcessIPNJob::dispatch($order->id, 'vnpay', $data);

        return response()->json(['RspCode' => '00', 'Message' => 'Confirm success'], 200);
    }

    /**
     * MoMo return URL
     */
    public function momoReturn(Request $request)
    {
        try {
            $data = $request->all();
            $orderNumber = $data['orderId'] ?? '';
            $resultCode = (int) ($data['resultCode'] ?? -1);

            $order = Orders::where('order_number', $orderNumber)->first();

            if (! $order) {
                return redirect()->route('index')->with('error', 'Không tìm thấy đơn hàng.');
            }

            if ($resultCode === 0) {
                return redirect()->route('order.success', $order->id)
                    ->with('success', 'Thanh toán MoMo thành công!');
            }

            // Thất bại
            $order->update([
                'payment_status' => PaymentStatus::CANCELLED->value,
                'status' => OrderStatus::CANCEL->value,
            ]);

            PaymentTransaction::create([
                'order_id' => $order->id,
                'gateway' => 'momo',
                'gateway_transaction_id' => $data['transId'] ?? null,
                'request_id' => $data['requestId'] ?? null,
                'amount' => $data['amount'] ?? $order->total,
                'status' => 'failed',
                'result_code' => $resultCode,
                'message' => $data['message'] ?? 'Payment failed',
                'raw_response' => $data,
                'type' => 'return',
            ]);

            return redirect()->route('order.show', $order->id)
                ->with('error', 'Thanh toán MoMo thất bại. Vui lòng thử lại.');
        } catch (\Exception $e) {
            return redirect()->route('order.show', $order->id)
                ->with('error', 'Có lỗi xảy ra. Vui lòng thử lại.');
        }
    }

    /**
     * MoMo status polling — AJAX
     */
    public function momoStatus(Request $request, string $uuid)
    {
        $order = Orders::where('uuid', $uuid)
            ->orWhere('order_number', $uuid)
            ->firstOrFail();

        // Check IPN đã xử lý chưa
        $paidTx = $order->paymentTransactions()
            ->where('gateway', 'momo')
            ->where('status', 'paid')
            ->first();

        if ($paidTx) {
            return response()->json([
                'status' => 'paid',
                'redirect_url' => route('order.success', $order->id),
            ]);
        }

        $failedTx = $order->paymentTransactions()
            ->where('gateway', 'momo')
            ->where('status', 'failed')
            ->where('type', 'ipn')
            ->first();

        if ($failedTx) {
            return response()->json(['status' => 'failed']);
        }

        // Query trực tiếp MoMo (fallback)
        try {
            $result = $this->momoService->queryTransaction($order);
            $resultCode = (int) ($result['resultCode'] ?? -1);

            if ($resultCode === 0) {
                PaymentTransaction::create([
                    'order_id' => $order->id,
                    'gateway' => 'momo',
                    'gateway_transaction_id' => $result['transId'] ?? null,
                    'amount' => $result['amount'] ?? $order->total,
                    'status' => 'paid',
                    'result_code' => $resultCode,
                    'message' => $result['message'] ?? null,
                    'raw_response' => $result,
                    'type' => 'query',
                ]);

                $order->update([
                    'payment_status' => PaymentStatus::CONFIRM->value,
                    'status' => OrderStatus::PROCESS->value,
                ]);

                return response()->json([
                    'status' => 'paid',
                    'redirect_url' => route('order.success', $order->id),
                ]);
            }

            if (in_array($resultCode, [1006, 1002, 1003])) {
                return response()->json(['status' => 'failed']);
            }
        } catch (\Throwable $e) {
            Log::error('[MoMo] Query exception: '.$e->getMessage());
        }

        return response()->json(['status' => 'pending']);
    }

    /**
     * VNPay return URL
     */
    public function success(Request $request, int $id)
    {
        $order = Orders::find($id);

        if (! $order) {
            return redirect()->route('index')->with('error', 'Không tìm thấy đơn hàng.');
        }

        if (! $request->has('vnp_ResponseCode')) {
            return redirect()->route('order.show', $id)
                ->with('error', 'Không tìm thấy thông tin trả về.');
        }

        $data = $request->all();

        if (! $this->vnPayService->verifySignature($data)) {
            return redirect()->route('order.show', $id)
                ->with('error', 'Chữ ký không hợp lệ.');
        }

        $responseCode = $data['vnp_ResponseCode'] ?? '';

        if ($responseCode !== '00') {
            $order->update([
                'payment_status' => PaymentStatus::CANCELLED->value,
                'status' => OrderStatus::CANCEL->value,
            ]);

            PaymentTransaction::create([
                'order_id' => $order->id,
                'gateway' => 'vnpay',
                'gateway_transaction_id' => $data['vnp_TransactionNo'] ?? null,
                'request_id' => $data['vnp_TxnRef'] ?? null,
                'amount' => (int) ($data['vnp_Amount'] ?? 0) / 100,
                'status' => 'failed',
                'result_code' => $responseCode,
                'message' => 'Thanh toán thất bại',
                'raw_response' => $data,
                'type' => 'return',
            ]);

            return redirect()->route('order.show', $id)
                ->with('error', 'Thanh toán VNPay thất bại.');
        }

        // Success
        $alreadyPaid = $order->paymentTransactions()
            ->where('gateway', 'vnpay')
            ->where('status', 'paid')
            ->exists();

        if (! $alreadyPaid && $order->payment_status->value === PaymentStatus::PROCESS->value) {
            PaymentTransaction::create([
                'order_id' => $order->id,
                'gateway' => 'vnpay',
                'gateway_transaction_id' => $data['vnp_TransactionNo'] ?? null,
                'request_id' => $data['vnp_TxnRef'] ?? null,
                'amount' => (int) ($data['vnp_Amount'] ?? 0) / 100,
                'status' => 'paid',
                'result_code' => '00',
                'message' => 'Thanh toán thành công',
                'raw_response' => $data,
                'type' => 'return',
            ]);

            $order->update([
                'payment_status' => PaymentStatus::CONFIRM->value,
                'status' => OrderStatus::PROCESS->value,
            ]);
        }

        return redirect()->route('order.success', $id)
            ->with('success', 'Thanh toán thành công!');
    }

    /**
     * Fail page
     */
    public function fail(int $id)
    {
        $order = Orders::find($id);

        if ($order && $order->payment_status->value === PaymentStatus::PROCESS->value) {
            $order->update([
                'payment_status' => PaymentStatus::CANCELLED->value,
                'status' => OrderStatus::CANCEL->value,
            ]);
        }

        return redirect()->route('order.show', $id)
            ->with('error', 'Thanh toán không thành công. Vui lòng thử lại.');
    }
}
