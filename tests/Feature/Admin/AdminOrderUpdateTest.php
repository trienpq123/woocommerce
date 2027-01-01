<?php

namespace Tests\Feature\Admin;

use App\Contracts\CancelsOrders;
use App\Enums\AdminStatus;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\RoleStatus;
use App\Models\Admin;
use App\Models\Orders;
use App\Models\PaymentTransaction;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use PragmaRX\Google2FA\Google2FA;
use Spatie\Activitylog\Models\Activity;
use Tests\TestCase;

/**
 * T15 / ARCH-10: admin order edit only touches status, payment status, recipient info and note.
 *
 * NOTE(T13): when permission middleware lands on admin routes, grant the order permissions in actingAsAdmin().
 */
class AdminOrderUpdateTest extends TestCase
{
    use RefreshDatabase;

    private Admin $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $user = User::factory()->create([
            'email' => Str::random(8).'@example.com',
            'role' => RoleStatus::ADMIN->value,
            'status' => AdminStatus::ACTIVE->value,
        ]);
        $user->forceFill([
            'google2fa_secret' => (new Google2FA)->generateSecretKey(32),
            'two_factor_confirmed' => true,
            'two_factor_enabled' => true,
        ])->save();

        $this->admin = Admin::findOrFail($user->id);
        $this->admin->assignRole('super-admin');
    }

    private function actingAsAdmin(): static
    {
        return $this->actingAs($this->admin, 'admin')
            ->withSession(['google2fa' => ['authenticated' => (string) $this->admin->id]]);
    }

    private function makeOrder(array $attributes = []): Orders
    {
        $order = Orders::factory()->create(array_merge([
            'payment_method' => PaymentMethod::COD->value,
            'status' => OrderStatus::PROCESS->value,
            'payment_status' => PaymentStatus::PROCESS->value,
            'total' => 500000,
            'user_id' => null,
        ], $attributes));

        $product = Product::factory()->create();
        $order->orderDetails()->create([
            'product_id' => $product->id,
            'quantity' => 2,
            'price' => 250000,
            'sub_total' => 500000,
        ]);

        return $order;
    }

    public function test_update_without_products_keeps_order_details(): void
    {
        $order = $this->makeOrder();

        $this->actingAsAdmin()
            ->put(route('admin.orders.update', $order->id), [
                'name' => 'Nguyen Van A',
                'phone' => '0900000000',
                'address' => '1 Le Loi',
                'note' => 'Giao gio hanh chinh',
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('admin.orders.index'));

        $order->refresh();
        $this->assertSame('Nguyen Van A', $order->name);
        $this->assertSame('1 Le Loi', $order->address);
        $this->assertSame('Giao gio hanh chinh', $order->note);
        $this->assertSame(1, $order->orderDetails()->count());
    }

    public function test_products_in_request_do_not_change_order_details(): void
    {
        $order = $this->makeOrder();
        $detail = $order->orderDetails()->first();

        $this->actingAsAdmin()
            ->put(route('admin.orders.update', $order->id), [
                'products' => [['id' => $detail->product_id, 'name' => 'x', 'price' => 1, 'quantity' => 99]],
            ])
            ->assertSessionHasNoErrors();

        $this->assertSame(1, $order->orderDetails()->count());
        $this->assertSame(2, (int) $order->orderDetails()->first()->quantity);
    }

    public function test_unknown_fields_are_ignored(): void
    {
        $other = User::factory()->create();
        $order = $this->makeOrder();
        $originalEmail = $order->email;

        $this->actingAsAdmin()
            ->put(route('admin.orders.update', $order->id), [
                'name' => 'Changed',
                'total' => 1,
                'sub_total' => 1,
                'user_id' => $other->id,
                'email' => 'attacker@example.com',
                'order_number' => 'HACK',
            ])
            ->assertSessionHasNoErrors();

        $order->refresh();
        $this->assertSame('Changed', $order->name);
        $this->assertEquals(500000, $order->total);
        $this->assertNull($order->user_id);
        $this->assertSame($originalEmail, $order->email);
        $this->assertNotSame('HACK', $order->order_number);
    }

    public function test_valid_status_change_is_saved_and_logged(): void
    {
        $order = $this->makeOrder();

        $this->actingAsAdmin()
            ->put(route('admin.orders.update', $order->id), [
                'status' => OrderStatus::DELIVERED->value,
                'payment_status' => PaymentStatus::CONFIRM->value,
            ])
            ->assertSessionHasNoErrors();

        $order->refresh();
        $this->assertSame(OrderStatus::DELIVERED, $order->status);
        $this->assertSame(PaymentStatus::CONFIRM, $order->payment_status);

        $log = Activity::query()->where('event', 'status_changed')->where('subject_id', $order->id)->first();
        $this->assertNotNull($log);
        $this->assertSame($this->admin->id, (int) $log->causer_id);
        $this->assertSame(OrderStatus::PROCESS->value, $log->properties['from']);
        $this->assertSame(OrderStatus::DELIVERED->value, $log->properties['to']);
        $this->assertTrue(Activity::query()->where('event', 'payment_status_changed')->where('subject_id', $order->id)->exists());
    }

    public function test_delivered_order_cannot_go_back_to_process(): void
    {
        $order = $this->makeOrder(['status' => OrderStatus::DELIVERED->value]);

        $this->actingAsAdmin()
            ->put(route('admin.orders.update', $order->id), ['status' => OrderStatus::PROCESS->value])
            ->assertSessionHasErrors('status');

        $this->assertSame(OrderStatus::DELIVERED, $order->refresh()->status);
    }

    public function test_cancelled_order_cannot_be_marked_paid(): void
    {
        $order = $this->makeOrder(['status' => OrderStatus::CANCEL->value]);

        $this->actingAsAdmin()
            ->put(route('admin.orders.update', $order->id), ['payment_status' => PaymentStatus::CONFIRM->value])
            ->assertSessionHasErrors('payment_status');

        $this->assertSame(PaymentStatus::PROCESS, $order->refresh()->payment_status);
    }

    public function test_paid_order_cannot_be_cancelled_here(): void
    {
        $order = $this->makeOrder(['payment_status' => PaymentStatus::CONFIRM->value]);

        $this->actingAsAdmin()
            ->put(route('admin.orders.update', $order->id), ['status' => OrderStatus::CANCEL->value])
            ->assertSessionHasErrors('status');

        $this->assertSame(OrderStatus::PROCESS, $order->refresh()->status);
    }

    public function test_invalid_enum_value_is_rejected(): void
    {
        $order = $this->makeOrder();

        $this->actingAsAdmin()
            ->put(route('admin.orders.update', $order->id), ['status' => 99, 'payment_status' => 99])
            ->assertSessionHasErrors(['status', 'payment_status']);
    }

    public function test_cancel_goes_through_cancels_orders_contract(): void
    {
        $order = $this->makeOrder();

        $spy = new class implements CancelsOrders
        {
            public array $calls = [];

            public function cancel(Orders $order, string $reason): bool
            {
                $this->calls[] = [$order->id, $reason];
                $order->forceFill(['status' => OrderStatus::CANCEL->value])->save();

                return true;
            }
        };
        $this->app->instance(CancelsOrders::class, $spy);

        $this->actingAsAdmin()
            ->put(route('admin.orders.update', $order->id), [
                'status' => OrderStatus::CANCEL->value,
                'cancel_reason' => 'Khach yeu cau',
            ])
            ->assertSessionHasNoErrors();

        $this->assertSame([[$order->id, 'Khach yeu cau']], $spy->calls);
        $this->assertSame(OrderStatus::CANCEL, $order->refresh()->status);
    }

    public function test_default_canceller_cancels_unpaid_order(): void
    {
        $order = $this->makeOrder();

        $this->actingAsAdmin()
            ->put(route('admin.orders.update', $order->id), ['status' => OrderStatus::CANCEL->value])
            ->assertSessionHasNoErrors();

        $order->refresh();
        $this->assertSame(OrderStatus::CANCEL, $order->status);
        $this->assertSame(PaymentStatus::CANCELLED, $order->payment_status);
        $this->assertSame(1, $order->orderDetails()->count());
    }

    public function test_delete_cancelled_order_really_deletes(): void
    {
        $order = $this->makeOrder(['status' => OrderStatus::CANCEL->value]);

        $this->actingAsAdmin()
            ->delete(route('admin.orders.destroy', $order->id))
            ->assertRedirect(route('admin.orders.index'));

        $this->assertDatabaseMissing('orders', ['id' => $order->id]);
        $this->assertDatabaseMissing('order_details', ['order_id' => $order->id]);
    }

    public function test_delete_not_cancelled_order_is_refused(): void
    {
        $order = $this->makeOrder();

        $this->actingAsAdmin()
            ->from(route('admin.orders.index'))
            ->delete(route('admin.orders.destroy', $order->id))
            ->assertRedirect(route('admin.orders.index'));

        $this->assertDatabaseHas('orders', ['id' => $order->id]);
    }

    public function test_delete_cancelled_order_with_payment_transactions_is_refused(): void
    {
        $order = $this->makeOrder(['status' => OrderStatus::CANCEL->value]);
        PaymentTransaction::create([
            'order_id' => $order->id,
            'gateway' => 'vnpay',
            'amount' => 500000,
            'status' => 'failed',
        ]);

        $this->actingAsAdmin()->delete(route('admin.orders.destroy', $order->id));

        $this->assertDatabaseHas('orders', ['id' => $order->id]);
    }

    public function test_delete_missing_order_returns_404(): void
    {
        $this->actingAsAdmin()
            ->delete(route('admin.orders.destroy', 999999))
            ->assertNotFound();
    }

    public function test_cancelling_by_either_status_restores_stock(): void
    {
        foreach ([['status' => OrderStatus::CANCEL->value], ['payment_status' => PaymentStatus::CANCELLED->value]] as $payload) {
            $product = Product::factory()->create(['stock_quantity' => 3]);
            $order = $this->makeOrder();
            $order->orderDetails()->delete();
            $order->orderDetails()->create(['product_id' => $product->id, 'quantity' => 2, 'price' => 1000, 'sub_total' => 2000]);

            $this->actingAsAdmin()->put(route('admin.orders.update', $order->id), $payload)->assertRedirect();

            $this->assertSame(5, (int) $product->fresh()->stock_quantity);
            $this->assertSame(OrderStatus::CANCEL, $order->fresh()->status);
            $this->assertSame(PaymentStatus::CANCELLED, $order->fresh()->payment_status);
        }
    }
}
