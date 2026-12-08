# Implementation Plan: Level Up to Senior

## Overview

Roadmap 12 tuần cải tiến kỹ thuật project Laravel/PHP WooCommerce clone. Chia thành 4 phase độc lập nhưng có dependency rõ ràng: Phase 1 (Engineering Baseline) → Phase 2 (Checkout Reliability) → Phase 3 (Observability) → Phase 4 (Technical Leadership Artifacts). Mỗi task đủ nhỏ để hoàn thành trong 1–3 giờ, có code file cụ thể, và gắn với requirement traceability.

---

## Tasks

## Phase 1 — Engineering Baseline (Tuần 1–2)

- [ ] 1. Fix CI Pipeline

  - [ ] 1.1 Sửa cấu trúc YAML `.github/ci.yml` — thêm named job `test:`
    - **WHY:** File hiện tại đặt `runs-on`, `services`, `steps` trực tiếp dưới `jobs:` thay vì bên trong named job. GitHub Actions silent-fail → mọi push đều không có quality gate. Đây là lỗi blocking mọi thứ phía sau.
    - **HOW:** Mở `.github/ci.yml`. Wrap toàn bộ nội dung dưới `jobs:` vào một named job `test:`. Thêm MySQL 8.0 service container với health-check. Thêm step cache vendor theo `composer.lock` hash. Tham khảo code example trong design.md — Phase 1 CI Pipeline.
    - **Files:** `.github/ci.yml`
    - **AFTER:** Push lên branch `develop` → GitHub Actions tab hiển thị job `test` đang chạy (không còn silent skip).
    - **DONE WHEN:** `yamllint .github/ci.yml` không báo lỗi. GitHub Actions UI hiển thị green check với đủ các steps: Install deps → Run tests → Run lint.
    - _Requirements: 1.1, 1.2, 1.3, 1.4, 1.5_

  - [ ]* 1.2 Viết integration test xác nhận CI steps chạy đúng thứ tự
    - **WHY:** Verify cấu trúc CI không bị regress trong tương lai.
    - **HOW:** Tạo `tests/Feature/CI/CiConfigTest.php` — parse `.github/ci.yml` bằng PHP yaml parser, assert có `jobs.test.runs-on`, `jobs.test.steps` với đủ các expected step names.
    - **Files:** `tests/Feature/CI/CiConfigTest.php`
    - **DONE WHEN:** Test pass với PHPUnit.
    - _Requirements: 1.1, 1.4_


- [ ] 2. Chuẩn hóa Test Environment

  - [ ] 2.1 Thêm `Integration` test suite vào `phpunit.xml` + thêm comment vào `.env.testing`
    - **WHY:** PHPUnit không biết có test suite `Integration` → không thể chạy MySQL-specific tests riêng trong CI. `.env.testing` không giải thích lý do dùng SQLite → developer sau không hiểu trade-off.
    - **HOW:** Mở `phpunit.xml`, thêm `<testsuite name="Integration"><directory>tests/Integration</directory></testsuite>`. Mở `.env.testing`, thêm comment block giải thích SQLite vs MySQL trade-off ở đầu file (xem design.md Phase 1 Test Environment). Tạo thư mục `tests/Integration/` với file `.gitkeep`.
    - **Files:** `phpunit.xml`, `.env.testing`, `tests/Integration/.gitkeep`
    - **AFTER:** `./vendor/bin/phpunit --testsuite=Integration` chạy không lỗi (0 tests, 0 failures).
    - **DONE WHEN:** `phpunit.xml` có đúng 3 suites: Unit, Feature, Integration. `.env.testing` có comment SQLite/MySQL trade-off ở dòng 1–10.
    - _Requirements: 2.1, 2.5_

  - [ ] 2.2 Audit và dọn dẹp test files không executable
    - **WHY:** File test không có suffix `Test` hoặc không extends `TestCase` sẽ không được PHPUnit pickup — gây nhầm lẫn về coverage, có thể là `HeaderSecure.php` hoặc các file helper lạc lõng.
    - **HOW:** Chạy `find tests/ -name "*.php" | xargs grep -L "extends.*TestCase"` để list orphan files. Với mỗi file: nếu là test thật → rename thành `*Test.php`; nếu là helper → move vào `tests/Fixtures/` hoặc `tests/Support/`; nếu là stale → xóa và ghi nhận lý do trong commit message.
    - **Files:** `tests/` (audit toàn bộ), bất kỳ file nào cần rename/move/xóa
    - **AFTER:** `./vendor/bin/phpunit` không còn warning về files không được load.
    - **DONE WHEN:** Không còn PHP file trong `tests/` nào thiếu `Test` suffix mà không phải base class hoặc fixture. `php artisan test` pass 100%.
    - _Requirements: 3.7_


- [ ] 3. Viết Business-Critical Flow Tests

  - [ ] 3.1 Viết Feature tests cho `CheckoutService` — stock deduction và rollback
    - **WHY:** Không có bất kỳ test nào cho checkout hiện tại → bất kỳ thay đổi nào trong Phase 2 có thể break mà không ai biết. Tests này là safety net cần có trước khi refactor.
    - **HOW:** Tạo `tests/Feature/Checkout/CheckoutServiceTest.php`. Implement: (1) `test_checkout_decrements_stock_on_success` — tạo variant với stock=10, checkout qty=2, assert stock=8 sau đó. (2) `test_checkout_rollback_on_insufficient_stock` — tạo variant với stock=1, checkout qty=2, assert `InvalidArgumentException` thrown và stock vẫn=1. Dùng `ProductVariants::factory()`, mock mail/notification để tránh side effects. Xem code example trong requirements.md Requirement 3.
    - **Files:** `tests/Feature/Checkout/CheckoutServiceTest.php`
    - **AFTER:** `./vendor/bin/phpunit --filter CheckoutServiceTest` hiển thị ≥2 tests pass.
    - **DONE WHEN:** 2 test methods chạy pass. Stock không bao giờ âm sau rollback.
    - _Requirements: 3.1, 3.2, 3.6_

  - [ ]* 3.2 Viết property test cho Stock Conservation (Property 1)
    - **Property 1: Checkout Stock Conservation**
    - **Validates: Requirements 3.1, 3.6**
    - **HOW:** Trong `CheckoutServiceTest.php`, thêm test dùng `@dataProvider stockConservationProvider`. Provider generate 50+ cặp `(initialStock, orderQty)` với `orderQty <= initialStock`. Assert: sau checkout thành công, `variant->fresh()->stock === initialStock - orderQty`.
    - **Files:** `tests/Feature/Checkout/CheckoutServiceTest.php`
    - **DONE WHEN:** Test chạy với ≥50 data sets, tất cả pass.
    - _Requirements: 3.1, 3.6_

  - [ ]* 3.3 Viết property test cho Oversell Prevention (Property 2)
    - **Property 2: Oversell Prevention**
    - **Validates: Requirements 3.2, 5.5**
    - **HOW:** Thêm data provider với `orderQty > initialStock`. Assert: `InvalidArgumentException` thrown và stock sau = stock trước (rollback). Provider generate 30+ cặp oversell scenarios.
    - **Files:** `tests/Feature/Checkout/CheckoutServiceTest.php`
    - **DONE WHEN:** Mọi oversell scenario đều throw exception và không thay đổi stock.
    - _Requirements: 3.2, 5.5_

  - [ ] 3.4 Viết Feature tests cho `ProcessIPNJob` — idempotency
    - **WHY:** IPN job dispatch 2 lần phải chỉ tạo 1 `PaymentTransaction` record. Test này verify behavior trước khi implement atomic lock ở Phase 2.
    - **HOW:** Tạo `tests/Feature/Payment/ProcessIPNJobTest.php`. Setup: tạo order, dispatch job 2 lần với cùng `orderId`. Assert `PaymentTransaction::count() === 1`. Dùng `Queue::fake()` sau đó `ProcessIPNJob::dispatchSync()` để chạy synchronously. Dùng `Cache::fake()` để simulate lock behavior.
    - **Files:** `tests/Feature/Payment/ProcessIPNJobTest.php`
    - **AFTER:** Test xác nhận idempotency guard hoạt động đúng.
    - **DONE WHEN:** Test pass. Dispatch 2 lần → đúng 1 record trong `payment_transactions`.
    - _Requirements: 3.3, 6.4_

  - [ ] 3.5 Viết Unit tests cho `CouponService` — min_order_amount và max_discount cap
    - **WHY:** Coupon calculation có 2 boundary conditions quan trọng: (1) không apply nếu subtotal < min_order_amount, (2) discount không vượt max_discount cap. Đây là business logic có thể break khi refactor.
    - **HOW:** Tạo `tests/Unit/Coupon/CouponServiceTest.php`. Test 1: tạo coupon với `min_order_amount=200000`, gọi `calculateDiscount(100000)`, assert return = 0. Test 2: tạo percent coupon `value=50%, max_discount=50000`, gọi với `subtotal=500000`, assert return ≤ 50000.
    - **Files:** `tests/Unit/Coupon/CouponServiceTest.php`
    - **DONE WHEN:** ≥4 test cases pass. Coverage cho `Coupon::calculateDiscount()` ≥ 80%.
    - _Requirements: 3.4, 3.5_

  - [ ]* 3.6 Viết property test cho Coupon Discount Bounds (Property 3)
    - **Property 3: Coupon Discount Bounds**
    - **Validates: Requirements 3.4, 3.5**
    - **HOW:** Trong `CouponServiceTest.php`, thêm data provider generate 50+ cặp `(subtotal, cap)`. Assert: với subtotal >= min_order_amount → discount ∈ [0, cap]. Với subtotal < min_order_amount → discount = 0.
    - **Files:** `tests/Unit/Coupon/CouponServiceTest.php`
    - **DONE WHEN:** 50+ scenarios pass. Không có case nào discount > cap.
    - _Requirements: 3.4, 3.5_

- [ ] 4. Checkpoint Phase 1 — Ensure all tests pass
  - Chạy `php artisan test` — tất cả tests phải xanh.
  - Chạy `./vendor/bin/pint --test` — không có formatting violation.
  - Verify `.github/ci.yml` valid YAML. Push lên develop → GitHub Actions xanh.
  - Hỏi user nếu có câu hỏi trước khi bắt đầu Phase 2.


---

## Phase 2 — Checkout Reliability (Tuần 3–6)

- [ ] 5. Implement PENDING_PAYMENT State

  - [ ] 5.1 Thêm `PENDING_PAYMENT = 4` vào `OrderStatus` enum với `allowedTransitions()`
    - **WHY:** Không có state này → admin không biết đơn nào đang chờ thanh toán, scheduler không biết đơn nào stuck. Đây là foundation cho mọi thứ trong Phase 2.
    - **HOW:** Mở `app/Enums/OrderStatus.php`. Thêm `case PENDING_PAYMENT = 4`. Thêm return value `'Chờ thanh toán'` vào `label()`. Thêm `'warning'` vào `color()`. Implement method mới `allowedTransitions(): array` và `canTransitionTo(self $next): bool` theo design.md Phase 2 OrderStatus section. Đảm bảo existing `PROCESS`, `DELIVERED`, `CANCEL` cases không bị thay đổi behavior.
    - **Files:** `app/Enums/OrderStatus.php`
    - **AFTER:** `OrderStatus::PENDING_PAYMENT->value === 4`. `OrderStatus::PENDING_PAYMENT->label() === 'Chờ thanh toán'`. `OrderStatus::PENDING_PAYMENT->color() === 'warning'`.
    - **DONE WHEN:** Enum có đúng 4 cases. `allowedTransitions()` và `canTransitionTo()` implement đầy đủ. Existing tests vẫn pass.
    - _Requirements: 4.1, 4.5_

  - [ ]* 5.2 Viết Unit tests cho `OrderStatus` state machine
    - **WHY:** State machine transitions là business logic quan trọng — sai 1 transition có thể dẫn đến order bị cancel sai hoặc không bao giờ được process.
    - **HOW:** Tạo `tests/Unit/Enums/OrderStatusTest.php`. Test: PENDING_PAYMENT → PROCESS (valid), PENDING_PAYMENT → CANCEL (valid), PENDING_PAYMENT → DELIVERED (invalid), PROCESS → DELIVERED (valid), DELIVERED → anything (invalid), CANCEL → anything (invalid). Assert `canTransitionTo()` return đúng true/false cho mỗi case.
    - **Files:** `tests/Unit/Enums/OrderStatusTest.php`
    - **DONE WHEN:** ≥8 test cases pass covering tất cả valid và invalid transitions.
    - _Requirements: 4.1, 4.5_

  - [ ] 5.3 Modify `CheckoutService::createOrder()` — routing status theo payment method
    - **WHY:** Hiện tại `createOrder()` hardcode `status = PROCESS` cho mọi payment method. Online payment (MoMo/VNPay) cần `PENDING_PAYMENT` vì tiền chưa về.
    - **HOW:** Mở `app/Services/Users/CheckoutService.php`. Tìm chỗ set `'status'` trong `orderRepository->create()`. Thêm logic: nếu `payment_method` là `PaymentMethod::MOMO->value` hoặc `PaymentMethod::VNPAY->value` → set `OrderStatus::PENDING_PAYMENT->value`, ngược lại set `OrderStatus::PROCESS->value`. Xem code diff trong design.md Phase 2 CheckoutService section. Không thay đổi logic stock deduction — vẫn deduct ngay khi tạo order.
    - **Files:** `app/Services/Users/CheckoutService.php`
    - **AFTER:** Tạo đơn MoMo → `orders.status = 4` trong DB. Tạo đơn COD → `orders.status = 1`.
    - **DONE WHEN:** `test_momo_order_has_pending_payment_status` pass. Existing COD checkout tests vẫn pass.
    - _Requirements: 4.2, 4.6_

  - [ ]* 5.4 Viết property test cho Online Payment Status Routing (Property 4)
    - **Property 4: Online Payment Status Routing**
    - **Validates: Requirements 4.2, 4.6**
    - **HOW:** Tạo `tests/Feature/Checkout/PaymentRoutingTest.php`. Data provider: `[MOMO, VNPAY]` → expect `PENDING_PAYMENT`; `[COD, BANK_TRANSFER]` → expect `PROCESS`. Assert cho mỗi payment method.
    - **Files:** `tests/Feature/Checkout/PaymentRoutingTest.php`
    - **DONE WHEN:** 4 scenarios (2 online + 2 offline) pass. Không có online payment nào kết thúc với status PROCESS sau khi tạo.
    - _Requirements: 4.2, 4.6_


- [ ] 6. Implement Inventory Pessimistic Locking

  - [ ] 6.1 Implement `ProductService::decrementStockWithLock()`
    - **WHY:** `decrementStock()` hiện tại không có lock — TOCTOU race condition: 2 requests đọc `stock=1`, cả 2 pass check, cả 2 deduct → `stock=-1`. Classic oversell bug trong e-commerce.
    - **HOW:** Mở `app/Services/Users/ProductService.php`. Thêm method mới `decrementStockWithLock(ProductVariants $variant, int $quantity): void`. Bên trong: (1) `$locked = ProductVariants::lockForUpdate()->find($variant->id)`, (2) check `$locked->stock < $quantity` → throw `InvalidArgumentException` với message chứa `'không đủ tồn kho'`, (3) `$locked->decrement('stock', $quantity)`, (4) update parent product stock status nếu cần. Method KHÔNG tự mở transaction — caller (`CheckoutService`) đã có `DB::transaction()`. Xem full code trong design.md Phase 2 ProductService section.
    - **Files:** `app/Services/Users/ProductService.php`
    - **AFTER:** Method tồn tại. Gọi method ngoài transaction sẽ không có lock (no-op, nhưng không crash).
    - **DONE WHEN:** Method `decrementStockWithLock` tồn tại. Throw `InvalidArgumentException` khi stock < quantity. Không tự mở DB transaction.
    - _Requirements: 5.1, 5.4, 5.5_

  - [ ] 6.2 Cập nhật `CheckoutService::createOrder()` — dùng `decrementStockWithLock()`
    - **WHY:** Method mới `decrementStockWithLock()` chỉ có tác dụng khi được gọi từ `CheckoutService` thay cho `decrementStock()`.
    - **HOW:** Mở `app/Services/Users/CheckoutService.php`. Trong loop xử lý cart items, thay `productService->decrementStock(...)` bằng: nếu item có `_variant_model` → gọi `productService->decrementStockWithLock($item['_variant_model'], $item['quantity'])`; nếu không có variant → giữ `decrementStock()` cũ. Đảm bảo call nằm bên trong `DB::transaction()` block đã có sẵn. Xem caller change trong design.md Phase 2 ProductService section.
    - **Files:** `app/Services/Users/CheckoutService.php`
    - **AFTER:** Checkout variant products dùng `SELECT ... FOR UPDATE`. Non-variant products giữ behavior cũ.
    - **DONE WHEN:** Existing checkout tests pass. Integration test concurrent oversell test pass (task 6.3).
    - _Requirements: 5.1, 5.3_

  - [ ]* 6.3 Viết Integration test (MySQL) — concurrent checkout không oversell
    - **WHY:** Pessimistic lock chỉ work với MySQL — không thể verify trên SQLite. Đây là test bắt buộc chạy trong suite `Integration` với MySQL 8.0.
    - **HOW:** Tạo `tests/Integration/Checkout/ConcurrentCheckoutTest.php`. Simulate 2 concurrent requests: dùng 2 DB connections riêng để start transaction, cả 2 attempt `decrementStockWithLock()` với variant `stock=1, qty=1`. Assert: đúng 1 thành công, 1 throw `InvalidArgumentException`. Verify `stock` trong DB = 0 sau đó (không âm). Annotate class với `@group integration`.
    - **Files:** `tests/Integration/Checkout/ConcurrentCheckoutTest.php`
    - **DONE WHEN:** Test pass trên MySQL. `stock` không bao giờ < 0. Chạy được với `./vendor/bin/phpunit --testsuite=Integration`.
    - _Requirements: 5.2, 5.3_


- [ ] 7. Implement IPN Idempotency Guard

  - [ ] 7.1 Thêm atomic cache lock vào `ProcessIPNJob::handle()`
    - **WHY:** `MoMoService::processIpnPayment()` có idempotency check nhưng không atomic. Nếu 2 job instances chạy đồng thời (queue scale-out), cả 2 pass check trước khi bất kỳ cái nào commit → double processing. Cache lock giải quyết ở tầng job.
    - **HOW:** Mở `app/Jobs/ProcessIPNJob.php`. Trong `handle()`: (1) Tạo `$lockKey = "ipn_lock_{$this->orderId}_{$this->gateway}"`, (2) `$lock = Cache::lock($lockKey, 60)`, (3) `if (!$lock->block(5))` → log warning `'[IPN Job] Lock busy, skipping'` và `return` (không throw). (4) Wrap toàn bộ processing logic trong `try { ... } catch (\Throwable $e) { throw $e; } finally { $lock->release(); }`. Thêm structured logging với `duration_ms`. Xem full implementation trong design.md Phase 2 ProcessIPNJob section.
    - **Files:** `app/Jobs/ProcessIPNJob.php`
    - **AFTER:** Dispatch 2 job instances cùng orderId → chỉ 1 process, 1 skip với log warning.
    - **DONE WHEN:** Lock key format đúng. `finally` block luôn release lock. Log có `orderId`, `gateway`, `transId`, `duration_ms`.
    - _Requirements: 6.1, 6.2, 6.3, 6.5_

  - [ ] 7.2 Update `MoMoService::processIpnPayment()` — state transition từ PENDING_PAYMENT
    - **WHY:** Sau khi có `PENDING_PAYMENT` state (task 5.1), `processIpnPayment()` cần validate state transition trước khi update order. Không thể transition từ `DELIVERED` hoặc `CANCEL` sang `PROCESS`.
    - **HOW:** Mở `app/Services/Payment/MoMoService.php`. Trong `processIpnPayment()`: (1) Thêm idempotency check — nếu đã có `PaymentTransaction` với `status='paid'` → log và return sớm. (2) Thêm state machine validation: lấy `$currentStatus = OrderStatus::from($order->status)`, tính `$targetStatus`, gọi `$currentStatus->canTransitionTo($targetStatus)` → nếu false → log warning và return. (3) Thêm `PaymentMetrics::recordSuccess/recordFailure()` call sau khi update. Xem full implementation trong design.md Phase 2 MoMoService section.
    - **Files:** `app/Services/Payment/MoMoService.php`
    - **AFTER:** IPN success trên order `PENDING_PAYMENT` → transition sang `PROCESS`. IPN trên order `DELIVERED` → skip với warning log.
    - **DONE WHEN:** State machine validation hoạt động. `PaymentMetrics` được gọi. Idempotency check tồn tại.
    - _Requirements: 4.3, 4.4, 9.5_

  - [ ]* 7.3 Viết property test cho IPN Idempotency (Property 6)
    - **Property 6: IPN Idempotency**
    - **Validates: Requirements 3.3, 6.4**
    - **HOW:** Trong `ProcessIPNJobTest.php`, thêm test dispatch job 2, 3, 5 lần với cùng orderId. Assert: `PaymentTransaction::where('status', 'paid')->count() === 1` mọi lúc. Stock không bị deduct nhiều lần. Dùng data provider với N = [2, 3, 5].
    - **Files:** `tests/Feature/Payment/ProcessIPNJobTest.php`
    - **DONE WHEN:** 3 scenarios (2x, 3x, 5x dispatch) đều pass. Đúng 1 paid transaction record.
    - _Requirements: 3.3, 6.4_

  - [ ]* 7.4 Viết property test cho IPN Status Transition (Property 5)
    - **Property 5: IPN Status Transition Correctness**
    - **Validates: Requirements 4.3, 4.4**
    - **HOW:** Tạo test: order ở `PENDING_PAYMENT` + `resultCode=0` → expect `status=PROCESS`. Order ở `PENDING_PAYMENT` + `resultCode≠0` → expect `status=CANCEL`. Order ở `PROCESS` + bất kỳ IPN → expect không thay đổi (invalid transition). Data provider cover resultCode = [0, 1, 4001, 9000].
    - **Files:** `tests/Feature/Payment/MoMoServiceTest.php`
    - **DONE WHEN:** 4 resultCode scenarios × 2 starting states pass. Không có invalid transition nào được thực hiện.
    - _Requirements: 4.3, 4.4_


- [ ] 8. Implement Stuck Order Scheduler

  - [ ] 8.1 Tạo Artisan command `orders:cancel-stuck`
    - **WHY:** Sau khi có `PENDING_PAYMENT` state, cần automated cleanup — stuck orders tie up inventory indefinitely nếu không có scheduler cancel chúng.
    - **HOW:** Tạo `app/Console/Commands/CancelStuckOrdersCommand.php`. Implement `handle()`: (1) Query orders với `status = PENDING_PAYMENT` và `created_at < now()->subMinutes(30)` với eager load `orderDetails.productVariant`. (2) Với mỗi order: wrap trong `DB::transaction()`, increment stock cho từng variant, update order status. (3) Thêm `--dry-run` flag để preview. (4) Log mỗi cancellation với `orderId`, `order_number`, `created_at`, `elapsed_minutes`, `items_restored`. Xem full implementation trong design.md Phase 2 CancelStuckOrdersCommand section.
    - **Files:** `app/Console/Commands/CancelStuckOrdersCommand.php`
    - **AFTER:** `php artisan orders:cancel-stuck` chạy không lỗi. `php artisan orders:cancel-stuck --dry-run` preview mà không thay đổi data.
    - **DONE WHEN:** Command tồn tại và đăng ký. `php artisan list` hiển thị command. `--dry-run` flag hoạt động.
    - _Requirements: 7.1, 7.2, 7.3, 7.5_

  - [ ] 8.2 Đăng ký scheduler `everyFifteenMinutes()` trong `routes/console.php`
    - **WHY:** Command cần chạy tự động — không phải manually. Scheduler Laravel là mechanism đúng.
    - **HOW:** Mở `routes/console.php`. Thêm `Schedule::command('orders:cancel-stuck')->everyFifteenMinutes();`. Verify format theo Laravel 10/11 scheduler syntax.
    - **Files:** `routes/console.php`
    - **AFTER:** `php artisan schedule:list` hiển thị `orders:cancel-stuck` chạy mỗi 15 phút.
    - **DONE WHEN:** Scheduler entry tồn tại. `php artisan schedule:list` hiển thị đúng interval.
    - _Requirements: 7.4_

  - [ ]* 8.3 Viết Feature tests cho `CancelStuckOrdersCommand` — time boundary
    - **Property 7: Stuck Order Cancellation Boundary**
    - **Validates: Requirements 7.2, 7.3, 7.6**
    - **HOW:** Tạo `tests/Feature/Commands/CancelStuckOrdersCommandTest.php`. Test 1: tạo order `PENDING_PAYMENT` với `created_at = now()->subMinutes(31)` → chạy command → assert `status = CANCEL`, stock restored. Test 2: tạo order `PENDING_PAYMENT` với `created_at = now()->subMinutes(5)` → chạy command → assert order không thay đổi. Test 3: verify `--dry-run` không thay đổi data.
    - **Files:** `tests/Feature/Commands/CancelStuckOrdersCommandTest.php`
    - **DONE WHEN:** 3 test cases pass. 31-min order bị cancel, 5-min order không bị cancel. Stock được restore sau cancel.
    - _Requirements: 7.2, 7.3, 7.6_

- [ ] 9. Checkpoint Phase 2 — Ensure all tests pass
  - Chạy `php artisan test` — tất cả Unit + Feature tests phải xanh.
  - Chạy `./vendor/bin/phpunit --testsuite=Integration` (nếu MySQL available).
  - Verify `orders:cancel-stuck --dry-run` chạy không lỗi trên environment test.
  - Hỏi user nếu có câu hỏi trước khi bắt đầu Phase 3.


---

## Phase 3 — Observability & Documentation (Tuần 7–10)

- [ ] 10. Implement Structured Logging với Correlation ID

  - [ ] 10.1 Tạo `CorrelationIdMiddleware`
    - **WHY:** Log rời rạc không có context → không thể trace request lifecycle trên production khi có concurrent requests. Correlation ID là UUID gắn với mỗi request, inject vào mọi log line.
    - **HOW:** Tạo `app/Http/Middleware/CorrelationIdMiddleware.php`. Implement `handle()`: (1) `$correlationId = $request->header('X-Correlation-ID') ?? (string) Str::uuid()`, (2) `app()->instance('correlation_id', $correlationId)`, (3) `Log::withContext(['correlation_id' => $correlationId, 'request_id' => (string) Str::uuid()])`, (4) `$response = $next($request)`, (5) `$response->headers->set('X-Correlation-ID', $correlationId)`. Xem full implementation trong design.md Phase 3 CorrelationIdMiddleware section.
    - **Files:** `app/Http/Middleware/CorrelationIdMiddleware.php`
    - **AFTER:** Mọi `Log::*` call trong request lifecycle tự động có `correlation_id` field.
    - **DONE WHEN:** Middleware file tồn tại. `Log::withContext()` được gọi với đúng keys.
    - _Requirements: 8.1, 8.3, 8.4_

  - [ ] 10.2 Đăng ký `CorrelationIdMiddleware` trong HTTP Kernel
    - **WHY:** Middleware chỉ active khi được register — nếu không register, nó không bao giờ chạy.
    - **HOW:** Mở `app/Http/Kernel.php`. Thêm `\App\Http\Middleware\CorrelationIdMiddleware::class` vào `$middleware` array (global middleware, không phải route group). Đảm bảo đặt trước các middleware khác để correlation ID available sớm nhất.
    - **Files:** `app/Http/Kernel.php`
    - **AFTER:** Mọi HTTP request đều trigger middleware. Response có header `X-Correlation-ID`.
    - **DONE WHEN:** Middleware trong `$middleware` array. `php artisan route:list` không lỗi. Test request trả về `X-Correlation-ID` header.
    - _Requirements: 8.4_

  - [ ] 10.3 Propagate correlation ID vào `ProcessIPNJob`
    - **WHY:** Queue jobs chạy ngoài HTTP context — không tự inherit correlation ID. Nếu không propagate, log từ job không traceable với request tạo ra nó.
    - **HOW:** Mở `app/Jobs/ProcessIPNJob.php`. Thêm property `private ?string $correlationId = null`. Trong constructor: `$this->correlationId = app('correlation_id', null)`. Trong đầu `handle()`: `Log::withContext(['correlation_id' => $this->correlationId ?? 'queue-no-context'])`. Xem design.md Phase 3 Queue propagation section.
    - **Files:** `app/Jobs/ProcessIPNJob.php`
    - **AFTER:** Log từ IPN job có `correlation_id` matching với request dispatch nó.
    - **DONE WHEN:** Property `correlationId` tồn tại. Log context được set trong `handle()`. Không crash khi `app('correlation_id')` null.
    - _Requirements: 8.5_

  - [ ]* 10.4 Viết property test cho Correlation ID Uniqueness (Property 8)
    - **Property 8: Correlation ID Uniqueness and Presence**
    - **Validates: Requirements 8.1, 8.2, 8.3, 8.6**
    - **HOW:** Tạo `tests/Feature/Middleware/CorrelationIdMiddlewareTest.php`. Test 1: 2 requests riêng biệt → `X-Correlation-ID` response headers phải khác nhau. Test 2: request không có `X-Correlation-ID` header → response có UUID v4 hợp lệ trong header. Test 3: request có `X-Correlation-ID: custom-id` → response trả về đúng `custom-id`. Data provider: 20 pairs of requests, assert all IDs unique.
    - **Files:** `tests/Feature/Middleware/CorrelationIdMiddlewareTest.php`
    - **DONE WHEN:** 3 test cases pass. 20 random requests đều có unique correlation IDs. UUID v4 format validated.
    - _Requirements: 8.1, 8.2, 8.3, 8.6_


- [ ] 11. Implement PaymentMetrics Helper

  - [ ] 11.1 Tạo `PaymentMetrics` helper class
    - **WHY:** Không biết MoMo đang fail bao nhiêu % = system không observable. Class này cho phép query stats ngay qua `php artisan tinker` hoặc admin endpoint — không cần Datadog/New Relic.
    - **HOW:** Tạo `app/Helpers/PaymentMetrics.php`. Implement: (1) `recordSuccess(string $gateway): void` — increment cache key `payment_success_{gateway}_{Y-m-d}`, set TTL 7 ngày nếu là increment đầu tiên. (2) `recordFailure(string $gateway, string $reason = ''): void` — tương tự với `payment_failure_` prefix, thêm `Log::warning()`. (3) `getStats(string $gateway, ?string $date = null): array` — return `['success' => int, 'failure' => int, 'rate' => float]`, rate = 0.0 khi total = 0. Xem full implementation trong design.md Phase 3 PaymentMetrics section.
    - **Files:** `app/Helpers/PaymentMetrics.php`
    - **AFTER:** `PaymentMetrics::recordSuccess('momo')` không crash. `PaymentMetrics::getStats('momo')` return đúng structure.
    - **DONE WHEN:** 3 public methods tồn tại. Cache keys đúng format. `rate` tính đúng, không chia cho 0.
    - _Requirements: 9.1, 9.2, 9.3, 9.4_

  - [ ]* 11.2 Viết property test cho PaymentMetrics Counting Accuracy (Property 9)
    - **Property 9: PaymentMetrics Counting Accuracy**
    - **Validates: Requirements 9.2, 9.3, 9.4, 9.6**
    - **HOW:** Tạo `tests/Unit/Helpers/PaymentMetricsTest.php`. Dùng `Cache::fake()`. Data provider generate random `(S, F)` pairs (S success count, F failure count). Assert: `getStats()['success'] === S`, `getStats()['failure'] === F`, `getStats()['rate'] === round(S/(S+F), 4)`. Test edge case: S=0, F=0 → rate = 0.0. Test edge case: S>0, F=0 → rate = 1.0.
    - **Files:** `tests/Unit/Helpers/PaymentMetricsTest.php`
    - **DONE WHEN:** 30+ scenarios pass. Edge cases (0/0, all-success, all-failure) pass. Rate không bao giờ > 1.0 hoặc < 0.0.
    - _Requirements: 9.2, 9.3, 9.4, 9.6_

- [ ] 12. Tạo Runbooks và ADRs

  - [ ] 12.1 Tạo runbook `docs/runbooks/payment-failure.md`
    - **WHY:** Khi IPN fail lúc nửa đêm, người on-call cần biết phải làm gì mà không cần hỏi tác giả. Runbook biến tribal knowledge thành document.
    - **HOW:** Tạo `docs/runbooks/payment-failure.md`. Bao gồm 4 sections bắt buộc: (1) **Symptoms**: orders stuck ở PENDING_PAYMENT > 30 phút, payment_transactions với status='pending' > 1 tiếng. (2) **Diagnose**: SQL queries tìm stuck orders và IPN logs gần đây, `PaymentMetrics::getStats('momo')` via tinker. (3) **Recover**: `php artisan orders:cancel-stuck`, verify count, manual order handling nếu user đã bị charge. (4) **Escalate**: điều kiện contact MoMo tech support với transId. Tham khảo structure trong design.md Phase 3 Runbooks section.
    - **Files:** `docs/runbooks/payment-failure.md`
    - **DONE WHEN:** File tồn tại với đủ 4 sections. Có SQL queries cụ thể. Có Artisan commands cụ thể.
    - _Requirements: 10.1, 10.2_

  - [ ] 12.2 Tạo runbook `docs/runbooks/stuck-orders.md`
    - **WHY:** Stuck orders là failure mode riêng biệt với payment failure — cần runbook riêng cho on-call không bị nhầm lẫn.
    - **HOW:** Tạo `docs/runbooks/stuck-orders.md`. Bao gồm 4 sections: (1) **Symptoms**: `orders.status = 4` nhiều bất thường, customer complaint không nhận order confirmation. (2) **Diagnose**: SQL `COUNT(*) WHERE status=4`, groupby created_at để xem timeline. (3) **Recover**: `--dry-run` trước, sau đó chạy command thật, verify bằng `Orders::where('status', 4)->count()`. (4) **Escalate**: nếu stuck orders tái diễn → investigate IPN URL reachability.
    - **Files:** `docs/runbooks/stuck-orders.md`
    - **DONE WHEN:** File tồn tại với đủ 4 sections. Có SQL queries. `orders:cancel-stuck` được document rõ.
    - _Requirements: 10.3, 10.4_

  - [ ] 12.3 Tạo ADR `docs/adr/001-inventory-concurrency.md`
    - **WHY:** ADR document hóa quyết định kiến trúc và lý do — khi developer sau hỏi "sao không dùng optimistic lock?", câu trả lời đã sẵn trong repo.
    - **HOW:** Tạo `docs/adr/001-inventory-concurrency.md`. Bao gồm 5 sections: Title, Status (Accepted), Context (TOCTOU race condition, problem statement), Decision (pessimistic lock với `lockForUpdate()`), Consequences (pros: correctness tuyệt đối; cons: giảm concurrency trên hotspot), Alternatives Considered (optimistic lock, queue serialization, application mutex). Xem template trong design.md Phase 3 ADR 001 section.
    - **Files:** `docs/adr/001-inventory-concurrency.md`
    - **DONE WHEN:** File tồn tại với đủ 5 sections. Alternatives Considered có ít nhất 3 options.
    - _Requirements: 11.1, 11.2_

  - [ ] 12.4 Tạo ADR `docs/adr/002-sqlite-vs-mysql-testing.md`
    - **WHY:** Quyết định dùng dual-driver testing strategy (SQLite + MySQL) cần document để developer sau không confused về "sao có 2 test suites?".
    - **HOW:** Tạo `docs/adr/002-sqlite-vs-mysql-testing.md`. 5 sections: Title, Status (Accepted), Context (SQLite không support `lockForUpdate()`, MySQL cần cho integration tests), Decision (SQLite cho Unit+Feature, MySQL cho Integration), Consequences, Alternatives. Tham khảo design.md ADR 002 section.
    - **Files:** `docs/adr/002-sqlite-vs-mysql-testing.md`
    - **DONE WHEN:** File tồn tại. Giải thích rõ lý do dual-strategy. Link đến `tests/Integration/` directory.
    - _Requirements: 11.3_

- [ ] 13. Checkpoint Phase 3 — Ensure all tests pass
  - Chạy `php artisan test` — tất cả tests xanh.
  - Verify `php artisan orders:cancel-stuck` chạy không lỗi.
  - Verify `docs/runbooks/` và `docs/adr/` tồn tại với đủ files.
  - Hỏi user nếu có câu hỏi trước khi bắt đầu Phase 4.


---

## Phase 4 — Technical Leadership Artifacts (Tuần 11–12)

- [ ] 14. Tạo PR Review Checklist

  - [ ] 14.1 Tạo `docs/PR_REVIEW_CHECKLIST.md` với ≥5 sections
    - **WHY:** Checklist cụ thể giúp review nhất quán — không bỏ sót security, performance, test coverage. Cũng là teaching tool cho junior: "đây là những gì senior xem xét khi review".
    - **HOW:** Tạo `docs/PR_REVIEW_CHECKLIST.md`. Bao gồm ít nhất 5 sections dạng checkbox: (1) **Code Quality** — naming, complexity, dead code. (2) **Security** — SQL injection (raw query không dùng bindings), HMAC signature verification bypass, missing auth middleware trên routes mới. (3) **Performance** — N+1 queries (missing `with()`), missing DB indexes trên columns mới, `lockForUpdate()` ngoài transaction. (4) **Testing** — ≥1 test per new public method, rollback verification cho DB-mutating code, property test considerations cho validation logic. (5) **Documentation** — ADR nếu architectural change, runbook update nếu thêm payment gateway.
    - **Files:** `docs/PR_REVIEW_CHECKLIST.md`
    - **AFTER:** File có thể copy-paste thẳng vào GitHub PR description.
    - **DONE WHEN:** File tồn tại. ≥5 sections. Mỗi item là checkbox `- [ ]`. Security section có đủ 3 checks bắt buộc theo requirements.md.
    - _Requirements: 12.1, 12.2, 12.3, 12.4, 12.5_

- [ ] 15. Tạo Release Checklist

  - [ ] 15.1 Tạo `docs/RELEASE_CHECKLIST.md` với pre-release, post-release và rollback plan
    - **WHY:** Release không có checklist → quên chạy migration, quên clear cache, quên verify IPN URL. Senior phải own release process và make it repeatable. Rollback plan ngăn panic khi deploy sai.
    - **HOW:** Tạo `docs/RELEASE_CHECKLIST.md`. Bao gồm 3 sections: (1) **Pre-release**: run migrations trên staging, smoke test checkout flow, verify `.env` production variables (`APP_KEY`, `MOMO_*`, `REDIS_*`), confirm queue workers running, backup DB. (2) **Post-release**: monitor error logs 15 phút, verify payment success rate qua `PaymentMetrics::getStats()`, chạy `orders:cancel-stuck` nếu cần, verify scheduler running. (3) **Rollback Plan**: steps rollback Laravel deployment (git revert, re-deploy previous tag), steps rollback migration nếu có `down()` method, steps manual recovery nếu orders bị ảnh hưởng.
    - **Files:** `docs/RELEASE_CHECKLIST.md`
    - **DONE WHEN:** File tồn tại với 3 sections. Pre-release có `orders:cancel-stuck` và migration check. Post-release reference `PaymentMetrics`. Rollback plan có specific commands.
    - _Requirements: 13.1, 13.2, 13.3, 13.4_

- [ ] 16. Final Checkpoint — Ensure all tests pass
  - Chạy `php artisan test` — 100% pass, 0 failures.
  - Chạy `./vendor/bin/pint --test` — 0 violations.
  - Verify tất cả docs files tồn tại: `docs/runbooks/payment-failure.md`, `docs/runbooks/stuck-orders.md`, `docs/adr/001-inventory-concurrency.md`, `docs/adr/002-sqlite-vs-mysql-testing.md`, `docs/PR_REVIEW_CHECKLIST.md`, `docs/RELEASE_CHECKLIST.md`.
  - Verify `php artisan schedule:list` hiển thị `orders:cancel-stuck` mỗi 15 phút.
  - Hỏi user nếu có câu hỏi. Đây là final checkpoint.


---

## Notes

- Tasks marked with `*` are optional and can be skipped for faster MVP (nhưng strongly recommended cho production reliability)
- Mỗi task có WHY/HOW/AFTER/DONE WHEN để implementer biết rõ context và definition of done
- Phase phải thực hiện theo thứ tự — Phase 2 depend vào Phase 1 (CI phải xanh trước khi refactor), Phase 3 depend vào Phase 2 (`PaymentMetrics` cần `MoMoService` đã update)
- Property tests (marked `*`) validate universal correctness properties — nên chạy với ≥50 data sets
- Integration tests (`tests/Integration/`) cần MySQL 8.0 — không chạy được với SQLite
- Tất cả code examples chi tiết trong `design.md` — task list chỉ reference design, không duplicate code

## Task Dependency Graph

```json
{
  "waves": [
    { "id": 0, "tasks": ["1.1", "2.1"] },
    { "id": 1, "tasks": ["1.2", "2.2"] },
    { "id": 2, "tasks": ["3.1", "3.4", "3.5"] },
    { "id": 3, "tasks": ["3.2", "3.3", "3.6"] },
    { "id": 4, "tasks": ["5.1"] },
    { "id": 5, "tasks": ["5.2", "5.3"] },
    { "id": 6, "tasks": ["5.4", "6.1"] },
    { "id": 7, "tasks": ["6.2", "7.2"] },
    { "id": 8, "tasks": ["6.3", "7.1"] },
    { "id": 9, "tasks": ["7.3", "7.4", "8.1"] },
    { "id": 10, "tasks": ["8.2", "8.3"] },
    { "id": 11, "tasks": ["10.1", "11.1"] },
    { "id": 12, "tasks": ["10.2", "10.3", "11.2"] },
    { "id": 13, "tasks": ["10.4", "12.1", "12.2"] },
    { "id": 14, "tasks": ["12.3", "12.4"] },
    { "id": 15, "tasks": ["14.1", "15.1"] }
  ]
}
```
