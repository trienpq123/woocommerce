<?php

namespace Tests\Feature\Money;

use App\Models\Orders;
use App\Models\User;
use App\Services\Users\OrderService;
use Illuminate\Database\Eloquent\ModelNotFoundException;

class OrderAccessTest extends MoneyTestCase
{
    private User $owner;

    private User $other;

    private Orders $order;

    protected function setUp(): void
    {
        parent::setUp();

        $this->owner = User::factory()->create();
        $this->other = User::factory()->create();
        $this->order = Orders::factory()->create(['user_id' => $this->owner->id]);
    }

    public function test_service_does_not_return_another_users_order(): void
    {
        $service = app(OrderService::class);

        $this->assertTrue($service->getOrderForUserOrFail($this->order->id, $this->owner->id)->is($this->order));

        $this->expectException(ModelNotFoundException::class);
        $service->getOrderForUserOrFail($this->order->id, $this->other->id);
    }

    public function test_other_user_cannot_view_order_success_page(): void
    {
        $this->actingAs($this->other)
            ->get(route('order.success', $this->order->id))
            ->assertNotFound();
    }

    public function test_guest_is_redirected_to_login_from_order_success_page(): void
    {
        $this->get(route('order.success', $this->order->id))
            ->assertRedirect(route('login'));
    }

    public function test_other_user_cannot_view_order_detail(): void
    {
        $this->actingAs($this->other)
            ->get(route('order.show', $this->order->id))
            ->assertNotFound();
    }

    public function test_other_user_cannot_preview_invoice(): void
    {
        $this->actingAs($this->other)
            ->get(route('mypage.invoice.preview', $this->order->id))
            ->assertNotFound();
    }

    public function test_other_user_cannot_download_invoice(): void
    {
        $this->actingAs($this->other)
            ->get(route('mypage.invoice.download', $this->order->id))
            ->assertNotFound();
    }

    public function test_guest_cannot_download_invoice(): void
    {
        $this->get(route('mypage.invoice.download', $this->order->id))
            ->assertRedirect(route('login'));
    }

    public function test_owner_can_download_own_invoice(): void
    {
        $this->actingAs($this->owner)
            ->get(route('mypage.invoice.download', $this->order->id))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
    }
}
