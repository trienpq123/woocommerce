<?php

namespace Tests\Feature\Users;

use App\Models\Orders;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderTest extends TestCase
{
    use RefreshDatabase;

    /**
     * A basic feature test example.
     */
    public function test_example(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
    }

    public function test_user_can_view_order_detail(): void
    {
        $user = User::factory()->create([
            'role' => 'customer',
        ]);
        $order = Orders::factory()->create([
            'user_id' => $user->id,
        ]);

        $response = $this->actingAs($user)->get("/order/{$order->id}");

        $response->assertStatus(200);
    }

    public function test_user_cannot_view_other_users_order_detail(): void
    {
        $user = User::factory()->create([
            'role' => 'customer',
        ]);
        $otherUser = User::factory()->create([
            'role' => 'customer',
        ]);
        $order = Orders::factory()->create([
            'user_id' => $otherUser->id,
        ]);

        $response = $this->actingAs($user)->get("/order/{$order->id}");

        $response->assertStatus(403);
    }
}
