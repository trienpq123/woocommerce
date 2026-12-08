<?php

namespace Tests\Feature\Database;

use App\Models\CouponUsage;
use App\Models\OrderDetails;
use App\Models\Orders;
use App\Models\PaymentTransaction;
use App\Models\ProductVariants;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Tests\Feature\Money\MoneyTestCase;

/**
 * T12: database constraints for order numbers, gateway transactions, coupon usages and order history.
 */
class ConstraintsTest extends MoneyTestCase
{
    // ─── orders.order_number ────────────────────────────────────────────────────

    public function test_duplicate_order_number_is_rejected(): void
    {
        Orders::factory()->create(['order_number' => 'ORD-DUP-1']);

        $this->expectException(UniqueConstraintViolationException::class);

        Orders::factory()->create(['order_number' => 'ORD-DUP-1']);
    }

    public function test_null_order_number_is_rejected(): void
    {
        $this->expectException(QueryException::class);

        Orders::factory()->create(['order_number' => null]);
    }

    public function test_checkout_generates_hard_to_guess_order_number(): void
    {
        $product = $this->makeProduct();
        $user = User::factory()->create();

        $first = $this->checkout($user, [$this->cartLine($product, 1)]);
        $second = $this->checkout($user, [$this->cartLine($product, 1)]);

        $this->assertMatchesRegularExpression('/^ORD-\d{6}-[A-Z0-9]{8}$/', $first->order_number);
        $this->assertNotSame($first->order_number, $second->order_number);
    }

    // ─── payment_transactions ───────────────────────────────────────────────────

    public function test_duplicate_gateway_transaction_id_is_rejected(): void
    {
        $order = Orders::factory()->create();
        PaymentTransaction::create($this->transaction($order, 'vnpay', 'TX-1'));

        $this->expectException(UniqueConstraintViolationException::class);

        PaymentTransaction::create($this->transaction($order, 'vnpay', 'TX-1'));
    }

    public function test_same_transaction_id_on_other_gateway_and_null_ids_are_allowed(): void
    {
        $order = Orders::factory()->create();

        PaymentTransaction::create($this->transaction($order, 'vnpay', 'TX-2'));
        PaymentTransaction::create($this->transaction($order, 'momo', 'TX-2'));
        PaymentTransaction::create($this->transaction($order, 'momo', null));
        PaymentTransaction::create($this->transaction($order, 'momo', null));

        $this->assertSame(4, PaymentTransaction::where('order_id', $order->id)->count());
    }

    // ─── coupon_usages ──────────────────────────────────────────────────────────

    public function test_duplicate_coupon_usage_for_same_order_is_rejected(): void
    {
        $coupon = $this->makeCoupon();
        $order = Orders::factory()->create();
        CouponUsage::create(['coupon_id' => $coupon->id, 'order_id' => $order->id, 'user_id' => null]);

        $this->expectException(UniqueConstraintViolationException::class);

        CouponUsage::create(['coupon_id' => $coupon->id, 'order_id' => $order->id, 'user_id' => null]);
    }

    public function test_deleting_user_keeps_coupon_usage_and_nulls_user_id(): void
    {
        $coupon = $this->makeCoupon();
        $user = User::factory()->create();
        $order = Orders::factory()->create();
        $usage = CouponUsage::create(['coupon_id' => $coupon->id, 'order_id' => $order->id, 'user_id' => $user->id]);

        DB::table('users')->where('id', $user->id)->delete();

        $this->assertNull($usage->fresh()->user_id);
    }

    // ─── order_details ──────────────────────────────────────────────────────────

    public function test_deleting_product_keeps_order_details_with_snapshot(): void
    {
        $product = $this->makeProduct(['title' => 'Snapshot Phone']);
        $order = $this->checkout(User::factory()->create(), [$this->cartLine($product, 2)]);

        $detail = OrderDetails::where('order_id', $order->id)->sole();
        $this->assertSame('Snapshot Phone', $detail->product_name);

        DB::table('products')->where('id', $product->id)->delete();

        $detail = $detail->fresh();
        $this->assertNotNull($detail);
        $this->assertNull($detail->product_id);
        $this->assertSame('Snapshot Phone', $detail->product_name);
        $this->assertSame(2, (int) $detail->quantity);
        $this->assertSame('Snapshot Phone', $detail->display_name);
    }

    public function test_deleting_variant_keeps_order_details_with_variant_snapshot(): void
    {
        $product = $this->makeProduct(['title' => 'Snapshot Shirt', 'stock_quantity' => 0]);
        $variant = ProductVariants::create([
            'product_id' => $product->id,
            'price' => 150000,
            'sale_price' => 0,
            'stock' => 5,
            'sku' => 'SNAP-VAR-1',
        ]);
        $attributeId = DB::table('attributes')->insertGetId(['name' => 'Size', 'slug' => 'size']);
        $valueId = DB::table('attribute_values')->insertGetId(['attribute_id' => $attributeId, 'name' => 'XL', 'slug' => 'xl']);
        DB::table('product_variant_values')->insert(['product_variant_id' => $variant->id, 'attribute_value_id' => $valueId]);

        $order = $this->checkout(User::factory()->create(), [$this->cartLine($product, 1, null, $variant->id)]);
        $detail = OrderDetails::where('order_id', $order->id)->sole();
        $this->assertSame('XL', $detail->variant_name);

        DB::table('product_variants')->where('id', $variant->id)->delete();

        $detail = $detail->fresh();
        $this->assertNull($detail->product_variant_id);
        $this->assertSame($product->id, $detail->product_id);
        $this->assertSame('XL', $detail->variant_name);
        $this->assertSame('Snapshot Shirt - XL', $detail->display_name);
    }

    private function transaction(Orders $order, string $gateway, ?string $gatewayTransactionId): array
    {
        return [
            'order_id' => $order->id,
            'gateway' => $gateway,
            'gateway_transaction_id' => $gatewayTransactionId,
            'amount' => 100000,
            'status' => 'paid',
            'type' => 'ipn',
        ];
    }
}
