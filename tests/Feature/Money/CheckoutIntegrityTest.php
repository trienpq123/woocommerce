<?php

namespace Tests\Feature\Money;

use App\Enums\CouponType;
use App\Enums\ProductStockStatus;
use App\Jobs\OrderConfirmationJob;
use App\Models\CouponUsage;
use App\Models\Orders;
use App\Models\Product;
use App\Models\ProductVariants;
use App\Models\User;
use App\Notifications\OrderConfirmation;
use App\Services\Payment\PaymentService;
use App\Services\Users\CheckoutService;
use App\Services\Users\CouponService;
use App\Services\Users\ProductService;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;

class CheckoutIntegrityTest extends MoneyTestCase
{
    // ─── Stock ──────────────────────────────────────────────────────────────────

    public function test_second_sequential_checkout_of_last_unit_is_rejected_and_stock_never_negative(): void
    {
        $product = $this->makeProduct(['stock_quantity' => 1]);
        $first = User::factory()->create();
        $second = User::factory()->create();

        $this->checkout($first, [$this->cartLine($product, 1)]);

        $this->assertSame(0, (int) $product->fresh()->stock_quantity);
        $this->assertSame(ProductStockStatus::OUT_OF_STOCK->value, $product->fresh()->stock_status->value);

        try {
            $this->checkout($second, [$this->cartLine($product, 1)]);
            $this->fail('Second checkout of the last unit must be rejected.');
        } catch (\InvalidArgumentException) {
        }

        $this->assertSame(0, (int) $product->fresh()->stock_quantity);
        $this->assertSame(1, Orders::count());
    }

    public function test_checkout_quantity_above_stock_is_rejected(): void
    {
        $product = $this->makeProduct(['stock_quantity' => 2]);

        $this->expectException(\InvalidArgumentException::class);

        try {
            $this->checkout(User::factory()->create(), [$this->cartLine($product, 3)]);
        } finally {
            $this->assertSame(2, (int) $product->fresh()->stock_quantity);
            $this->assertSame(0, Orders::count());
        }
    }

    public function test_variant_without_price_inherits_product_price(): void
    {
        $product = $this->makeProduct(['stock_quantity' => 0, 'price' => 100000, 'sale_price' => 90000]);
        $variant = ProductVariants::create([
            'product_id' => $product->id,
            'price' => null,
            'sale_price' => null,
            'stock' => 5,
            'sku' => 'MONEY-VAR-NOPRICE',
        ]);

        $order = $this->checkout(User::factory()->create(), [$this->cartLine($product, 1, 1, $variant->id)]);

        $this->assertDatabaseHas('order_details', [
            'order_id' => $order->id,
            'product_variant_id' => $variant->id,
            'price' => 90000,
        ]);
    }

    public function test_variant_stock_is_decremented_and_last_unit_cannot_be_sold_twice(): void
    {
        $product = $this->makeProduct(['stock_quantity' => 0, 'price' => 100000]);
        $variant = ProductVariants::create([
            'product_id' => $product->id,
            'price' => 150000,
            'sale_price' => 0,
            'stock' => 1,
            'sku' => 'MONEY-VAR-1',
        ]);

        $order = $this->checkout(User::factory()->create(), [$this->cartLine($product, 1, 1, $variant->id)]);

        $this->assertSame(0, (int) $variant->fresh()->stock);
        $this->assertDatabaseHas('order_details', [
            'order_id' => $order->id,
            'product_variant_id' => $variant->id,
            'price' => 150000,
        ]);

        $this->expectException(\InvalidArgumentException::class);
        $this->checkout(User::factory()->create(), [$this->cartLine($product, 1, 1, $variant->id)]);
    }

    public function test_conditional_decrement_refuses_when_row_has_less_stock_than_requested(): void
    {
        // Simulates a lost race: the in-memory model still says 5 but the row only has 1 left.
        $product = $this->makeProduct(['stock_quantity' => 5]);
        Product::whereKey($product->id)->update(['stock_quantity' => 1]);

        try {
            app(ProductService::class)->decrementStock($product, null, 3);
            $this->fail('Decrement beyond the stock in the row must fail.');
        } catch (\InvalidArgumentException) {
        }

        $this->assertSame(1, (int) $product->fresh()->stock_quantity);
    }

    // ─── Atomicity ──────────────────────────────────────────────────────────────

    public function test_failure_midway_rolls_back_order_stock_and_coupon_usage(): void
    {
        Notification::fake();

        $user = User::factory()->create();
        $product = $this->makeProduct(['stock_quantity' => 5]);
        $coupon = $this->makeCoupon(['type' => CouponType::PERCENT->value, 'value' => 10, 'usage_limit' => 10]);

        // Blow up at the very end of the transaction: after order insert, stock decrement and used_count++.
        CouponUsage::creating(function () {
            throw new \RuntimeException('boom');
        });

        try {
            $this->checkout($user, [$this->cartLine($product, 2)], $coupon);
            $this->fail('Checkout should have failed.');
        } catch (\RuntimeException $e) {
            $this->assertStringContainsString('boom', $e->getMessage());
        }

        $this->assertSame(0, Orders::count());
        $this->assertDatabaseCount('order_details', 0);
        $this->assertSame(5, (int) $product->fresh()->stock_quantity);
        $this->assertSame(0, (int) $coupon->fresh()->used_count);
        $this->assertDatabaseCount('coupon_usages', 0);
        Notification::assertNothingSent();
        $this->assertDatabaseCount('admin_notifications', 0);
    }

    public function test_confirmation_mail_and_admin_notification_are_sent_once_after_commit(): void
    {
        Notification::fake();

        $order = $this->checkout(User::factory()->create(), [$this->cartLine($this->makeProduct(), 1)]);

        Notification::assertSentToTimes($order, OrderConfirmation::class, 1);
        $this->assertDatabaseHas('admin_notifications', ['related_id' => $order->id, 'type' => 'order_new']);
    }

    public function test_cod_payment_does_not_dispatch_a_second_confirmation_mail(): void
    {
        Queue::fake();
        Notification::fake();

        $user = User::factory()->create();
        $order = $this->checkout($user, [$this->cartLine($this->makeProduct(), 1)]);

        app(PaymentService::class)->buildPaymentGateway($order->fresh());

        Queue::assertNotPushed(OrderConfirmationJob::class);
        Notification::assertSentToTimes($order, OrderConfirmation::class, 1);
    }

    // ─── Server-side pricing ────────────────────────────────────────────────────

    public function test_checkout_ignores_tampered_cart_price_and_uses_db_price(): void
    {
        $product = $this->makeProduct(['price' => 250000, 'sale_price' => 0]);

        $order = $this->checkout(User::factory()->create(), [$this->cartLine($product, 2, price: 1)]);

        $this->assertEquals(500000, $order->sub_total);
        $this->assertEquals(500000 + 30000, $order->total);
        $this->assertDatabaseHas('order_details', [
            'order_id' => $order->id,
            'price' => 250000,
            'sub_total' => 500000,
        ]);
    }

    public function test_checkout_uses_sale_price_only_when_lower_than_price(): void
    {
        $onSale = $this->makeProduct(['price' => 200000, 'sale_price' => 150000]);
        $bogusSale = $this->makeProduct(['price' => 200000, 'sale_price' => 300000]);

        $order = $this->checkout(User::factory()->create(), [
            $this->cartLine($onSale, 1, price: 1),
            $this->cartLine($bogusSale, 1, price: 1),
        ]);

        $this->assertEquals(350000, $order->sub_total);
    }

    public function test_http_checkout_with_tampered_session_cart_charges_db_price(): void
    {
        // Force the session cart storage (no Redis) so the tampered cart is what the controller reads.
        config(['cache.default' => 'array', 'database.redis.default.host' => null]);
        Notification::fake();

        $user = User::factory()->create();
        $product = $this->makeProduct(['price' => 120000, 'sale_price' => 0, 'stock_quantity' => 5]);

        $response = $this->actingAs($user)
            ->withSession(['cart' => [(string) $product->id => $this->cartLine($product, 2, price: 1)]])
            ->post(route('checkout.store'), [
                'full_name' => 'Tamper',
                'phone_number' => '0900000000',
                'email_address' => 'tamper@example.com',
                'address' => '1 Street',
                'total_amount' => 1,
            ]);

        $order = Orders::firstOrFail();
        $response->assertRedirect(route('payment.index', $order->id));
        $this->assertEquals(240000, $order->sub_total);
        $this->assertEquals(240000 + 30000, $order->total);
        $this->assertSame(3, (int) $product->fresh()->stock_quantity);
    }

    // ─── Coupon usage limit ─────────────────────────────────────────────────────

    public function test_coupon_with_usage_limit_one_cannot_discount_a_second_checkout(): void
    {
        $product = $this->makeProduct(['stock_quantity' => 10]);
        $coupon = $this->makeCoupon(['type' => CouponType::FIXED->value, 'value' => 20000, 'usage_limit' => 1]);

        $first = $this->checkout(User::factory()->create(), [$this->cartLine($product, 1)], $coupon);
        $this->assertEquals(20000, $first->discount_amount);

        try {
            $this->checkout(User::factory()->create(), [$this->cartLine($product, 1)], $coupon);
            $this->fail('Second use of an exhausted coupon must be rejected.');
        } catch (\RuntimeException $e) {
            $this->assertSame(CheckoutService::ERR_COUPON_INVALID, $e->getCode());
        }

        $this->assertSame(1, Orders::count());
        $this->assertSame(1, (int) $coupon->fresh()->used_count);
        $this->assertSame(9, (int) $product->fresh()->stock_quantity);
    }

    public function test_coupon_per_user_limit_is_enforced(): void
    {
        $user = User::factory()->create();
        $product = $this->makeProduct(['stock_quantity' => 10]);
        $coupon = $this->makeCoupon(['per_user_limit' => 1]);

        $this->checkout($user, [$this->cartLine($product, 1)], $coupon);

        $this->expectExceptionCode(CheckoutService::ERR_COUPON_INVALID);
        $this->checkout($user, [$this->cartLine($product, 1)], $coupon);
    }

    public function test_record_usage_does_not_increment_past_usage_limit(): void
    {
        // Simulates a lost race: validation passed on a stale copy, but the row is already exhausted.
        $coupon = $this->makeCoupon(['usage_limit' => 1, 'used_count' => 1]);
        $order = Orders::factory()->create();

        try {
            app(CouponService::class)->recordUsage($coupon->id, $order->id, null);
            $this->fail('recordUsage must refuse once usage_limit is reached.');
        } catch (\RuntimeException) {
        }

        $this->assertSame(1, (int) $coupon->fresh()->used_count);
        $this->assertDatabaseCount('coupon_usages', 0);
    }

    public function test_http_checkout_with_invalid_coupon_clears_it_from_session(): void
    {
        config(['cache.default' => 'array', 'database.redis.default.host' => null]);

        $user = User::factory()->create();
        $product = $this->makeProduct(['stock_quantity' => 5]);
        $coupon = $this->makeCoupon(['usage_limit' => 1, 'used_count' => 1]);

        $this->actingAs($user)
            ->withSession([
                'cart' => [(string) $product->id => $this->cartLine($product, 1)],
                'applied_coupon' => ['code' => $coupon->code, 'id' => $coupon->id],
            ])
            ->from(route('checkout'))
            ->post(route('checkout.store'), [
                'full_name' => 'Coupon',
                'phone_number' => '0900000000',
                'address' => '1 Street',
            ])
            ->assertRedirect(route('checkout'))
            ->assertSessionHas('error')
            ->assertSessionMissing('applied_coupon');

        $this->assertSame(0, Orders::count());
        $this->assertSame(5, (int) $product->fresh()->stock_quantity);
    }
}
