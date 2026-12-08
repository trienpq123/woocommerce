<?php

namespace Tests\Feature\Users;

use App\Models\Coupon;
use App\Models\Orders;
use App\Models\User;
use PHPUnit\Framework\Attributes\Group;
use Tests\Concerns\CheckoutFixtures;
use Tests\TestCase;

/**
 * Race thật trên MySQL: nhiều process PHP cùng gọi CheckoutService::createOrder qua barrier thời gian.
 * Cần dữ liệu đã commit (migrate:fresh trong setUp, không bọc transaction; không dùng DatabaseMigrations vì migration down của orders không rollback được trên MySQL) nên tự bỏ qua khi DB không phải MySQL/MariaDB.
 *
 * Chạy: DB_CONNECTION=mysql DB_HOST=127.0.0.1 DB_PORT=3399 DB_DATABASE=race_test DB_USERNAME=root DB_PASSWORD= \
 *       php artisan test --group=mysql
 */
#[Group('mysql')]
class CheckoutRaceMysqlTest extends TestCase
{
    use CheckoutFixtures;

    private const WORKERS = 5;

    protected function setUp(): void
    {
        if (! in_array(getenv('DB_CONNECTION'), ['mysql', 'mariadb'], true)) {
            $this->markTestSkipped('Cần DB_CONNECTION=mysql để kiểm tra đồng thời thật.');
        }

        parent::setUp();

        $this->artisan('migrate:fresh', ['--force' => true]);
    }

    public function test_parallel_checkout_never_oversells_on_mysql(): void
    {
        $product = $this->makeProduct(100000, 1);

        $results = $this->runParallelCheckouts($this->cartLine($product, 1));

        $this->assertSame(1, Orders::count(), 'Kho 1 chỉ được bán đúng 1 đơn. Kết quả: '.json_encode($results));
        $this->assertCount(1, array_filter($results, fn ($r) => $r['ok']));
        $this->assertSame(0, (int) $product->fresh()->stock_quantity);
    }

    public function test_parallel_checkout_respects_coupon_usage_limit_on_mysql(): void
    {
        $product = $this->makeProduct(100000, 50);
        $coupon = Coupon::factory()->create(['usage_limit' => 1, 'used_count' => 0, 'value' => 10]);

        $results = $this->runParallelCheckouts($this->cartLine($product, 1), $coupon->code);

        $this->assertSame(1, (int) $coupon->fresh()->used_count, 'used_count phải đúng 1. Kết quả: '.json_encode($results));
        $this->assertSame(1, Orders::where('discount_amount', '>', 0)->count(), 'Chỉ 1 đơn được giảm giá');
        $this->assertSame(1, Orders::where('coupon_code', $coupon->code)->count());
    }

    /**
     * Spawn WORKERS process cùng chờ một mốc start_at rồi gọi createOrder, mỗi process một user.
     *
     * @return array<int, array{ok: bool, order_id: ?int, error: ?string}>
     */
    private function runParallelCheckouts(array $cart, ?string $couponCode = null): array
    {
        $users = User::factory()->count(self::WORKERS)->create();
        $startAt = microtime(true) + 6; // đủ thời gian để mọi process boot Laravel xong

        $procs = [];
        foreach ($users as $i => $user) {
            $payload = base64_encode(json_encode([
                'user_id' => $user->id,
                'carts' => $cart,
                'coupon' => $couponCode,
                'start_at' => $startAt,
            ]));
            $cmd = [PHP_BINARY, base_path('tests/Support/checkout_worker.php'), $payload];
            $proc = proc_open($cmd, [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, base_path());
            $this->assertIsResource($proc);
            $procs[$i] = [$proc, $pipes];
        }

        $results = [];
        foreach ($procs as $i => [$proc, $pipes]) {
            $out = stream_get_contents($pipes[1]);
            $err = stream_get_contents($pipes[2]);
            fclose($pipes[1]);
            fclose($pipes[2]);
            proc_close($proc);

            $decoded = json_decode(trim($out), true);
            $this->assertIsArray($decoded, "Worker #$i lỗi: stdout=[$out] stderr=[$err]");
            $results[$i] = $decoded;
        }

        return $results;
    }
}
