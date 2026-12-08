<?php

namespace Tests\Feature\Users;

use App\Models\Orders;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CheckoutFixtures;
use Tests\TestCase;

/**
 * COV-06: tồn kho không âm, không bán quá số lượng.
 *
 * @see T03 ARCH-02, SEC-11 (khóa dòng + decrement có điều kiện)
 */
class CheckoutConcurrencyTest extends TestCase
{
    use CheckoutFixtures, RefreshDatabase;

    public function test_two_sequential_checkouts_of_last_item_only_one_succeeds(): void
    {
        $product = $this->makeProduct(100000, 1);
        $cart = $this->cartLine($product, 1);
        $a = User::factory()->create(['role' => 'customer']);
        $b = User::factory()->create(['role' => 'customer']);

        $this->checkoutAs($a, $cart);
        $this->checkoutAs($b, $cart)->assertSessionHas('error');

        $this->assertSame(1, Orders::count());
        $this->assertSame(0, (int) $product->fresh()->stock_quantity);
        $this->assertGreaterThanOrEqual(0, (int) $product->fresh()->stock_quantity);
    }

    public function test_quantity_above_stock_is_rejected_and_stock_unchanged(): void
    {
        $product = $this->makeProduct(100000, 2);
        $user = User::factory()->create(['role' => 'customer']);

        $this->checkoutAs($user, $this->cartLine($product, 3))->assertSessionHas('error');

        $this->assertSame(0, Orders::count());
        $this->assertSame(2, (int) $product->fresh()->stock_quantity);
    }

    /**
     * Race thật (nhiều process cùng checkout kho = 1) cần MySQL và dữ liệu đã commit,
     * nên không chạy được trong SQLite in-memory/RefreshDatabase. Giữ chỗ để T03/devops hoàn thiện
     * (DatabaseTruncation + Symfony Process song song). Chưa được kiểm chứng.
     *
     * @group mysql
     */
    public function test_parallel_checkout_never_oversells_on_mysql(): void
    {
        if (config('database.default') !== 'mysql') {
            $this->markTestSkipped('Cần DB_CONNECTION=mysql để kiểm tra đồng thời thật.');
        }

        $this->markTestIncomplete('Chưa viết phần chạy song song nhiều process; xem bàn giao T04.');
    }
}
