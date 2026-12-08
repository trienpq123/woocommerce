<?php

/**
 * Worker cho test race trên MySQL: một process = một lần CheckoutService::createOrder.
 * Dùng: php checkout_worker.php <base64(json payload)>
 * Payload: user_id, carts, coupon (code|null), start_at (microtime float, barrier).
 * In ra một dòng JSON: {"ok":bool,"order_id":?int,"error":?string}.
 */

use App\Services\Users\CheckoutService;
use Illuminate\Contracts\Console\Kernel;

require __DIR__.'/../../vendor/autoload.php';

$payload = json_decode(base64_decode($argv[1] ?? ''), true);

$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

$service = $app->make(CheckoutService::class);

// Barrier: tất cả worker đã boot xong, cùng chờ tới một mốc thời gian rồi mới bắt đầu.
while (microtime(true) < $payload['start_at']) {
    usleep(200);
}

try {
    $order = $service->createOrder([
        'user_id' => $payload['user_id'],
        'full_name' => 'Race Buyer',
        'phone_number' => '0900000000',
        'email_address' => 'race@example.com',
        'address' => '1 Race Street',
        'carts' => $payload['carts'],
    ], $payload['coupon'] ? ['code' => $payload['coupon'], 'id' => null] : null);

    echo json_encode(['ok' => true, 'order_id' => $order->id, 'error' => null]);
} catch (Throwable $e) {
    echo json_encode(['ok' => false, 'order_id' => null, 'error' => $e->getMessage()]);
}
