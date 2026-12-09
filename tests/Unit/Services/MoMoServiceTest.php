<?php

namespace Tests\Unit\Services;

use App\Models\Orders;
use App\Models\PaymentTransaction;
use App\Services\Payment\MoMoService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class MoMoServiceTest extends TestCase
{
    use RefreshDatabase;

    private MoMoService $service;

    private const ACCESS_KEY = 'TEST_ACCESS_KEY';

    private const SECRET_KEY = 'TEST_SECRET_KEY';

    private const PARTNER_CODE = 'MOMO_TEST';

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'payment.momo.partner_code' => self::PARTNER_CODE,
            'payment.momo.access_key' => self::ACCESS_KEY,
            'payment.momo.secret_key' => self::SECRET_KEY,
            'payment.momo.endpoint' => 'https://test-payment.momo.vn/v2/gateway/api/create',
            'payment.momo.redirect_url' => 'http://localhost/payment/momo/return',
            'payment.momo.ipn_url' => 'http://localhost/payment/momo/ipn',
        ]);

        $this->service = new MoMoService;
    }

    public function test_verify_signature_with_valid_signature_returns_true(): void
    {
        // Arrange
        $data = $this->buildValidIpnData(resultCode: 0);

        // Act
        $result = $this->service->verifySignature($data);

        // Assert
        $this->assertTrue($result);
    }

    public function test_verify_signature_with_invalid_signature_returns_false(): void
    {
        // Arrange
        $data = $this->buildValidIpnData(resultCode: 0);
        $data['signature'] = 'fake_signature_from_attacker_abc123';

        // Act
        $result = $this->service->verifySignature($data);

        // Assert
        $this->assertFalse($result);
    }

    public function test_verify_signature_when_amount_is_tampered_returns_false(): void
    {
        // Arrange
        $data = $this->buildValidIpnData(resultCode: 0, amount: 100000);

        // Kẻ tấn công sửa amount sau khi payload đã được ký
        $data['amount'] = 1;

        // Act
        $result = $this->service->verifySignature($data);

        // Assert:
        $this->assertFalse($result);
    }

    public function test_verify_signature_when_result_code_is_tampered_returns_false(): void
    {
        // Arrange: Build IPN with resultCode = 1001 (payment failed)
        $data = $this->buildValidIpnData(resultCode: 1001);

        // Attacker change resultCode thành 0 (success)
        $data['resultCode'] = 0;

        // Act
        $result = $this->service->verifySignature($data);

        // Assert
        $this->assertFalse($result);
    }

    public function test_verify_signature_when_signature_field_is_missing_returns_false(): void
    {
        // Arrange
        $data = $this->buildValidIpnData(resultCode: 0);
        unset($data['signature']);

        // Act
        $result = $this->service->verifySignature($data);

        // Assert
        $this->assertFalse($result);
    }

    public function test_verify_signature_with_empty_data_returns_false_and_does_not_crash(): void
    {
        // Act
        $result = $this->service->verifySignature([]);

        // Assert
        $this->assertFalse($result);
    }

    public function test_build_payment_url_success_returns_pay_url(): void
    {
        // Arrange: Fake HTTP response từ MoMo
        Http::fake([
            'test-payment.momo.vn/*' => Http::response([
                'resultCode' => 0,
                'message' => 'Successful.',
                'payUrl' => 'https://test-payment.momo.vn/pay?t=abc123xyz',
                'deeplink' => 'momo://app?action=payWithApp&isScanQR=false',
            ], 200),
        ]);

        $order = Orders::factory()->create([
            'payment_method' => \App\Enums\PaymentMethod::MOMO->value,
            'total' => 100000,
        ]);

        // Act
        $result = $this->service->buildPaymentUrl($order);

        // Assert
        $this->assertEquals('https://test-payment.momo.vn/pay?t=abc123xyz', $result);

        // Verify HTTP request được gửi đến đúng endpoint
        Http::assertSent(function ($request) {
            return str_contains($request->url(), 'test-payment.momo.vn') &&
                   $request->method() === 'POST';
        });
    }

    public function test_build_payment_url_when_momo_returns_error_returns_empty_string(): void
    {
        // Arrange: Fake MoMo return error
        Http::fake([
            'test-payment.momo.vn/*' => Http::response([
                'resultCode' => 11,
                'message' => 'Invalid access key',
                'payUrl' => null,
            ], 200),
        ]);

        $order = Orders::factory()->create([
            'payment_method' => \App\Enums\PaymentMethod::MOMO->value,
            'total' => 100000,
        ]);

        // Act
        $result = $this->service->buildPaymentUrl($order);

        // Assert
        $this->assertEmpty($result);
    }

    public function test_build_payment_url_when_timeout_returns_empty_string(): void
    {
        // Arrange: Fake HTTP timeout
        Http::fake([
            'test-payment.momo.vn/*' => function () {
                throw new \Illuminate\Http\Client\ConnectionException('Connection timed out');
            },
        ]);

        $order = Orders::factory()->create([
            'payment_method' => \App\Enums\PaymentMethod::MOMO->value,
            'total' => 100000,
        ]);

        // Act:  throw exception
        $result = $this->service->buildPaymentUrl($order);

        // Assert
        $this->assertEmpty($result);
    }

    public function test_build_payment_url_sends_correct_signature_in_request(): void
    {
        // Arrange
        Http::fake([
            'test-payment.momo.vn/*' => Http::response([
                'resultCode' => 0,
                'payUrl' => 'https://momo.vn/pay',
            ], 200),
        ]);

        $order = Orders::factory()->create([
            'payment_method' => \App\Enums\PaymentMethod::MOMO->value,
            'total' => 100000,
        ]);

        // Act
        $this->service->buildPaymentUrl($order);

        // Assert: verify signature field and signature is HMAC-SHA256 (64 hex chars)
        Http::assertSent(function ($request) {
            $body = $request->data();

            return isset($body['signature']) &&
                   strlen($body['signature']) === 64 && // SHA256 = 64 hex chars
                   ctype_xdigit($body['signature']);
        });
    }

    public function test_process_ipn_payment_success_updates_order_to_paid(): void
    {
        // Arrange
        $order = Orders::factory()->create([
            'payment_method' => \App\Enums\PaymentMethod::MOMO->value,
            'payment_status' => \App\Enums\PaymentStatus::PROCESS->value,
            'total' => 100000,
        ]);

        $ipnData = $this->buildValidIpnData(resultCode: 0);
        $ipnData['transId'] = 'MOMO_TRANS_12345';

        // Act
        $this->service->processIpnPayment($order, $ipnData);

        // Assert 1: update order status
        $order->refresh();
        $this->assertEquals(\App\Enums\PaymentStatus::CONFIRM->value, $order->payment_status->value);
        $this->assertEquals(\App\Enums\OrderStatus::PROCESS->value, $order->status->value);

        // Assert 2: PaymentTransaction
        $this->assertDatabaseHas('payment_transactions', [
            'order_id' => $order->id,
            'gateway' => 'momo',
            'gateway_transaction_id' => 'MOMO_TRANS_12345',
            'status' => 'paid',
            'result_code' => 0,
        ]);
    }

    public function test_process_ipn_payment_failure_cancels_order(): void
    {
        // Arrange
        $order = Orders::factory()->create([
            'payment_method' => \App\Enums\PaymentMethod::MOMO->value,
            'payment_status' => \App\Enums\PaymentStatus::PROCESS->value,
        ]);

        $ipnData = $this->buildValidIpnData(resultCode: 1001);

        // Act
        $this->service->processIpnPayment($order, $ipnData);

        // Assert
        $order->refresh();
        $this->assertEquals(\App\Enums\PaymentStatus::CANCELLED->value, $order->payment_status->value);
        $this->assertEquals(\App\Enums\OrderStatus::CANCEL->value, $order->status->value);

        $this->assertDatabaseHas('payment_transactions', [
            'order_id' => $order->id,
            'status' => 'failed',
            'result_code' => 1001,
        ]);
    }

    public function test_process_ipn_payment_idempotency_calls_twice_only_processes_once(): void
    {
        // Arrange
        $order = Orders::factory()->create([
            'payment_method' => \App\Enums\PaymentMethod::MOMO->value,
            'payment_status' => \App\Enums\PaymentStatus::PROCESS->value,
            'total' => 100000,
        ]);

        $ipnData = $this->buildValidIpnData(resultCode: 0);
        $ipnData['transId'] = 'MOMO_TRANS_12345';

        // Act: call 2 times (MoMo retry)
        $this->service->processIpnPayment($order, $ipnData);
        $this->service->processIpnPayment($order, $ipnData);

        // Assert: only one PaymentTransaction created
        $this->assertEquals(1, PaymentTransaction::where('order_id', $order->id)->count());
    }

    private function buildValidIpnData(
        int $resultCode,
        int $amount = 100000,
        string $orderId = 'ORDER_TEST_001'
    ): array {
        $data = [
            'partnerCode' => self::PARTNER_CODE,
            'orderId' => $orderId,
            'requestId' => $orderId.'_req_001',
            'amount' => $amount,
            'orderInfo' => 'Test order',
            'orderType' => 'momo_wallet',
            'transId' => 'TRANS_'.time(),
            'resultCode' => $resultCode,
            'message' => $resultCode === 0 ? 'Successful.' : 'Failed.',
            'payType' => 'qr',
            'responseTime' => time() * 1000,
            'extraData' => '',
        ];

        // Build signature
        $rawHash = implode('&', [
            'accessKey='.self::ACCESS_KEY,
            'amount='.$data['amount'],
            'extraData='.$data['extraData'],
            'message='.$data['message'],
            'orderId='.$data['orderId'],
            'orderInfo='.$data['orderInfo'],
            'orderType='.$data['orderType'],
            'partnerCode='.$data['partnerCode'],
            'payType='.$data['payType'],
            'requestId='.$data['requestId'],
            'responseTime='.$data['responseTime'],
            'resultCode='.$data['resultCode'],
            'transId='.$data['transId'],
        ]);

        $data['signature'] = hash_hmac('sha256', $rawHash, self::SECRET_KEY);

        return $data;
    }
}
