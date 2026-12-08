<?php

namespace Tests\Feature\Users;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CheckoutFixtures;
use Tests\TestCase;

/**
 * COV-01: user B không được xem đơn / hóa đơn của user A.
 *
 * @see T03 SEC-05 (IDOR ở order/invoice, repository chưa lọc theo user_id)
 */
class OrderAccessTest extends TestCase
{
    use CheckoutFixtures, RefreshDatabase;

    private User $owner;

    private User $intruder;

    protected function setUp(): void
    {
        parent::setUp();
        $this->owner = User::factory()->create(['role' => 'customer']);
        $this->intruder = User::factory()->create(['role' => 'customer']);
    }

    private function assertDenied($response): void
    {
        $this->assertContains(
            $response->getStatusCode(),
            [403, 404],
            'Người khác phải nhận 403/404, nhận '.$response->getStatusCode()
        );
    }

    public function test_intruder_cannot_view_order_success_page(): void
    {
        $order = $this->makeOrderFor($this->owner);

        $this->assertDenied($this->actingAs($this->intruder)->get("/order/success/{$order->id}"));
    }

    public function test_intruder_cannot_preview_invoice(): void
    {
        $order = $this->makeOrderFor($this->owner);

        $this->assertDenied($this->actingAs($this->intruder)->get("/mypage/invoice/{$order->id}/preview"));
    }

    public function test_intruder_cannot_download_invoice(): void
    {
        $order = $this->makeOrderFor($this->owner);

        $this->assertDenied($this->actingAs($this->intruder)->get("/mypage/invoice/{$order->id}/download"));
    }

    public function test_guest_is_redirected_from_order_success_page(): void
    {
        $order = $this->makeOrderFor($this->owner);

        $this->get("/order/success/{$order->id}")->assertRedirect();
    }

    public function test_owner_can_view_order_success_page(): void
    {
        $order = $this->makeOrderFor($this->owner);

        $this->actingAs($this->owner)->get("/order/success/{$order->id}")->assertOk();
    }

    public function test_owner_can_preview_invoice(): void
    {
        $order = $this->makeOrderFor($this->owner);

        $response = $this->actingAs($this->owner)->get("/mypage/invoice/{$order->id}/preview");

        $response->assertOk();
        $this->assertStringContainsString('pdf', (string) $response->headers->get('Content-Type'));
    }
}
