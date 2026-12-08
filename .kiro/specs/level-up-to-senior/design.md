# Design Document — Level Up to Senior

## Overview

### WHAT
Roadmap cải tiến kỹ thuật cho dự án Laravel/PHP WooCommerce clone, chia thành 4 phase trong 12 tuần:

- **Phase 1 (Tuần 1–2):** Fix CI Pipeline + chuẩn hóa test environment + viết test cho business-critical flows
- **Phase 2 (Tuần 3–6):** Checkout reliability — PENDING_PAYMENT state, pessimistic locking, idempotency, stuck order detection
- **Phase 3 (Tuần 7–10):** Observability — structured logging với correlation ID, payment metrics, runbooks
- **Phase 4 (Tuần 11–12):** Technical leadership artifacts — PR checklist, release checklist, ADR

### WHY
Codebase hiện tại có một số lỗi thiết kế ở tầng senior:
1. CI broken hoàn toàn (YAML thiếu `jobs:` wrapper → mọi push không có quality gate)
2. Race condition trong checkout — hai user cùng mua sản phẩm cuối cùng có thể cùng pass stock check
3. IPN callback có thể bị xử lý nhiều lần nếu queue scale-out (không có atomic lock ở job level)
4. Không có `PENDING_PAYMENT` state → admin không phân biệt được đơn "chưa thanh toán" vs "đã xác nhận"
5. Log rời rạc, không thể trace request lifecycle trên production

### HOW
Từng phase được implement theo thứ tự dependency: Phase 1 (baseline) → Phase 2 (reliability) → Phase 3 (observability) → Phase 4 (documentation). Mỗi thay đổi đi kèm test và không break existing behavior.

---

## Architecture

### Component Diagram

```
┌─────────────────────────────────────────────────────────────────────┐
│                        HTTP Request Layer                            │
│  CheckoutController ──► CorrelationIdMiddleware (NEW)               │
└────────────────────────────────┬────────────────────────────────────┘
                                 │
┌────────────────────────────────▼────────────────────────────────────┐
│                       Service Layer                                  │
│                                                                      │
│  CheckoutService (MODIFIED)                                          │
│    ├── CouponService                                                 │
│    └── ProductService (MODIFIED: +decrementStockWithLock)            │
│                                                                      │
│  MoMoService (MODIFIED: +PaymentMetrics calls)                       │
│  PaymentMetrics (NEW)                                                │
└────────────────────────────────┬────────────────────────────────────┘
                                 │
┌────────────────────────────────▼────────────────────────────────────┐
│                      Queue / Jobs Layer                               │
│  ProcessIPNJob (MODIFIED: +atomic lock, +structured logging)         │
└────────────────────────────────┬────────────────────────────────────┘
                                 │
┌────────────────────────────────▼────────────────────────────────────┐
│                       Scheduler Layer                                 │
│  CancelStuckOrdersCommand (NEW) — chạy mỗi 15 phút                  │
└────────────────────────────────┬────────────────────────────────────┘
                                 │
┌────────────────────────────────▼────────────────────────────────────┐
│                       Data Layer                                      │
│  Orders (status: +PENDING_PAYMENT)                                   │
│  ProductVariants (stock: +lockForUpdate path)                        │
│  PaymentTransaction                                                  │
│  CouponUsage                                                         │
└─────────────────────────────────────────────────────────────────────┘
```

### Dependency Flow

```
CI Pipeline (Phase 1)
    └──► unlocks reliable test feedback for all subsequent changes

OrderStatus::PENDING_PAYMENT (Phase 2 - Req 4)
    └──► required by CheckoutService payment routing (Req 4)
    └──► required by ProcessIPNJob state transitions (Req 4)
    └──► required by CancelStuckOrdersCommand (Req 7)

ProductService::decrementStockWithLock (Phase 2 - Req 5)
    └──► called from CheckoutService::createOrder()

ProcessIPNJob atomic lock (Phase 2 - Req 6)
    └──► wraps MoMoService::processIpnPayment()

CorrelationIdMiddleware (Phase 3 - Req 8)
    └──► enriches all Log::* calls automatically
    └──► propagated into ProcessIPNJob context
```

---

## Components and Interfaces


### Phase 1: CI Pipeline

**WHAT:** File `.github/ci.yml` hiện tại có cấu trúc YAML sai — `runs-on`, `services`, `steps` bị đặt trực tiếp dưới `jobs:` thay vì bên trong một named job. GitHub Actions không nhận ra cấu trúc này và silent-fail.

**WHY broken hiện tại:**
```yaml
# CURRENT (broken) — runs-on ở sai level
jobs:
  runs-on: ubuntu-latest   # ← đây là job name, không phải runner!
  steps:
    - ...
```

**HOW fix:**
```yaml
# FIXED — test là job name, runs-on là property của job
jobs:
  test:                     # ← named job
    runs-on: ubuntu-latest
    services:
      mysql:
        image: mysql:8.0
        env:
          MYSQL_ROOT_PASSWORD: root
          MYSQL_DATABASE: testing
        ports:
          - 3306:3306
        options: >-
          --health-cmd="mysqladmin ping"
          --health-interval=10s
          --health-timeout=5s
          --health-retries=3
    steps:
      - uses: actions/checkout@v3
      - uses: shivammathur/setup-php@v2
        with:
          php-version: '8.2'
          coverage: xdebug
      - name: Cache vendor
        uses: actions/cache@v3
        with:
          path: vendor
          key: composer-${{ hashFiles('composer.lock') }}
          restore-keys: composer-
      - run: composer install --no-interaction --prefer-dist
      - run: cp .env.testing .env
      - run: php artisan key:generate
      - name: Run Unit + Feature tests (SQLite)
        run: ./vendor/bin/phpunit --testsuite=Unit,Feature
      - name: Run Integration tests (MySQL)
        run: ./vendor/bin/phpunit --testsuite=Integration
        env:
          DB_CONNECTION: mysql
          DB_HOST: 127.0.0.1
          DB_PORT: 3306
          DB_DATABASE: testing
          DB_USERNAME: root
          DB_PASSWORD: root
      - run: ./vendor/bin/pint --test
```

**Decision rationale:** Dùng SQLite in-memory cho Unit + Feature (nhanh, không cần infra) và MySQL riêng cho Integration tests cần `lockForUpdate()`. Trade-off này được document trong ADR 002.

---

### Phase 1: Test Environment (`phpunit.xml` + `.env.testing`)

**WHAT:** Thêm `Integration` test suite vào `phpunit.xml`. Viết comment document trade-off SQLite vs MySQL trong `.env.testing`.

```xml
<!-- phpunit.xml — thêm Integration suite -->
<testsuites>
    <testsuite name="Unit">
        <directory>tests/Unit</directory>
    </testsuite>
    <testsuite name="Feature">
        <directory>tests/Feature</directory>
    </testsuite>
    <testsuite name="Integration">
        <directory>tests/Integration</directory>
    </testsuite>
</testsuites>
```

```bash
# .env.testing
# ─────────────────────────────────────────────────────────────────────────────
# DATABASE DRIVER DECISION:
#   Unit + Feature tests → SQLite :memory: (nhanh, isolated, không cần Docker)
#   Integration tests    → MySQL 8.0 (cần lockForUpdate(), JSON columns, strict mode)
#
# Trade-off: SQLite không support SELECT ... FOR UPDATE đúng chuẩn MySQL.
# Bất kỳ test nào verify concurrency/locking phải chạy trong Integration suite.
# See: docs/adr/002-sqlite-vs-mysql-testing.md
# ─────────────────────────────────────────────────────────────────────────────
DB_CONNECTION=sqlite
DB_DATABASE=:memory:
```

---

### Phase 2: `OrderStatus` Enum — Thêm `PENDING_PAYMENT`

**WHAT:** Thêm case `PENDING_PAYMENT = 4` và method `allowedTransitions()` vào enum.

**WHY:** Không có state này thì không thể distinguish đơn "đang chờ thanh toán" vs "đã confirm". Admin sẽ không biết đơn nào cần follow up, scheduler sẽ không biết đơn nào stuck.

**HOW:**
```php
// app/Enums/OrderStatus.php
enum OrderStatus: int
{
    case PROCESS         = 1;
    case DELIVERED       = 2;
    case CANCEL          = 3;
    case PENDING_PAYMENT = 4;  // NEW

    public function label(): string
    {
        return match ($this) {
            self::PROCESS          => __('admin.orders.status.process'),
            self::DELIVERED        => __('admin.orders.status.delivered'),
            self::CANCEL           => __('admin.orders.status.cancel'),
            self::PENDING_PAYMENT  => 'Chờ thanh toán',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::PROCESS          => 'primary',
            self::DELIVERED        => 'success',
            self::CANCEL           => 'danger',
            self::PENDING_PAYMENT  => 'warning',   // badge màu vàng
        };
    }

    /**
     * Valid next states for each status — dùng để detect invalid transitions.
     * @return self[]
     */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::PENDING_PAYMENT => [self::PROCESS, self::CANCEL],
            self::PROCESS         => [self::DELIVERED, self::CANCEL],
            self::DELIVERED       => [],
            self::CANCEL          => [],
        };
    }

    public function canTransitionTo(self $next): bool
    {
        return in_array($next, $this->allowedTransitions(), strict: true);
    }
}
```


---

### Phase 2: `CheckoutService` — Payment Method Routing

**WHAT:** Modify `createOrder()` để set `status = PENDING_PAYMENT` khi payment method là MOMO hoặc VNPAY. COD/BANK_TRANSFER vẫn set `status = PROCESS` như cũ.

**WHY:** Online payment orders cần một trạng thái trung gian — order đã được tạo nhưng tiền chưa về. Nếu set thẳng PROCESS thì admin sẽ bắt đầu fulfill order trong khi user chưa thanh toán.

**HOW — diff trong `createOrder()`:**
```php
// app/Services/Users/CheckoutService.php

// Determine initial order status based on payment method
$paymentMethod = $data['payment_method'] ?? null;
$isOnlinePayment = in_array($paymentMethod, [
    PaymentMethod::MOMO->value,
    PaymentMethod::VNPAY->value,
]);
$initialStatus = $isOnlinePayment
    ? OrderStatus::PENDING_PAYMENT->value
    : OrderStatus::PROCESS->value;

$order = $this->orderRepository->create([
    // ... existing fields ...
    'status'         => $initialStatus,   // CHANGED: was hardcoded PROCESS
    'payment_status' => PaymentStatus::PROCESS->value,
    // ...
]);
```

**Stock deduction gating:** Khi payment method là online, stock vẫn được deduct ngay khi tạo order (để reserve inventory trong khoảng thời gian thanh toán). `CancelStuckOrdersCommand` sẽ trả lại stock nếu thanh toán không thành công trong 30 phút.

---

### Phase 2: `ProductService::decrementStockWithLock()`

**WHAT:** Method mới wrap `lockForUpdate()` + deduction trong một operation atomic. `CheckoutService` gọi method này thay vì `decrementStock()` trực tiếp.

**WHY:** `decrementStock()` hiện tại đọc stock rồi mới check, không có lock. Hai concurrent requests đều đọc `stock = 1`, cả hai đều pass check, cả hai đều deduct → `stock = -1`. Đây là classic TOCTOU (Time-of-Check Time-of-Use) race condition.

**HOW:**
```php
// app/Services/Users/ProductService.php

/**
 * Decrement variant stock using pessimistic lock (SELECT ... FOR UPDATE).
 * MUST be called from within a DB::transaction() block.
 *
 * @throws \InvalidArgumentException if stock would go negative
 */
public function decrementStockWithLock(ProductVariants $variant, int $quantity): void
{
    // Re-read with lock inside existing transaction
    $locked = ProductVariants::lockForUpdate()->find($variant->id);

    if (!$locked) {
        throw new \InvalidArgumentException(
            "Sản phẩm không tồn tại (variant ID: {$variant->id})"
        );
    }

    if ($locked->stock < $quantity) {
        throw new \InvalidArgumentException(
            "Sản phẩm '{$locked->name}' không đủ tồn kho. " .
            "Còn lại: {$locked->stock}, yêu cầu: {$quantity}"
        );
    }

    $locked->decrement('stock', $quantity);

    // Update parent product stock status
    $product = $locked->product;
    if ($product) {
        $stillInStock = $product->productVariants()
            ->where('stock', '>', 0)
            ->exists();
        $product->update([
            'stock_status' => $stillInStock
                ? ProductStockStatus::IN_STOCK->value
                : ProductStockStatus::OUT_OF_STOCK->value,
        ]);
    }
}
```

**Caller change trong `CheckoutService::createOrder()`:**
```php
// TRƯỚC:
$this->productService->decrementStock(
    $item['_product_model'],
    $item['_variant_model'] ?? null,
    $item['quantity']
);

// SAU:
if ($item['_variant_model']) {
    $this->productService->decrementStockWithLock(
        $item['_variant_model'],
        $item['quantity']
    );
} else {
    // Non-variant products: dùng decrementStock cũ (product-level stock)
    $this->productService->decrementStock(
        $item['_product_model'],
        null,
        $item['quantity']
    );
}
```

**Transaction boundary:** `decrementStockWithLock()` không tự mở transaction — nó được gọi từ bên trong `DB::transaction()` đã có sẵn trong `createOrder()`. Lock sẽ được held cho đến khi `DB::commit()` hoặc `DB::rollBack()`.


---

### Phase 2: `ProcessIPNJob` — Atomic Lock + Structured Logging

**WHAT:** Thêm atomic cache lock vào `handle()` để prevent duplicate processing khi queue scale-out. Thêm structured logging với duration_ms.

**WHY:** `MoMoService::processIpnPayment()` có idempotency check (`payment_status = paid`), nhưng check này không atomic với write. Nếu 2 job instances chạy đồng thời, cả 2 đều pass idempotency check trước khi bất kỳ cái nào commit xong → double processing. Cache lock giải quyết vấn đề này ở tầng job.

**HOW:**
```php
// app/Jobs/ProcessIPNJob.php
public function handle(PaymentGateFactory $gatewayFactory): void
{
    $lockKey = "ipn_lock_{$this->orderId}_{$this->gateway}";
    $lock    = Cache::lock($lockKey, 60); // TTL 60s

    if (! $lock->block(5)) {
        // Another instance is processing this IPN — skip gracefully
        Log::warning('[IPN Job] Lock busy, skipping', [
            'orderId' => $this->orderId,
            'gateway' => $this->gateway,
        ]);
        return;  // Do NOT throw — prevents unnecessary retry
    }

    try {
        $order = Orders::find($this->orderId);

        if (! $order) {
            Log::error('[IPN Job] Order not found', ['orderId' => $this->orderId]);
            return;
        }

        $start   = microtime(true);
        $gateway = $gatewayFactory->make($this->gateway);
        $gateway->processIpnPayment($order, $this->ipnData);

        Log::info('[IPN Job] Done', [
            'orderId'     => $this->orderId,
            'gateway'     => $this->gateway,
            'transId'     => $this->ipnData['transId'] ?? null,
            'duration_ms' => (int) round((microtime(true) - $start) * 1000),
        ]);
    } catch (\Throwable $e) {
        Log::error('[IPN Job] Failed', [
            'orderId' => $this->orderId,
            'error'   => $e->getMessage(),
            'trace'   => $e->getTraceAsString(),
        ]);
        throw $e; // Re-throw để queue retry (tries=3)
    } finally {
        $lock->release(); // Always release — even on exception
    }
}
```

**Lock key design:** `ipn_lock_{orderId}_{gateway}` — per-order, per-gateway. Tránh global lock cản trở xử lý các order khác.

**Failure mode:** Nếu job crash mà `finally` không chạy (OOM kill, signal kill), lock tự expire sau 60 giây — đây là TTL safety net.

---

### Phase 2: `MoMoService::processIpnPayment()` — State Transition Fix

**WHAT:** Update `processIpnPayment()` để transition từ `PENDING_PAYMENT` (không phải từ bất kỳ status nào) và gọi `PaymentMetrics`.

**HOW:**
```php
// app/Services/Payment/MoMoService.php

public function processIpnPayment(Orders $order, array $data): void
{
    $resultCode = (int) ($data['resultCode'] ?? -1);
    $isPaid     = $resultCode === 0;
    $txStatus   = $isPaid ? 'paid' : 'failed';

    // Idempotency: check if already processed
    $alreadyPaid = $order->paymentTransactions()
        ->where('gateway', 'momo')
        ->where('status', 'paid')
        ->exists();

    if ($alreadyPaid) {
        Log::info('[MoMo] IPN already processed', ['order' => $order->id]);
        return;
    }

    // Validate state machine transition
    $currentStatus = OrderStatus::from($order->status);
    $targetStatus  = $isPaid ? OrderStatus::PROCESS : OrderStatus::CANCEL;

    if (! $currentStatus->canTransitionTo($targetStatus)) {
        Log::warning('[MoMo] Invalid state transition', [
            'order'  => $order->id,
            'from'   => $currentStatus->name,
            'to'     => $targetStatus->name,
        ]);
        return;
    }

    // Save transaction record
    PaymentTransaction::create([
        'order_id'               => $order->id,
        'gateway'                => 'momo',
        'gateway_transaction_id' => $data['transId'] ?? null,
        'request_id'             => $data['requestId'] ?? null,
        'amount'                 => $data['amount'] ?? 0,
        'status'                 => $txStatus,
        'result_code'            => $resultCode,
        'message'                => $data['message'] ?? null,
        'raw_response'           => $data,
        'type'                   => 'ipn',
    ]);

    // Update order status
    $order->update([
        'payment_status' => $isPaid
            ? PaymentStatus::CONFIRM->value
            : PaymentStatus::CANCELLED->value,
        'status'         => $targetStatus->value,
    ]);

    // Record metrics (Phase 3)
    if ($isPaid) {
        PaymentMetrics::recordSuccess('momo');
    } else {
        PaymentMetrics::recordFailure('momo', "resultCode={$resultCode}: " . ($data['message'] ?? ''));
    }

    Log::info('[MoMo] IPN processed', [
        'order'      => $order->id,
        'status'     => $txStatus,
        'resultCode' => $resultCode,
    ]);
}
```


---

### Phase 2: `CancelStuckOrdersCommand`

**WHAT:** Artisan command mới detect và cancel orders stuck ở `PENDING_PAYMENT` > 30 phút, restore stock.

**WHY:** Sau khi có PENDING_PAYMENT state, cần automated cleanup — nếu không, stuck orders sẽ tie up inventory indefinitely và làm sai báo cáo doanh thu.

**HOW:**
```php
// app/Console/Commands/CancelStuckOrdersCommand.php
namespace App\Console\Commands;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Orders;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class CancelStuckOrdersCommand extends Command
{
    protected $signature   = 'orders:cancel-stuck {--dry-run : Preview without making changes}';
    protected $description = 'Cancel orders stuck in PENDING_PAYMENT for more than 30 minutes';

    public function handle(): int
    {
        $threshold = now()->subMinutes(30);
        $isDryRun  = $this->option('dry-run');

        $stuck = Orders::where('status', OrderStatus::PENDING_PAYMENT)
            ->where('created_at', '<', $threshold)
            ->with('orderDetails.productVariant')
            ->get();

        if ($stuck->isEmpty()) {
            $this->info('No stuck orders found.');
            return Command::SUCCESS;
        }

        $this->info("Found {$stuck->count()} stuck order(s)." . ($isDryRun ? ' (DRY RUN)' : ''));

        foreach ($stuck as $order) {
            $elapsedMinutes = (int) now()->diffInMinutes($order->created_at);
            $itemCount      = $order->orderDetails->count();

            if ($isDryRun) {
                $this->line("  [DRY RUN] Would cancel #{$order->order_number} ({$elapsedMinutes} min old, {$itemCount} items)");
                continue;
            }

            DB::transaction(function () use ($order) {
                // Restore stock for each item
                foreach ($order->orderDetails as $detail) {
                    if ($detail->productVariant && $detail->quantity > 0) {
                        $detail->productVariant->increment('stock', $detail->quantity);
                    }
                }

                $order->update([
                    'status'         => OrderStatus::CANCEL,
                    'payment_status' => PaymentStatus::CANCELLED,
                ]);
            });

            Log::info('[StuckOrder] Cancelled', [
                'orderId'         => $order->id,
                'order_number'    => $order->order_number,
                'created_at'      => $order->created_at->toIso8601String(),
                'elapsed_minutes' => $elapsedMinutes,
                'items_restored'  => $itemCount,
            ]);

            $this->line("  Cancelled #{$order->order_number} ({$elapsedMinutes} min old)");
        }

        $this->info("Done. Processed {$stuck->count()} order(s).");
        return Command::SUCCESS;
    }
}
```

**Scheduler registration trong `routes/console.php`:**
```php
Schedule::command('orders:cancel-stuck')->everyFifteenMinutes();
```

**`--dry-run` flag:** Cho phép preview trên production mà không thay đổi data — pattern quan trọng cho commands có side effects.

---

### Phase 3: `CorrelationIdMiddleware`

**WHAT:** Middleware inject correlation ID vào mọi request lifecycle — headers, logs, queue jobs.

**WHY:** Log hiện tại không có context để group các dòng log thuộc cùng 1 request. Trên production với high concurrency, debug gần như impossible.

**HOW:**
```php
// app/Http/Middleware/CorrelationIdMiddleware.php
namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class CorrelationIdMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        // Accept from upstream service or generate new
        $correlationId = $request->header('X-Correlation-ID')
            ?? (string) Str::uuid();

        // Bind to container for access in jobs/services
        app()->instance('correlation_id', $correlationId);

        // Auto-inject into every Log::* call for this request
        Log::withContext([
            'correlation_id' => $correlationId,
            'request_id'     => (string) Str::uuid(), // unique per request even with same correlation
        ]);

        $response = $next($request);
        $response->headers->set('X-Correlation-ID', $correlationId);

        return $response;
    }
}
```

**Registration trong `app/Http/Kernel.php`:**
```php
protected $middleware = [
    // ... existing ...
    \App\Http\Middleware\CorrelationIdMiddleware::class,
];
```

**Queue propagation** — pass correlation ID khi dispatch job:
```php
// Khi dispatch từ HTTP context:
ProcessIPNJob::dispatch($order->id, 'momo', $ipnData)
    ->chain([])
    ->afterCommit();

// Trong ProcessIPNJob::handle(), restore context:
Log::withContext(['correlation_id' => app('correlation_id', 'N/A')]);
```


---

### Phase 3: `PaymentMetrics`

**WHAT:** Helper class đếm payment success/failure counts trong Laravel Cache. Không cần external APM.

**WHY:** Không biết MoMo đang fail bao nhiêu % là không observable. Class này cho phép query stats ngay qua `php artisan tinker` hoặc expose qua admin endpoint.

**HOW:**
```php
// app/Helpers/PaymentMetrics.php
namespace App\Helpers;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class PaymentMetrics
{
    public static function recordSuccess(string $gateway): void
    {
        $key = self::successKey($gateway);
        Cache::increment($key);
        // Set TTL on first write (Cache::increment doesn't set expiry)
        if (Cache::get($key) === 1) {
            Cache::expire($key, now()->addDays(7));
        }
    }

    public static function recordFailure(string $gateway, string $reason = ''): void
    {
        $key = self::failureKey($gateway);
        Cache::increment($key);
        if (Cache::get($key) === 1) {
            Cache::expire($key, now()->addDays(7));
        }
        Log::warning('[PaymentMetrics] Failure recorded', [
            'gateway' => $gateway,
            'reason'  => $reason,
            'date'    => now()->toDateString(),
        ]);
    }

    public static function getStats(string $gateway, ?string $date = null): array
    {
        $date    = $date ?? now()->toDateString();
        $success = (int) Cache::get(self::successKey($gateway, $date), 0);
        $failure = (int) Cache::get(self::failureKey($gateway, $date), 0);
        $total   = $success + $failure;

        return [
            'success' => $success,
            'failure' => $failure,
            'rate'    => $total > 0 ? round($success / $total, 4) : 0.0,
        ];
    }

    private static function successKey(string $gateway, ?string $date = null): string
    {
        return 'payment_success_' . $gateway . '_' . ($date ?? now()->toDateString());
    }

    private static function failureKey(string $gateway, ?string $date = null): string
    {
        return 'payment_failure_' . $gateway . '_' . ($date ?? now()->toDateString());
    }
}
```

---

## Data Models

### `orders` table — status field changes

| Status | Value | Ý nghĩa |
|--------|-------|---------|
| PROCESS | 1 | Đã xác nhận, đang xử lý |
| DELIVERED | 2 | Đã giao hàng |
| CANCEL | 3 | Đã hủy |
| PENDING_PAYMENT | 4 | **NEW** — Đã tạo, chờ thanh toán online |

### State Machine Diagram

```
                    ┌─────────────────────┐
                    │                     │
     COD/Bank ─────►│     PROCESS (1)     │──── Admin confirm ────► DELIVERED (2)
                    │                     │
                    └─────────┬───────────┘
                              │
                              │ Admin cancel / stuck cancel
                              ▼
     MOMO/VNPAY ─────► PENDING_PAYMENT (4)
                              │
                   IPN result=0
                              │
                              ▼
                         PROCESS (1)
                              │
                   IPN result≠0 / timeout
                              │
                              ▼
                          CANCEL (3) ◄──── Admin cancel / stuck cancel
```

### `payment_transactions` table (existing, no schema change)

| Field | Type | Notes |
|-------|------|-------|
| id | bigint | PK |
| order_id | bigint | FK → orders |
| gateway | varchar | 'momo', 'vnpay' |
| gateway_transaction_id | varchar | transId từ gateway |
| request_id | varchar | requestId |
| amount | int | VND |
| status | enum | 'pending', 'paid', 'failed' |
| result_code | int | resultCode từ gateway |
| message | text | Error message |
| raw_response | json | Full response body |
| type | enum | 'create', 'ipn', 'query' |


---

## Sequence Diagrams

### Checkout Flow (MoMo/VNPAY)

```
User          CheckoutController    CheckoutService      ProductService       DB           MoMoService
 │                    │                    │                    │              │                 │
 │── POST /checkout ──►│                   │                    │              │                 │
 │                    │── createOrder() ──►│                    │              │                 │
 │                    │                   │── validateCartItems()              │                 │
 │                    │                   │────────────────────►│              │                 │
 │                    │                   │◄── validated items ─│              │                 │
 │                    │                   │                    │              │                 │
 │                    │                   │── DB::beginTransaction() ─────────►│                │
 │                    │                   │                    │              │                 │
 │                    │                   │── orderRepository.create() ────────►│               │
 │                    │                   │◄── order (status=PENDING_PAYMENT) ─│               │
 │                    │                   │                    │              │                 │
 │                    │                   │── decrementStockWithLock() ───────►│                │
 │                    │                   │                    │── SELECT ... FOR UPDATE ───────►│
 │                    │                   │                    │◄── locked row ─────────────────│
 │                    │                   │                    │── check stock ─────────────────│
 │                    │                   │                    │── decrement ──────────────────►│
 │                    │                   │◄── done ──────────│              │                 │
 │                    │                   │                    │              │                 │
 │                    │                   │── DB::commit() ────────────────────►│               │
 │                    │                   │                    │              │                 │
 │                    │                   │── buildPaymentUrl(order) ──────────────────────────►│
 │                    │                   │◄── payUrl ─────────────────────────────────────────│
 │                    │◄── (order, payUrl)│                    │              │                 │
 │◄── redirect to payUrl ─────────────────│                   │              │                 │
```

### IPN Callback Flow (MoMo → ProcessIPNJob)

```
MoMo Server   MoMoController    ProcessIPNJob    Cache Lock    MoMoService       DB
     │               │                 │               │              │           │
     │── POST /ipn ──►│                │               │              │           │
     │               │── verifySignature()             │              │           │
     │               │── dispatch(ProcessIPNJob) ─────►│              │           │
     │◄── 204 ────────│                │               │              │           │
     │               │                │               │              │           │
     │               │                │── Cache::lock(ipn_lock_X_momo, 60) ──────►│
     │               │                │◄── lock acquired ────────────│           │
     │               │                │               │              │           │
     │               │                │── Orders::find(orderId) ─────────────────►│
     │               │                │◄── order ───────────────────────────────│
     │               │                │               │              │           │
     │               │                │── processIpnPayment(order, data) ───────►│
     │               │                │               │              │── check idempotency ─►│
     │               │                │               │              │◄── not processed ────│
     │               │                │               │              │── save PaymentTransaction ►│
     │               │                │               │              │── update order status ─────►│
     │               │                │               │              │── PaymentMetrics::record() │
     │               │                │◄── done ───────────────────────           │           │
     │               │                │── lock.release() ─────────────►│          │           │
     │               │                │               │              │           │
     │               │                │── Log::info(orderId, transId, duration_ms)             │
```

### Stuck Order Cancellation Flow

```
Scheduler     CancelStuckOrdersCommand       DB              Log
    │                    │                   │                │
    │── every 15 min ────►│                  │                │
    │                    │── query PENDING_PAYMENT > 30min ──►│
    │                    │◄── [order1, order2...] ────────────│
    │                    │                   │                │
    │                    │  for each order:  │                │
    │                    │── DB::transaction() ──────────────►│
    │                    │── variant.increment(stock, qty) ──►│
    │                    │── order.update(CANCEL) ────────────►│
    │                    │── commit() ────────────────────────►│
    │                    │                   │                │
    │                    │── Log::info(orderId, elapsed_min) ─────────────────►│
    │                    │                   │                │
    │◄── Command::SUCCESS │                  │                │
```

---

## Correctness Properties

*A property is a characteristic or behavior that should hold true across all valid executions of a system — essentially, a formal statement about what the system should do. Properties serve as the bridge between human-readable specifications and machine-verifiable correctness guarantees.*

### Property 1: Checkout Stock Conservation

*For any* product variant with initial stock `S` and an order for quantity `Q` where `Q <= S`, after a successful `CheckoutService::createOrder()`, the variant's stock shall be exactly `S - Q`. Conversely, if the checkout fails for any reason (exception thrown), the stock shall remain `S` unchanged.

**Validates: Requirements 3.1, 3.6**

---

### Property 2: Oversell Prevention

*For any* product variant with stock `S` and a requested quantity `Q > S`, `CheckoutService::createOrder()` SHALL throw an `InvalidArgumentException` and the variant's stock SHALL remain `S` after the exception.

**Validates: Requirements 3.2, 5.5**

---

### Property 3: Coupon Discount Bounds

*For any* percentage coupon with cap `max_discount = C`, and *for any* order subtotal `> min_order_amount`, `Coupon::calculateDiscount()` SHALL return a value in the range `[0, C]`. Additionally, *for any* subtotal `S < min_order_amount`, the return value SHALL be `0`.

**Validates: Requirements 3.4, 3.5**

---

### Property 4: Online Payment Status Routing

*For any* valid order created with `payment_method` in `{MOMO, VNPAY}`, the resulting order's `status` SHALL be `OrderStatus::PENDING_PAYMENT (4)`. For any order created with `payment_method` in `{COD, BANK_TRANSFER}`, the status SHALL be `OrderStatus::PROCESS (1)`.

**Validates: Requirements 4.2, 4.6**

---

### Property 5: IPN Status Transition Correctness

*For any* order in `PENDING_PAYMENT` state: if `processIpnPayment()` receives `resultCode = 0`, the order's `status` SHALL transition to `PROCESS (1)`. If `resultCode != 0`, the order's `status` SHALL transition to `CANCEL (3)`. No other transitions are valid from `PENDING_PAYMENT`.

**Validates: Requirements 4.3, 4.4**

---

### Property 6: IPN Idempotency

*For any* order and *for any* number of times `ProcessIPNJob` is dispatched with the same `(orderId, gateway)`, there SHALL be exactly one `PaymentTransaction` record with `status = 'paid'` in the database. The order's stock SHALL not be decremented more than once.

**Validates: Requirements 3.3, 6.4**

---

### Property 7: Stuck Order Cancellation Boundary

*For any* order in `PENDING_PAYMENT` where `created_at < now() - 30 minutes`, running `orders:cancel-stuck` SHALL set `status = CANCEL`, `payment_status = CANCELLED`, and restore each `ProductVariants.stock` by the ordered quantity. For any order where `created_at >= now() - 30 minutes`, the command SHALL leave the order unchanged.

**Validates: Requirements 7.2, 7.3, 7.6**

---

### Property 8: Correlation ID Uniqueness and Presence

*For any* two distinct HTTP requests, their `X-Correlation-ID` response headers SHALL be different values. *For any* single request without an `X-Correlation-ID` header, the response SHALL contain a valid UUID v4 in `X-Correlation-ID`. *For any* `Log::*` call made during a request, the log context SHALL contain a `correlation_id` field matching the request's correlation ID.

**Validates: Requirements 8.1, 8.2, 8.3, 8.6**

---

### Property 9: PaymentMetrics Counting Accuracy

*For any* gateway `G`, after calling `recordSuccess(G)` exactly `S` times and `recordFailure(G, reason)` exactly `F` times within the same day, `getStats(G)` SHALL return `['success' => S, 'failure' => F, 'rate' => S/(S+F)]`. When `S + F = 0`, the `rate` SHALL be `0.0`.

**Validates: Requirements 9.2, 9.3, 9.4, 9.6**


---

## Error Handling

### Checkout Failure Modes

| Failure | Where detected | Behavior | Recovery |
|---------|---------------|----------|----------|
| Invalid coupon | `CouponService::validate()` | Throw `\Exception`, rollback | User sees error, re-enter coupon |
| Out of stock | `ProductService::validatePurchase()` | Throw `InvalidArgumentException`, rollback | User sees "hết hàng" message |
| Concurrent oversell | `ProductService::decrementStockWithLock()` | Throw `InvalidArgumentException`, rollback, stock unchanged | One user succeeds, other retries |
| DB transaction failure | `DB::commit()` | Throw, rollback all changes | Retry checkout |
| Email failure | `OrderConfirmation::notify()` | Log warning, **do NOT rollback** | Email retried separately, order still created |
| Admin notification failure | `AdminNotification::notifyNewOrder()` | Swallowed, log nothing | Non-critical — order still created |

**Design decision:** Email failure không làm rollback order vì đây là side effect non-critical. User đã tạo order thành công. Email retry là concern riêng.

### IPN Failure Modes

| Failure | Behavior | Recovery |
|---------|----------|----------|
| Lock busy (concurrent job) | Log warning, return without throw, no retry | Second job skipped — idempotency handles |
| Order not found | Log error, return without throw | Investigate manually via runbook |
| Invalid state transition | Log warning, return | Order already in terminal state — no action |
| Gateway service throws | Log error, throw → queue retry (tries=3, backoff=10s) | Automatic retry 3 times |
| Lock expire without release | Lock auto-expires after 60s TTL | Next job attempt can acquire lock |

### Stuck Order Cancellation Failure Modes

| Failure | Behavior | Recovery |
|---------|----------|----------|
| DB transaction fails on one order | Log error, continue to next order | Re-run command — already-cancelled orders skipped |
| Variant no longer exists | `if ($detail->productVariant)` guard prevents NPE | Stock silently not restored — log for investigation |
| Command runs during IPN processing | IPN commits first → order no longer PENDING_PAYMENT → not selected by command | Race-safe by design |

### Transaction Boundaries

```
CheckoutService::createOrder()
│
├── DB::beginTransaction()
│   ├── orderRepository->create()              [INSERT orders]
│   ├── order->orderDetails()->insert()        [INSERT order_details]
│   ├── decrementStockWithLock() × N           [SELECT FOR UPDATE + UPDATE product_variants]
│   ├── couponService->recordUsage()           [INSERT coupon_usages]
│   └── DB::commit()
│
│   ON EXCEPTION:
│   └── DB::rollBack()  ← ALL changes undone atomically
│
└── OUTSIDE transaction (cannot rollback):
    ├── OrderConfirmation::notify()            [Email — side effect]
    └── AdminNotification::notifyNewOrder()    [Notification — side effect]

CancelStuckOrdersCommand (per order):
│
├── DB::transaction()
│   ├── variant->increment(stock) × N          [UPDATE product_variants]
│   └── order->update(CANCEL/CANCELLED)        [UPDATE orders]
│
│   ON EXCEPTION:
│   └── DB::rollBack()  ← per-order rollback, command continues to next order
```

---

## Testing Strategy

### Dual Testing Approach

Kết hợp unit tests (ví dụ cụ thể, edge cases) với property-based tests (universal properties):

- **Unit/Feature tests (SQLite):** Verify specific examples, mocked services, coupon logic, state machine rules
- **Property tests (PHPUnit + data providers):** Verify universal properties với multiple input combinations
- **Integration tests (MySQL):** Verify concurrency với `lockForUpdate()`, real DB locks

### Property-Based Testing

Thư viện: **`eris/eris`** (PHP property-based testing library) hoặc dùng PHPUnit `@dataProvider` với generated datasets cho properties không cần true randomness. Mỗi property test chạy tối thiểu 100 iterations.

Tag format: `Feature: level-up-to-senior, Property {N}: {description}`

**Property 1 — Stock Conservation:**
```php
/**
 * @dataProvider stockConservationProvider
 * Feature: level-up-to-senior, Property 1: Checkout stock conservation
 */
public function test_checkout_conserves_stock(int $initialStock, int $orderQty): void
{
    $variant = ProductVariants::factory()->create(['stock' => $initialStock]);
    // ... create order with orderQty ...
    $checkoutService->createOrder($data);
    $this->assertEquals($initialStock - $orderQty, $variant->fresh()->stock);
}

public static function stockConservationProvider(): array
{
    return array_map(
        fn ($i) => [rand(2, 100), rand(1, 1)],  // stock, qty where qty <= stock
        range(0, 99)
    );
}
```

**Property 3 — Coupon Bounds:**
```php
/**
 * Feature: level-up-to-senior, Property 3: Coupon discount bounds
 */
public function test_percent_coupon_never_exceeds_cap(int $subtotal, float $cap): void
{
    $coupon = Coupon::factory()->percent()->create(['max_discount' => $cap, 'value' => 50]);
    $discount = $coupon->calculateDiscount($subtotal);
    $this->assertLessThanOrEqual($cap, $discount);
    $this->assertGreaterThanOrEqual(0, $discount);
}
```

### Unit Test Requirements per Phase

**Phase 1:** ≥15 new test cases covering:
- `CheckoutService::createOrder()` stock deduction
- `CheckoutService::createOrder()` rollback on failure
- `Coupon::calculateDiscount()` min_order_amount boundary
- `Coupon::calculateDiscount()` max_discount cap
- `ProcessIPNJob` idempotency (sync queue, dispatch twice)

**Phase 2:** ≥10 new test cases covering:
- `OrderStatus::PENDING_PAYMENT` values and transitions
- `CheckoutService` sets `PENDING_PAYMENT` for online payments
- `MoMoService::processIpnPayment()` state transitions
- `CancelStuckOrdersCommand` time boundary (31-min vs 5-min orders)

**Phase 3:** ≥8 new test cases covering:
- `CorrelationIdMiddleware` injects and returns header
- Two requests have different correlation IDs
- `PaymentMetrics::getStats()` counting accuracy

**Integration tests (MySQL):** ≥3 tests:
- Concurrent checkout → exactly one succeeds, stock never negative
- `lockForUpdate()` prevents oversell

### Test File Cleanup

Remove or fix non-executable files in `tests/` directory (files without `Test` suffix that are not base classes):
- Audit: `find tests/ -name "*.php" | xargs grep -L "extends TestCase"` to identify orphans
- Fix: rename to `*Test.php` or move to `tests/Fixtures/` if they are test helpers


---

## Phase 3 & 4 Documentation Artifacts

### ADR 001 — Inventory Concurrency (`docs/adr/001-inventory-concurrency.md`)

```markdown
# ADR 001: Pessimistic Locking for Inventory Concurrency

## Status
Accepted

## Context
CheckoutService::createOrder() giảm stock cho ProductVariants. Không có locking, 
hai concurrent requests đều đọc stock=1, cả hai pass validation, cả hai deduct → stock=-1 (oversell).

## Decision
Dùng pessimistic lock (SELECT ... FOR UPDATE) trong ProductService::decrementStockWithLock().
Lock được held trong transaction của CheckoutService::createOrder().

## Consequences
**Pros:**
- Đảm bảo correctness tuyệt đối — không thể oversell
- Đơn giản, không cần code phức tạp
- MySQL 8.0 hỗ trợ tốt, behavior predictable

**Cons:**
- Giảm concurrency khi nhiều user cùng mua variant phổ biến (hotspot)
- Cần transaction — không dùng được cho non-transactional operations

## Alternatives Considered
1. **Optimistic locking** (`version` column): Phức tạp hơn (retry logic), khó implement đúng.
2. **Queue serialization**: Đưa checkout vào queue để xử lý tuần tự — latency cao (>1s/checkout).
3. **Application-level mutex**: Không atomic với DB write, không work khi scale out.
```

### ADR 002 — SQLite vs MySQL Testing (`docs/adr/002-sqlite-vs-mysql-testing.md`)

```markdown
# ADR 002: SQLite in-memory for Unit/Feature, MySQL for Integration

## Status
Accepted

## Context
phpunit.xml dùng SQLite in-memory cho tất cả tests. SQLite không support
SELECT ... FOR UPDATE đúng như MySQL — cần MySQL để test locking behavior.

## Decision
Hai-tier database strategy:
- Unit + Feature → SQLite :memory: (nhanh, isolated)
- Integration → MySQL 8.0 service container trong CI

## Consequences
**Pros:** Fast feedback loop cho unit tests, accurate behavior cho integration tests.
**Cons:** CI cần thêm ~30s để spin up MySQL container.
```

### Runbook: Payment Failure (`docs/runbooks/payment-failure.md`)

```markdown
# Runbook: MoMo/VNPay IPN Failure

## Symptoms
- Orders stuck ở PENDING_PAYMENT > 30 phút
- `payment_transactions.status = 'pending'` > 1 tiếng không update

## Diagnose
```sql
-- Tìm stuck orders
SELECT id, order_number, created_at, status, payment_status
FROM orders WHERE status = 4 AND created_at < NOW() - INTERVAL 30 MINUTE;

-- Tìm IPN logs
SELECT * FROM payment_transactions WHERE gateway = 'momo'
AND created_at > NOW() - INTERVAL 2 HOUR ORDER BY created_at DESC LIMIT 20;
```
php artisan tinker → App\Helpers\PaymentMetrics::getStats('momo')

## Recover
1. php artisan orders:cancel-stuck (cancel stuck, restore stock)
2. Nếu user đã bị charge nhưng order bị cancel → tạo order mới thủ công hoặc hoàn tiền

## Escalate
MoMo IPN không về sau 2 tiếng → contact MoMo tech support với transId từ payment_transactions
```

### Runbook: Stuck Orders (`docs/runbooks/stuck-orders.md`)

```markdown
# Runbook: Stuck Orders Detection and Resolution

## Symptoms
- `orders.status = 4` xuất hiện nhiều trong DB
- Customer complain không nhận được order confirmation

## Diagnose
```sql
SELECT COUNT(*), MIN(created_at), MAX(created_at)
FROM orders WHERE status = 4;
```

## Recover
1. php artisan orders:cancel-stuck --dry-run (preview)
2. php artisan orders:cancel-stuck (execute)
3. Verify: php artisan tinker → Orders::where('status', 4)->count()

## Escalate
Nếu stuck orders tái diễn liên tục → investigate IPN URL reachability từ MoMo/VNPay
```

---

*Design document version 1.0 — covers all 13 requirements across 4 phases.*
