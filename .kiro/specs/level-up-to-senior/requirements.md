# Requirements Document

## Introduction

Roadmap chuyển đổi từ strong mid-level lên senior backend engineer thông qua việc cải tiến project Laravel/PHP thực tế (WooCommerce clone tại `/woocommerce`). Spec này định nghĩa 4 phase công việc kéo dài 12 tuần, bao phủ: Engineering Baseline (CI/test), Checkout Reliability (transaction/concurrency), Observability & Documentation, và Technical Leadership Artifacts. Mỗi requirement được gắn với WHY rõ ràng, acceptance criteria có thể verify, và code example cụ thể để người thực hiện hiểu đúng mức độ kỳ vọng.

## Glossary

- **CI_Pipeline**: GitHub Actions workflow tại `.github/ci.yml` chạy khi push/PR vào nhánh `develop`
- **CheckoutService**: `App\Services\Users\CheckoutService` — service điều phối toàn bộ luồng tạo đơn hàng
- **OrdersService**: `App\Services\Admin\OrdersService` — service quản lý đơn hàng phía admin
- **OrderStatus**: `App\Enums\OrderStatus` — enum trạng thái đơn hàng (hiện tại: PROCESS=1, DELIVERED=2, CANCEL=3)
- **ProcessIPNJob**: `App\Jobs\ProcessIPNJob` — queue job xử lý IPN callback từ MoMo/VNPay
- **ProductVariants**: `App\Models\ProductVariants` — model biến thể sản phẩm, có field `stock`
- **MoMoService**: `App\Services\Payment\MoMoService` — service tích hợp cổng thanh toán MoMo
- **Coupon**: `App\Models\Coupon` — model mã giảm giá với đầy đủ logic validate
- **CouponService**: `App\Services\Users\CouponService` — service validate và ghi nhận sử dụng coupon
- **Larastan**: PHPStan dành riêng cho Laravel, phân tích static type checking
- **ADR**: Architecture Decision Record — tài liệu ghi lại quyết định kiến trúc và lý do
- **Correlation_ID**: UUID được sinh ra mỗi request, truyền qua toàn bộ log để trace request lifecycle
- **Pessimistic_Lock**: `lockForUpdate()` trong Eloquent — khóa DB row để tránh race condition
- **Idempotency_Guard**: Cơ chế đảm bảo một operation chỉ được thực thi một lần dù được gọi nhiều lần
- **Stuck_Order**: Đơn hàng ở trạng thái `PENDING_PAYMENT` quá X phút mà không có IPN callback về

---

## Phase 1 — Engineering Baseline (Tuần 1–2)

### Requirement 1: Fix CI Pipeline

**User Story:** As a senior engineer, I want a working CI pipeline that runs tests and lint on every PR, so that the team catches regressions automatically before merging.

**WHY:** CI hiện tại broken hoàn toàn — YAML syntax thiếu `jobs:` key, không chạy test, không chạy lint. Một CI broken còn tệ hơn không có CI vì nó tạo cảm giác an toàn giả. Senior engineer phải là người đảm bảo quality gate hoạt động.

#### Acceptance Criteria

1. WHEN a pull request is opened against the `develop` branch, THE CI_Pipeline SHALL run and complete within 5 minutes without syntax errors
2. WHEN the CI_Pipeline runs, THE CI_Pipeline SHALL execute `./vendor/bin/phpunit --testsuite=Unit,Feature` and report pass/fail status
3. WHEN the CI_Pipeline runs, THE CI_Pipeline SHALL execute `./vendor/bin/pint --test` and fail the build if any formatting violations are detected
4. IF the `jobs:` key is missing from `.github/ci.yml`, THEN THE CI_Pipeline SHALL fail with a descriptive YAML parse error visible in GitHub Actions UI
5. WHEN the CI_Pipeline runs successfully, THE CI_Pipeline SHALL cache the `vendor/` directory using a cache key based on `composer.lock` hash to reduce install time

**Definition of Done:**
- `.github/ci.yml` có cấu trúc YAML hợp lệ, validate được bằng `yamllint`
- Push một commit bất kỳ lên `develop` → GitHub Actions tab hiển thị green check
- CI log hiển thị rõ các step: Install deps → Run tests → Run lint
- CI không pass nếu có test fail hoặc pint violation


**Code Example — CI YAML fix:**
```yaml
# .github/ci.yml (fixed)
name: Laravel CI
on:
  push:
    branches: [develop]
  pull_request:
    branches: [develop]

jobs:                          # <- dòng này bị thiếu trong CI hiện tại
  test:
    runs-on: ubuntu-latest
    steps:
      - uses: actions/checkout@v3
      - uses: shivammathur/setup-php@v2
        with:
          php-version: '8.2'
          coverage: none
      - name: Cache vendor
        uses: actions/cache@v3
        with:
          path: vendor
          key: composer-${{ hashFiles('composer.lock') }}
      - run: composer install --no-interaction --prefer-dist
      - run: cp .env.testing .env
      - run: php artisan key:generate
      - run: ./vendor/bin/phpunit
      - run: ./vendor/bin/pint --test
```

---

### Requirement 2: Chuẩn hóa Test Environment

**User Story:** As a backend engineer, I want a consistent and reliable test environment, so that tests produce the same results locally and in CI without environment-specific failures.

**WHY:** `phpunit.xml` hiện tại dùng SQLite in-memory — nhanh nhưng thiếu MySQL-specific behaviors (locking, JSON columns, strict mode). Senior engineer phải đưa ra quyết định có căn cứ về trade-off này và document nó rõ ràng.

#### Acceptance Criteria

1. THE CI_Pipeline SHALL use the same `DB_CONNECTION` value as defined in `.env.testing` to ensure environment consistency
2. WHEN running `php artisan test`, THE Test_Suite SHALL complete all existing tests without database-related errors on SQLite in-memory
3. WHEN `lockForUpdate()` is used in production code, THE Test_Suite SHALL have at least one test that verifies locking behavior using a database driver that supports row-level locking
4. THE `.env.testing` file SHALL document which database driver is used and WHY, as a comment at the top of the file
5. WHERE MySQL-specific tests are required, THE CI_Pipeline SHALL spin up a MySQL 8.0 service container and run those tests in a separate test suite named `Integration`

**Definition of Done:**
- `php artisan test` pass 100% locally với SQLite
- CI có MySQL service container chạy được (health check pass)
- File `.env.testing` có comment giải thích lý do chọn SQLite/MySQL
- Có ít nhất 1 Integration test verify `lockForUpdate()` hoạt động với MySQL


---

### Requirement 3: Business-Critical Flow Tests

**User Story:** As a backend engineer, I want comprehensive tests for checkout, payment callback, inventory, and coupon flows, so that regressions in revenue-impacting code are caught immediately.

**WHY:** Hiện tại không có test nào cho checkout (chỉ có 2 test coupon invalid case), không có test nào cho inventory deduction, không có test cho IPN flow end-to-end. Đây là những flow critical nhất trong một e-commerce system. Senior engineer phải ưu tiên test coverage ở đúng nơi.

#### Acceptance Criteria

1. THE Test_Suite SHALL contain at least one test verifying that `CheckoutService::createOrder()` deducts `ProductVariants.stock` by the ordered quantity upon successful checkout
2. THE Test_Suite SHALL contain at least one test verifying that `CheckoutService::createOrder()` throws an `InvalidArgumentException` when a cart item's quantity exceeds available `ProductVariants.stock`
3. WHEN `ProcessIPNJob` is dispatched with a successful MoMo IPN payload, THE Test_Suite SHALL verify the order `payment_status` transitions to `CONFIRM` and stock is not double-decremented
4. THE Test_Suite SHALL contain at least one test verifying that `Coupon::calculateDiscount()` returns `0` when `min_order_amount` is not met
5. THE Test_Suite SHALL contain at least one test verifying that applying a `percent` coupon with `max_discount` cap does not exceed the cap
6. WHEN `CheckoutService::createOrder()` throws any exception, THE Test_Suite SHALL verify that `ProductVariants.stock` is unchanged (rollback verification)
7. THE Test_Suite SHALL remove or fix all test files that are duplicated or non-executable (e.g., `HeaderSecure.php` without `Test` suffix)

**Definition of Done:**
- `php artisan test` pass 100% với ít nhất 15 test cases mới covering các flows trên
- Test coverage cho `CheckoutService`, `MoMoService`, `CouponService` đạt ≥ 80% theo PHPUnit coverage report
- Không còn file test nào không chạy được (non-test PHP files trong `tests/` directory)

**Code Example — Stock deduction test:**
```php
public function test_checkout_decrements_stock_on_success(): void
{
    $variant = ProductVariants::factory()->create(['stock' => 10]);

    // ... setup order data với variant này, quantity = 2
    $this->checkoutService->createOrder($orderData);

    $variant->refresh();
    $this->assertEquals(8, $variant->stock);
}

public function test_checkout_rollbacks_stock_on_failure(): void
{
    $variant = ProductVariants::factory()->create(['stock' => 1]);

    // cart có 2 items: item 1 valid, item 2 vượt stock
    $this->expectException(\InvalidArgumentException::class);
    $this->checkoutService->createOrder($orderData);

    $variant->refresh();
    $this->assertEquals(1, $variant->stock); // stock phải không thay đổi
}
```


---

## Phase 2 — Checkout Reliability (Tuần 3–6)

### Requirement 4: Thêm PENDING_PAYMENT vào OrderStatus

**User Story:** As a backend engineer, I want a `PENDING_PAYMENT` order status, so that orders waiting for online payment confirmation can be tracked and distinguished from orders already confirmed.

**WHY:** Hiện tại khi user tạo đơn MoMo/VNPay, đơn được tạo với `status = PROCESS(1)` ngay cả khi chưa thanh toán. Điều này làm admin không biết đơn nào đang chờ payment — không thể detect stuck orders, không thể report chính xác. Đây là lỗi thiết kế state machine cơ bản mà senior cần fix.

#### Acceptance Criteria

1. THE `OrderStatus` enum SHALL contain a `PENDING_PAYMENT` case with integer value `4`, a `label()` returning `'Chờ thanh toán'`, and a `color()` returning `'warning'`
2. WHEN an order is created with `payment_method` of `MOMO` or `VNPAY`, THE `CheckoutService` SHALL set `status` to `OrderStatus::PENDING_PAYMENT` instead of `OrderStatus::PROCESS`
3. WHEN `ProcessIPNJob` successfully processes a paid IPN, THE `MoMoService` SHALL transition order `status` from `PENDING_PAYMENT` to `PROCESS`
4. WHEN `ProcessIPNJob` processes a failed IPN, THE `MoMoService` SHALL transition order `status` from `PENDING_PAYMENT` to `CANCEL`
5. THE `OrderStatus` enum SHALL have a method `allowedTransitions(): array` returning valid next states for each status, so that invalid transitions can be detected
6. THE Test_Suite SHALL verify that creating a MoMo order results in `PENDING_PAYMENT` status, not `PROCESS` status

**Definition of Done:**
- `OrderStatus::PENDING_PAYMENT` tồn tại với value `4`
- Tạo đơn MoMo → DB record có `status = 4`
- Sau khi IPN success → DB record có `status = 1` (PROCESS)
- Tất cả existing tests vẫn pass
- Admin panel hiển thị badge "Chờ thanh toán" màu vàng cho status này

**Code Example:**
```php
// app/Enums/OrderStatus.php
enum OrderStatus: int
{
    case PROCESS = 1;
    case DELIVERED = 2;
    case CANCEL = 3;
    case PENDING_PAYMENT = 4;  // NEW

    public function label(): string
    {
        return match ($this) {
            self::PROCESS          => __('admin.orders.status.process'),
            self::DELIVERED        => __('admin.orders.status.delivered'),
            self::CANCEL           => __('admin.orders.status.cancel'),
            self::PENDING_PAYMENT  => 'Chờ thanh toán',  // NEW
        };
    }

    public function allowedTransitions(): array
    {
        return match ($this) {
            self::PENDING_PAYMENT => [self::PROCESS, self::CANCEL],
            self::PROCESS         => [self::DELIVERED, self::CANCEL],
            self::DELIVERED       => [],
            self::CANCEL          => [],
        };
    }
}
```


---

### Requirement 5: Inventory Locking

**User Story:** As a backend engineer, I want pessimistic locking on inventory deduction, so that concurrent checkout requests cannot oversell the same product variant.

**WHY:** `ProductService::decrementStock()` hiện tại không có locking — 2 users cùng checkout variant còn 1 sản phẩm sẽ cùng pass stock check rồi cùng deduct → stock xuống -1. Đây là classic race condition trong e-commerce, và cách fix chuẩn nhất trong MySQL là `SELECT ... FOR UPDATE`.

#### Acceptance Criteria

1. WHEN `CheckoutService` deducts stock for a `ProductVariants`, THE `ProductService` SHALL acquire a pessimistic lock using `lockForUpdate()` on the variant row before reading and modifying `stock`
2. WHEN two concurrent requests attempt to purchase the last unit of a `ProductVariants`, THE System SHALL ensure exactly one succeeds and the other receives an `InvalidArgumentException` with message containing `'không đủ tồn kho'`
3. WHILE a `lockForUpdate()` transaction is active on a `ProductVariants` row, THE System SHALL hold the database lock until the transaction commits or rolls back
4. THE `ProductService` SHALL have a method `decrementStockWithLock(ProductVariants $variant, int $quantity): void` that wraps the lock and deduction logic
5. IF `ProductVariants.stock` would become negative after deduction, THEN THE `ProductService` SHALL throw an `InvalidArgumentException` before committing

**Definition of Done:**
- `ProductService::decrementStockWithLock()` method tồn tại và dùng `lockForUpdate()`
- Integration test verify concurrent requests không gây oversell (chạy với MySQL)
- `CheckoutService` gọi `decrementStockWithLock()` thay vì `decrementStock()` trực tiếp
- Stock không bao giờ xuống dưới 0 trong database

**Code Example:**
```php
// app/Services/Users/ProductService.php
public function decrementStockWithLock(ProductVariants $variant, int $quantity): void
{
    // DB::transaction() phải được gọi từ CheckoutService bên ngoài
    $locked = ProductVariants::lockForUpdate()->find($variant->id);

    if (!$locked || $locked->stock < $quantity) {
        throw new \InvalidArgumentException(
            "Sản phẩm '{$locked?->name}' không đủ tồn kho. " .
            "Còn lại: {$locked?->stock}, yêu cầu: {$quantity}"
        );
    }

    $locked->decrement('stock', $quantity);
}
```


---

### Requirement 6: Idempotency Guard trong ProcessIPNJob

**User Story:** As a backend engineer, I want `ProcessIPNJob` to be idempotent at the job level, so that MoMo/VNPay retrying IPN callbacks multiple times never results in duplicate order state transitions.

**WHY:** MoMo có thể gửi cùng 1 IPN callback nhiều lần (retry policy). `MoMoService::processIpnPayment()` có idempotency check theo `payment_status = paid`, nhưng `ProcessIPNJob` không có guard ở job level — nếu 2 job instances chạy đồng thời (queue scale-out) trước khi bất kỳ cái nào commit xong, cả 2 đều pass idempotency check cùng lúc → duplicate processing. Senior cần fix ở tầng job bằng atomic lock.

#### Acceptance Criteria

1. WHEN `ProcessIPNJob::handle()` starts, THE `ProcessIPNJob` SHALL acquire an atomic cache lock with key `ipn_lock_{orderId}_{gateway}` and TTL 60 seconds before processing
2. IF the atomic lock cannot be acquired within 5 seconds, THEN THE `ProcessIPNJob` SHALL release without throwing, logging a warning `'[IPN Job] Lock busy, skipping'`
3. WHEN the atomic lock is acquired, THE `ProcessIPNJob` SHALL release the lock in a `finally` block to prevent deadlock on exception
4. THE Test_Suite SHALL verify that dispatching `ProcessIPNJob` twice with the same `orderId` results in exactly one `PaymentTransaction` record
5. WHEN `ProcessIPNJob` completes successfully, THE `ProcessIPNJob` SHALL log a structured entry with `orderId`, `gateway`, `transId`, and processing duration in milliseconds

**Definition of Done:**
- `ProcessIPNJob::handle()` có atomic lock logic
- Test: dispatch job 2 lần → chỉ có 1 PaymentTransaction record
- Lock key format là `ipn_lock_{orderId}_{gateway}`
- `finally` block release lock trong mọi trường hợp

**Code Example:**
```php
// app/Jobs/ProcessIPNJob.php
public function handle(PaymentGateFactory $gatewayFactory): void
{
    $lockKey = "ipn_lock_{$this->orderId}_{$this->gateway}";
    $lock = Cache::lock($lockKey, 60);

    if (! $lock->block(5)) {
        Log::warning('[IPN Job] Lock busy, skipping', [
            'orderId' => $this->orderId,
            'gateway' => $this->gateway,
        ]);
        return;
    }

    try {
        $order = Orders::find($this->orderId);
        if (! $order) {
            Log::error('[IPN Job] Order not found', ['orderId' => $this->orderId]);
            return;
        }

        $start = microtime(true);
        $gateway = $gatewayFactory->make($this->gateway);
        $gateway->processIpnPayment($order, $this->ipnData);

        Log::info('[IPN Job] Done', [
            'orderId'     => $this->orderId,
            'gateway'     => $this->gateway,
            'transId'     => $this->ipnData['transId'] ?? null,
            'duration_ms' => round((microtime(true) - $start) * 1000),
        ]);
    } catch (\Throwable $e) {
        Log::error('[IPN Job] Failed', [
            'orderId' => $this->orderId,
            'error'   => $e->getMessage(),
        ]);
        throw $e;
    } finally {
        $lock->release();
    }
}
```


---

### Requirement 7: Stuck Order Detection

**User Story:** As a backend engineer, I want an automated mechanism to detect and handle orders stuck in `PENDING_PAYMENT`, so that failed online payment orders do not linger indefinitely and inventory is released.

**WHY:** Không có `PENDING_PAYMENT` state (Requirement 4) là lý do đầu tiên. Sau khi có state đó, cần một scheduler phát hiện orders không nhận được IPN trong vòng X phút và tự động cancel chúng, đồng thời trả stock về. Senior engineer phải thiết kế luồng này end-to-end.

#### Acceptance Criteria

1. THE System SHALL have an Artisan command `orders:cancel-stuck` that cancels all orders in `PENDING_PAYMENT` status older than 30 minutes
2. WHEN `orders:cancel-stuck` cancels a stuck order, THE System SHALL restore `ProductVariants.stock` for each order item quantity
3. WHEN `orders:cancel-stuck` cancels a stuck order, THE System SHALL update `order.status` to `CANCEL` and `order.payment_status` to `CANCELLED`
4. THE `orders:cancel-stuck` command SHALL be registered in `app/Console/Kernel.php` (or `routes/console.php`) to run every 15 minutes via the scheduler
5. WHEN `orders:cancel-stuck` processes orders, THE System SHALL log each cancellation with `orderId`, `order_number`, `created_at`, `elapsed_minutes`, and count of items restored
6. THE Test_Suite SHALL verify that `orders:cancel-stuck` cancels a 31-minute-old `PENDING_PAYMENT` order but does not cancel a 5-minute-old one

**Definition of Done:**
- `php artisan orders:cancel-stuck` chạy không lỗi
- Scheduler entry trong `routes/console.php` với `->everyFifteenMinutes()`
- Test verify: đơn 31 phút bị cancel, đơn 5 phút không bị cancel
- Stock được trả về sau khi cancel

**Code Example:**
```php
// app/Console/Commands/CancelStuckOrdersCommand.php
class CancelStuckOrdersCommand extends Command
{
    protected $signature   = 'orders:cancel-stuck';
    protected $description = 'Cancel orders stuck in PENDING_PAYMENT for more than 30 minutes';

    public function handle(): int
    {
        $threshold = now()->subMinutes(30);

        $stuck = Orders::where('status', OrderStatus::PENDING_PAYMENT)
            ->where('created_at', '<', $threshold)
            ->with('orderDetails.productVariant')
            ->get();

        foreach ($stuck as $order) {
            DB::transaction(function () use ($order) {
                // Restore stock
                foreach ($order->orderDetails as $detail) {
                    if ($detail->productVariant) {
                        $detail->productVariant->increment('stock', $detail->quantity);
                    }
                }

                $order->update([
                    'status'         => OrderStatus::CANCEL,
                    'payment_status' => PaymentStatus::CANCELLED,
                ]);
            });

            $this->info("Cancelled stuck order #{$order->order_number}");
            Log::info('[StuckOrder] Cancelled', [
                'orderId'          => $order->id,
                'order_number'     => $order->order_number,
                'created_at'       => $order->created_at,
                'elapsed_minutes'  => now()->diffInMinutes($order->created_at),
            ]);
        }

        $this->info("Done. Cancelled {$stuck->count()} stuck orders.");
        return Command::SUCCESS;
    }
}
```


---

## Phase 3 — Observability & Documentation (Tuần 7–10)

### Requirement 8: Structured Logging với Correlation ID

**User Story:** As a backend engineer, I want all log entries to include a correlation ID, so that I can trace the complete lifecycle of a single request across multiple log lines in production.

**WHY:** Hiện tại log chỉ có `Log::info(...)` rời rạc — không thể biết log từ request nào khi có nhiều concurrent requests. `Log::info('[IPN Job] Processing', ['orderId' => $this->orderId])` không đủ để debug issue trên production. Senior engineer phải implement structured logging đúng chuẩn.

#### Acceptance Criteria

1. THE System SHALL generate a UUID correlation ID for every incoming HTTP request and store it in `request()->headers` as `X-Correlation-ID`
2. WHEN a correlation ID is not present in the incoming request headers, THE System SHALL generate a new UUID v4 as the correlation ID
3. WHEN a log entry is written using `Log::info()`, `Log::error()`, or `Log::warning()`, THE System SHALL automatically include `correlation_id` and `request_id` in the log context
4. THE System SHALL implement a `CorrelationIdMiddleware` that sets the correlation ID at request start and adds it to the response headers
5. WHEN `ProcessIPNJob` runs in a queue worker, THE System SHALL propagate the correlation ID from the dispatching request into the job's log context
6. THE Test_Suite SHALL verify that two separate requests generate distinct correlation IDs

**Definition of Done:**
- Mọi log entry đều có field `correlation_id`
- `CorrelationIdMiddleware` được register trong `app/Http/Kernel.php` (hoặc bootstrap)
- Response header `X-Correlation-ID` hiển thị đúng value
- Test verify 2 requests có 2 correlation IDs khác nhau

**Code Example:**
```php
// app/Http/Middleware/CorrelationIdMiddleware.php
class CorrelationIdMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        $correlationId = $request->header('X-Correlation-ID') ?? (string) Str::uuid();

        // Share với toàn bộ request lifecycle
        app()->instance('correlation_id', $correlationId);

        // Attach vào mọi log entry tự động
        Log::withContext(['correlation_id' => $correlationId]);

        $response = $next($request);
        $response->headers->set('X-Correlation-ID', $correlationId);

        return $response;
    }
}
```

---

### Requirement 9: Payment Metrics Helper

**User Story:** As a backend engineer, I want helpers that record payment callback success/failure rates, so that I can monitor payment gateway health without needing a full APM setup.

**WHY:** Không biết MoMo đang fail bao nhiêu % là dấu hiệu của một system không observable. Senior engineer phải build observability từ đầu, kể cả khi chưa có Datadog/New Relic.

#### Acceptance Criteria

1. THE System SHALL have a `PaymentMetrics` helper class with methods `recordSuccess(string $gateway): void` and `recordFailure(string $gateway, string $reason): void`
2. WHEN `PaymentMetrics::recordSuccess()` is called, THE System SHALL increment a cache counter with key `payment_success_{gateway}_{date}` where `{date}` is `Y-m-d`
3. WHEN `PaymentMetrics::recordFailure()` is called, THE System SHALL increment a cache counter with key `payment_failure_{gateway}_{date}` and log the reason
4. THE `PaymentMetrics` class SHALL have a method `getStats(string $gateway, string $date): array` returning `['success' => int, 'failure' => int, 'rate' => float]`
5. THE `MoMoService` SHALL call `PaymentMetrics::recordSuccess()` or `PaymentMetrics::recordFailure()` in `processIpnPayment()` based on `resultCode`
6. THE Test_Suite SHALL verify that `getStats()` returns correct counts after calling `recordSuccess()` and `recordFailure()`

**Definition of Done:**
- `PaymentMetrics` class tồn tại và có 3 public methods
- `MoMoService::processIpnPayment()` gọi `PaymentMetrics`
- Test verify stats đúng
- Không cần external service — dùng Laravel Cache (Redis/array driver)


---

### Requirement 10: Runbooks

**User Story:** As a senior engineer, I want operational runbooks for payment failure and stuck order scenarios, so that any team member can respond to production incidents without needing to ask me directly.

**WHY:** Runbook là artifact quan trọng nhất phân biệt senior và mid-level trong production environment. Nó thể hiện khả năng think ahead về failure modes và document tribal knowledge.

#### Acceptance Criteria

1. THE System SHALL have a file `docs/runbooks/payment-failure.md` documenting steps to diagnose and resolve MoMo/VNPay IPN failures
2. THE `payment-failure.md` runbook SHALL include: symptoms, diagnostic commands (Artisan + SQL queries), escalation path, and recovery steps
3. THE System SHALL have a file `docs/runbooks/stuck-orders.md` documenting steps to detect and resolve stuck orders
4. THE `stuck-orders.md` runbook SHALL include the `orders:cancel-stuck` command, how to verify results, and how to manually reprocess a specific order
5. WHEN a new payment gateway is added, THE runbook update SHALL be part of the PR checklist

**Definition of Done:**
- 2 file runbook tồn tại tại `docs/runbooks/`
- Mỗi runbook có đủ 4 sections: Symptoms, Diagnose, Recover, Escalate
- Runbook có SQL query cụ thể để detect affected orders

**Code Example — Runbook structure:**
```markdown
# Runbook: MoMo IPN Failure

## Symptoms
- Orders stuck in `PENDING_PAYMENT` > 30 phút
- `payment_transactions` table có records với `status = pending` > 1 tiếng

## Diagnose
\`\`\`sql
-- Tìm orders bị stuck
SELECT id, order_number, created_at, status, payment_status
FROM orders
WHERE status = 4 AND created_at < NOW() - INTERVAL 30 MINUTE;

-- Tìm IPN logs gần đây
SELECT * FROM payment_transactions
WHERE gateway = 'momo' AND created_at > NOW() - INTERVAL 2 HOUR
ORDER BY created_at DESC LIMIT 20;
\`\`\`

## Recover
1. Chạy `php artisan orders:cancel-stuck` để cancel stuck orders
2. Verify: `php artisan tinker` → `Orders::where('status', 4)->count()` phải về 0

## Escalate
Nếu MoMo IPN không về sau 2 tiếng → contact MoMo technical support với `transId`
```

---

### Requirement 11: Architecture Decision Records (ADR)

**User Story:** As a senior engineer, I want ADR documents for key architectural decisions, so that future engineers understand WHY certain decisions were made and can make informed changes.

**WHY:** ADR là dấu hiệu của senior thinking — khả năng document context và trade-offs của một decision. Tuyển dụng senior thường hỏi "tại sao dùng pessimistic lock thay vì optimistic lock?" — ADR là câu trả lời được document hóa.

#### Acceptance Criteria

1. THE System SHALL have a file `docs/adr/001-inventory-concurrency.md` documenting the decision to use pessimistic locking for inventory
2. THE `001-inventory-concurrency.md` ADR SHALL include: Status, Context (problem description), Decision, Consequences (pros/cons), and Alternatives Considered
3. THE System SHALL have a file `docs/adr/002-sqlite-vs-mysql-testing.md` documenting the test database driver decision
4. WHEN a significant architectural change is made, THE PR SHALL include a new or updated ADR as part of the definition of done

**Definition of Done:**
- 2 ADR files tồn tại tại `docs/adr/`
- Mỗi ADR có đủ 5 sections: Title, Status, Context, Decision, Consequences
- ADR số 1 giải thích rõ tại sao chọn pessimistic lock thay vì optimistic lock hoặc queue


---

## Phase 4 — Technical Leadership Artifacts (Tuần 11–12)

### Requirement 12: PR Review Checklist

**User Story:** As a senior engineer, I want a PR review checklist, so that code reviews are consistent, thorough, and educate junior engineers on what to look for.

**WHY:** Senior không chỉ viết code tốt mà còn raise bar cho toàn team. Một checklist cụ thể giúp review không bị bỏ sót security, performance, test coverage — và cũng là teaching tool cho juniors.

#### Acceptance Criteria

1. THE System SHALL have a file `docs/PR_REVIEW_CHECKLIST.md` with a structured checklist for code reviewers
2. THE PR_REVIEW_CHECKLIST SHALL include sections: Code Quality, Security, Performance, Testing, and Documentation
3. THE Security section SHALL explicitly include checks for: SQL injection (raw queries without bindings), HMAC signature verification bypass, missing auth middleware on new routes
4. THE Performance section SHALL explicitly include checks for: N+1 queries (missing `with()`), missing database indexes on new columns, unguarded `lockForUpdate()` outside transactions
5. THE Testing section SHALL require: at least one test per new public method, property-based considerations for validation logic, and rollback verification for any DB-mutating code

**Definition of Done:**
- `docs/PR_REVIEW_CHECKLIST.md` tồn tại với ≥ 5 sections
- Checklist có thể dùng ngay bằng cách copy vào GitHub PR description
- Mỗi item là một checkbox `- [ ]`

---

### Requirement 13: Release Checklist

**User Story:** As a senior engineer, I want a release checklist for production deployments, so that releases are predictable and the risk of production incidents is minimized.

**WHY:** Release không có checklist → quên chạy migration, quên clear cache, quên verify IPN URL. Senior phải own release process và make it repeatable.

#### Acceptance Criteria

1. THE System SHALL have a file `docs/RELEASE_CHECKLIST.md` with a pre-release and post-release checklist
2. THE pre-release section SHALL include: run migrations in staging, smoke test checkout flow, verify `.env` production variables, confirm queue workers are running
3. THE post-release section SHALL include: monitor error logs for 15 minutes post-deploy, verify payment success rate via `PaymentMetrics`, run `orders:cancel-stuck` if needed
4. THE RELEASE_CHECKLIST SHALL have a "Rollback Plan" section with specific steps to revert a failed deployment

**Definition of Done:**
- `docs/RELEASE_CHECKLIST.md` tồn tại với 3 sections: Pre-Release, Post-Release, Rollback
- Checklist có thể dùng ngay trong buổi deploy tiếp theo

---

### Requirement 14: Testing Strategy Document

**User Story:** As a senior engineer, I want a `TESTING_STRATEGY.md` that documents the team's testing philosophy and structure, so that new engineers understand what to test, how to test it, and why.

**WHY:** Testing strategy document thể hiện senior-level thinking về quality. Nó phân biệt "viết test" với "có chiến lược về test" — một trong những thứ interviewer tìm kiếm khi evaluate senior candidates.

#### Acceptance Criteria

1. THE System SHALL have a file `TESTING_STRATEGY.md` at the project root documenting the overall testing approach
2. THE TESTING_STRATEGY SHALL define three layers: Unit (pure logic, mocked dependencies), Feature/Integration (DB interactions, HTTP requests), and Property-Based Testing (invariants)
3. THE TESTING_STRATEGY SHALL document which flows require integration tests vs unit tests, with specific examples from this codebase (e.g., "Checkout flow requires integration test because of DB transaction + stock locking")
4. THE TESTING_STRATEGY SHALL include a section on "What NOT to test" to prevent over-testing of framework internals
5. THE TESTING_STRATEGY SHALL include guidelines for test naming convention following the pattern `test_{action}_{condition}_{expected_result}`

**Definition of Done:**
- `TESTING_STRATEGY.md` tồn tại ở project root
- Document có ≥ 4 sections với examples cụ thể từ codebase này
- Naming convention được enforce trong ít nhất 5 test files mới được viết trong Phase 1


---

### Requirement 15: Post-Release Review Template

**User Story:** As a senior engineer, I want a post-release review template, so that the team learns from every release and continuously improves deployment processes.

**WHY:** Blameless post-mortems và release reviews là practices của high-performing engineering teams. Việc có template sẵn thể hiện bạn đang think về engineering culture, không chỉ viết code.

#### Acceptance Criteria

1. THE System SHALL have a file `docs/templates/POST_RELEASE_REVIEW.md` as a template for post-release reviews
2. THE POST_RELEASE_REVIEW template SHALL include sections: Release Summary, What Went Well, What Could Be Improved, Action Items, and Metrics (deployment duration, error rate, rollback needed)
3. THE Metrics section SHALL include placeholders for: time-to-deploy, number of hotfixes needed, payment success rate before/after, and error log spike count
4. THE Action Items section SHALL require each item to have an owner, due date, and success criteria

**Definition of Done:**
- `docs/templates/POST_RELEASE_REVIEW.md` tồn tại
- Template có đủ 5 sections
- Có thể điền vào ngay sau buổi deploy tiếp theo

---

## Summary: Success Metrics

Sau khi hoàn thành toàn bộ 4 Phase, các chỉ số dưới đây xác nhận progression từ mid-level lên senior:

| Metric | Trước | Sau |
|--------|-------|-----|
| CI pipeline status | ❌ Broken | ✅ Green, chạy test + lint |
| Test count (business-critical) | ~10 tests (auth/profile only) | ≥ 40 tests bao phủ checkout/payment/inventory |
| Oversell risk | ❌ Race condition tồn tại | ✅ Pessimistic lock, không thể oversell |
| Duplicate IPN processing | ❌ Có thể xảy ra | ✅ Atomic lock guard |
| Stuck order detection | ❌ Không có | ✅ Scheduler + command + test |
| Production traceability | ❌ Log rời rạc | ✅ Correlation ID trên mọi log |
| Documentation | ❌ Không có ADR/Runbook | ✅ 2 ADR + 2 Runbook + TESTING_STRATEGY |
| OrderStatus accuracy | ❌ PROCESS dù chưa thanh toán | ✅ PENDING_PAYMENT → PROCESS flow đúng |
