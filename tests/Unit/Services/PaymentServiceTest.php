<?php

namespace Tests\Unit\Services;

use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Factories\PaymentGateFactory;
use App\Models\Orders;
use App\Services\Payment\Contract\PaymentInterface;
use App\Services\Payment\PaymentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PaymentServiceUnitTest extends TestCase
{
    use RefreshDatabase;

    private PaymentService $paymentService;

    private PaymentGateFactory $factory;

    protected function setUp(): void
    {
        parent::setUp();
        $this->factory = new PaymentGateFactory;
        $this->paymentService = new PaymentService($this->factory);
    }

    public function test_build_payment_gateway_tra_ve_success_url_cho_cod(): void
    {
        $order = Orders::factory()->create([
            'payment_method' => PaymentMethod::COD->value,
        ]);

        $result = $this->paymentService->buildPaymentGateway($order);

        $this->assertStringContainsString('/order/success', $result);
    }

    public function test_build_payment_gateway_cap_nhat_payment_status_cho_cod(): void
    {
        $order = Orders::factory()->create([
            'payment_method' => PaymentMethod::COD->value,
            'payment_status' => PaymentStatus::PROCESS->value,
        ]);

        $this->paymentService->buildPaymentGateway($order);

        $order->refresh();
        $this->assertEquals(PaymentStatus::CONFIRM, $order->payment_status);
    }

    public function test_build_payment_gateway_tra_ve_bank_info_url(): void
    {
        $order = Orders::factory()->create([
            'payment_method' => PaymentMethod::BANK_TRANSFER->value,
        ]);

        $result = $this->paymentService->buildPaymentGateway($order);

        $this->assertStringContainsString('/payment/'.$order->id.'/bank-transfer', $result);
    }

    public function test_build_payment_gateway_goi_gateway_cho_momo(): void
    {
        $mockGateway = $this->createMock(PaymentInterface::class);
        $mockGateway->method('buildPaymentUrl')
            ->willReturn('https://momo.vn/pay?token=abc');

        $mockFactory = $this->createMock(PaymentGateFactory::class);
        $mockFactory->method('make')
            ->with('momo')
            ->willReturn($mockGateway);

        $paymentService = new PaymentService($mockFactory);
        $order = Orders::factory()->create([
            'payment_method' => PaymentMethod::MOMO,
        ]);

        $result = $paymentService->buildPaymentGateway($order);

        $this->assertEquals('https://momo.vn/pay?token=abc', $result);
    }

    public function test_build_payment_gateway_goi_gateway_cho_vnpay(): void
    {
        $mockGateway = $this->createMock(PaymentInterface::class);
        $mockGateway->method('buildPaymentUrl')
            ->willReturn('https://vnpay.vn/pay?token=xyz');

        $mockFactory = $this->createMock(PaymentGateFactory::class);
        $mockFactory->method('make')
            ->with('vnpay')
            ->willReturn($mockGateway);

        $paymentService = new PaymentService($mockFactory);
        $order = Orders::factory()->create([
            'payment_method' => PaymentMethod::VNPAY,
        ]);

        $result = $paymentService->buildPaymentGateway($order);

        $this->assertEquals('https://vnpay.vn/pay?token=xyz', $result);
    }

    public function test_verify_ipn_signature_tra_ve_false_cho_cod(): void
    {
        $order = Orders::factory()->create([
            'payment_method' => PaymentMethod::COD,
        ]);

        $result = $this->paymentService->verifyIpnSignature($order, ['data' => 'test']);

        $this->assertFalse($result);
    }

    public function test_verify_ipn_signature_tra_ve_false_cho_bank_transfer(): void
    {
        $order = Orders::factory()->create([
            'payment_method' => PaymentMethod::BANK_TRANSFER,
        ]);

        $result = $this->paymentService->verifyIpnSignature($order, ['data' => 'test']);

        $this->assertFalse($result);
    }

    public function test_verify_ipn_signature_goi_gateway_cho_momo(): void
    {
        $mockGateway = $this->createMock(PaymentInterface::class);
        $mockGateway->method('verifySignature')
            ->with(['data' => 'test'])
            ->willReturn(true);

        $mockFactory = $this->createMock(PaymentGateFactory::class);
        $mockFactory->method('make')
            ->with('momo')
            ->willReturn($mockGateway);

        $paymentService = new PaymentService($mockFactory);
        $order = Orders::factory()->create([
            'payment_method' => PaymentMethod::MOMO,
        ]);

        $result = $paymentService->verifyIpnSignature($order, ['data' => 'test']);

        $this->assertTrue($result);
    }

    public function test_verify_ipn_signature_goi_gateway_cho_vnpay(): void
    {
        $mockGateway = $this->createMock(PaymentInterface::class);
        $mockGateway->method('verifySignature')
            ->with(['data' => 'test'])
            ->willReturn(false);

        $mockFactory = $this->createMock(PaymentGateFactory::class);
        $mockFactory->method('make')
            ->with('vnpay')
            ->willReturn($mockGateway);

        $paymentService = new PaymentService($mockFactory);
        $order = Orders::factory()->create([
            'payment_method' => PaymentMethod::VNPAY,
        ]);

        $result = $paymentService->verifyIpnSignature($order, ['data' => 'test']);

        $this->assertFalse($result);
    }

    public function test_supports_ipn_tra_ve_true_cho_momo(): void
    {
        $order = Orders::factory()->create([
            'payment_method' => PaymentMethod::MOMO,
        ]);

        $result = $this->paymentService->supportsIpn($order);

        $this->assertTrue($result);
    }

    public function test_supports_ipn_tra_ve_true_cho_vnpay(): void
    {
        $order = Orders::factory()->create([
            'payment_method' => PaymentMethod::VNPAY,
        ]);

        $result = $this->paymentService->supportsIpn($order);

        $this->assertTrue($result);
    }

    public function test_supports_ipn_tra_ve_false_cho_cod(): void
    {
        $order = Orders::factory()->create([
            'payment_method' => PaymentMethod::COD,
        ]);

        $result = $this->paymentService->supportsIpn($order);

        $this->assertFalse($result);
    }

    public function test_supports_ipn_tra_ve_false_cho_bank_transfer(): void
    {
        $order = Orders::factory()->create([
            'payment_method' => PaymentMethod::BANK_TRANSFER,
        ]);

        $result = $this->paymentService->supportsIpn($order);

        $this->assertFalse($result);
    }
}
