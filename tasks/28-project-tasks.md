# Task 28 — Project Tasks: Hoàn thiện và chuẩn hóa Woocommerce Project

> Dựa trên scan toàn bộ project, đây là danh sách những gì cần làm để project đạt chuẩn Middle Engineer — vừa fix vấn đề thực tế, vừa áp dụng kiến thức đã học.

---

## Tổng quan tình trạng hiện tại

```
✅ Tốt:
- Repository Pattern: Đầy đủ interface + implementation, bind trong ServiceProvider
- Payment: MoMo + VNPay đã implement, có IPN, có idempotency
- DI đúng cách: Constructor injection xuyên suốt
- Enums: PaymentMethod, PaymentStatus, OrderStatus đầy đủ
- Observers: ArticleObserver, ProductObserver đã có
- Tests đã có: Auth, Cart/Checkout, Payment Services

⚠️ Cần fix:
- PaymentController: 467 dòng, business logic trong controller
- IDOR trên Order routes: integer ID public, thiếu ownership check
- OrdersRepositoryInterface naming conflict (2 namespace cho cùng 1 interface)
- Missing index: orders.order_number (MoMo/VNPay IPN lookup chậm)
- MenuService::getMenuItem() thiếu return statement → luôn null
- Tests: chưa cover PaymentController, IPN flow, CheckoutService
- ArticleRepositoryInterface typo: getALl (L hoa) thay vì getAll
- phpunit.xml thiếu QUEUE_CONNECTION=sync (jobs chạy sync trong test)
```

---

## NHÓM 1: Security Issues — Fix ngay

### Task P1-1: Fix IDOR trên Order routes

**Vấn đề:**
```php
// routes/user.php — hiện tại
Route::get('/order/{id}', [OrderController::class, 'show'])->name('order.show');
Route::get('/order/success/{id}', [OrderController::class, 'success'])->name('order.success');
// Dùng integer ID → attacker thay id=1, id=2 xem order của người khác
```

**Fix:**

```php
// Bước 1: Tạo OrderPolicy
php artisan make:policy OrderPolicy --model=Orders

// app/Policies/OrderPolicy.php
class OrderPolicy
{
    public function view(User $user, Orders $order): bool
    {
        return $user->id === $order->user_id;
    }
}

// Bước 2: Đăng ký trong AuthServiceProvider
protected $policies = [
    Orders::class => OrderPolicy::class,
];

// Bước 3: Dùng trong Controller
public function show(int $id)
{
    $order = Orders::findOrFail($id);
    $this->authorize('view', $order); // 403 nếu không phải owner
    // ...
}

// Bước 4: Hoặc dùng UUID thay vì integer ID trên routes public
// Thêm uuid column vào orders nếu chưa có
```

**Checklist:**
- [ ] Tạo `OrderPolicy` với method `view`, `cancel`
- [ ] Đăng ký policy trong `AuthServiceProvider`
- [ ] Update `OrderController::show()` dùng `$this->authorize()`
- [ ] Update `PaymentController::index()` dùng `$this->authorize()`
- [ ] Viết test: user A không thể xem order của user B

---

### Task P1-2: Fix Missing Index trên orders.order_number

**Vấn đề:**
```php
// PaymentController::momoIpn() — mỗi IPN request
$order = Orders::where('order_number', $data['orderId'] ?? '')->first();
// → Full table scan nếu không có index → chậm khi orders nhiều
```

**Fix:**

```bash
php artisan make:migration add_index_to_orders_table
```

```php
// Migration:
public function up(): void
{
    Schema::table('orders', function (Blueprint $table) {
        $table->index('order_number');           // IPN lookup
        $table->index(['user_id', 'status']);    // User order list
        $table->index('payment_status');         // Admin filter
        $table->index('created_at');             // Date sort
    });
}
```

**Checklist:**
- [ ] Tạo migration thêm indexes
- [ ] Chạy `php artisan migrate`
- [ ] Verify với `EXPLAIN SELECT * FROM orders WHERE order_number = 'xxx'`

---

## NHÓM 2: Refactoring — Áp dụng kiến thức đã học

### Task P2-1: Tách PaymentController (467 dòng → mỏng)

**Vấn đề:** PaymentController đang làm quá nhiều:
- Tạo `PaymentTransaction` trực tiếp trong controller (lặp code ở nhiều nơi)
- Logic xử lý MoMo return URL phức tạp 50+ dòng
- Logic xử lý VNPay return URL phức tạp 50+ dòng

**Fix — Tạo `PaymentReturnService`:**

```php
// app/Services/Payment/PaymentReturnService.php
class PaymentReturnService
{
    public function handleMomoReturn(Orders $order, array $data): string
    {
        $resultCode = (int) ($data['resultCode'] ?? -1);

        if ($resultCode === 0) {
            $this->confirmPayment($order, 'momo', $data, 'return');
            return route('order.success', $order->id);
        }

        $this->cancelPayment($order, 'momo', $data, 'return');
        return route('order.show', $order->id);
    }

    public function handleVnpayReturn(Orders $order, array $data): string
    {
        $responseCode = $data['vnp_ResponseCode'] ?? '';

        if ($responseCode === '00') {
            $this->confirmPayment($order, 'vnpay', $data, 'return');
            return route('order.success', $order->id);
        }

        $this->cancelPayment($order, 'vnpay', $data, 'return');
        return route('order.show', $order->id);
    }

    private function confirmPayment(Orders $order, string $gateway, array $data, string $type): void
    {
        // Idempotency check
        if ($order->paymentTransactions()->where('gateway', $gateway)->where('status', 'paid')->exists()) {
            return;
        }

        PaymentTransaction::create([...]);
        $order->update([
            'payment_status' => PaymentStatus::CONFIRM->value,
            'status'         => OrderStatus::PROCESS->value,
        ]);
    }

    private function cancelPayment(Orders $order, string $gateway, array $data, string $type): void
    {
        $order->update([
            'payment_status' => PaymentStatus::CANCELLED->value,
            'status'         => OrderStatus::CANCEL->value,
        ]);
        PaymentTransaction::create([...]);
    }
}
```

**Checklist:**
- [ ] Tạo `PaymentReturnService` với `handleMomoReturn()` và `handleVnpayReturn()`
- [ ] Tạo private `confirmPayment()` và `cancelPayment()` (tránh duplicate code)
- [ ] Refactor `PaymentController::momoReturn()` delegate sang service
- [ ] Refactor `PaymentController::success()` (VNPay) delegate sang service
- [ ] Viết unit test cho `PaymentReturnService`
- [ ] PaymentController sau khi refactor < 200 dòng

---

### Task P2-2: Fix MenuService::getMenuItem() missing return

**Vấn đề:**
```php
// Hiện tại — luôn trả về null
public function getMenuItem(int $id): ?MenuItem
{
    $menuItem = $this->menuItemRepo->findById($id);
    // Missing: return $menuItem;
}
```

**Fix:**
```php
public function getMenuItem(int $id): ?MenuItem
{
    return $this->menuItemRepo->findById($id); // 1 dòng
}
```

**Checklist:**
- [ ] Fix `MenuService::getMenuItem()` thêm return statement
- [ ] Update `MenuServiceTest::test_getMenuItem_returns_null_due_to_missing_return_statement()`
  → đổi assertion thành `assertSame($fakeItem, $result)`
- [ ] Verify không có method nào khác thiếu return (grep toàn bộ Services)

---

### Task P2-3: Fix ArticleRepositoryInterface typo

**Vấn đề:**
```php
// app/Repositories/Contracts/ArticleRepositoryInterface.php
public function getALl(array $filter, int $perPage): LengthAwarePaginator; // L hoa — typo

// app/Services/Admin/ArticleService.php gọi đúng tên (đã fix)
// Nhưng implementation ArticleRepository cũng cần check
```

**Fix:**
```php
// Đổi tên trong interface: getALl → getAll
public function getAll(array $filter, int $perPage): LengthAwarePaginator;

// Cập nhật ArticleRepository implementation
// Cập nhật ArticleService gọi getAll()
// Cập nhật MenusRepositoryInterface nếu có cùng typo
```

**Checklist:**
- [ ] Fix typo trong `ArticleRepositoryInterface`
- [ ] Fix implementation `ArticleRepository::getAll()`
- [ ] Fix `ArticleService::getAll()` gọi tên đúng
- [ ] Search toàn project `getALl` để tìm chỗ khác có cùng typo

---

### Task P2-4: Fix OrdersRepositoryInterface naming conflict

**Vấn đề — 2 interface cùng tên, khác namespace:**
```php
// Namespace 1: App\Repositories\Contracts\OrdersRepositoryInterface
// → Dùng trong Admin side

// Namespace 2: App\Repositories\Users\Contracts\OrdersRepositoryInterface
// → Dùng trong User side (UserRepositoryProvider)

// 2 providers bind cùng tên → confusing, có thể override nhau
```

**Fix — Chọn 1 trong 2 cách:**

```
Cách A: Merge vào 1 interface duy nhất
→ Xóa Users\Contracts namespace
→ Dùng chung App\Repositories\Contracts\OrdersRepositoryInterface

Cách B: Đổi tên rõ ràng
→ AdminOrderRepositoryInterface
→ UserOrderRepositoryInterface
```

**Khuyến nghị: Cách A** — ít complexity hơn.

**Checklist:**
- [ ] Audit 2 interfaces xem có methods khác nhau không
- [ ] Merge vào 1 interface
- [ ] Update `UserRepositoryProvider` dùng interface thống nhất
- [ ] Update `RepositoryServiceProvider`
- [ ] Chạy tests để verify không break gì

---

## NHÓM 3: Tests — Tăng coverage

### Task P3-1: Viết Unit Tests cho Services chưa có test

**Services chưa có test:**
- `CheckoutService` — critical (tiền bạc)
- `PaymentReturnService` — sau khi tạo xong P2-1
- `OrdersService` (Admin)
- `ProductService` (Users)
- `CartService`

**Priority order:**
```
1. CheckoutService (business logic phức tạp nhất)
2. PaymentReturnService (security-critical)
3. CartService (user-facing, nhiều edge cases)
```

**Template cho CheckoutServiceTest:**

```php
// tests/Unit/Services/CheckoutServiceTest.php
class CheckoutServiceTest extends TestCase
{
    use RefreshDatabase;

    // Mock cả 2 dependencies
    private OrdersRepositoryInterface $orderRepo;
    private CouponService $couponService;
    private CheckoutService $service;

    // Test cases cần có:
    // createOrder() - happy path (no coupon)
    // createOrder() - with valid coupon
    // createOrder() - with invalid coupon → throws exception
    // createOrder() - with free_ship coupon → shipping = 0
    // createOrder() - DB transaction rollback khi fail
}
```

**Checklist:**
- [ ] `CheckoutServiceTest` — 5+ test cases
- [ ] `PaymentReturnService` test — happy path + failure path + idempotency
- [ ] `CartServiceTest` — add, update, remove, clear
- [ ] Target: 70%+ coverage cho Services/

---

### Task P3-2: Viết Feature Tests cho Payment IPN flow

**Hiện tại thiếu:**
- Feature test cho `POST /payment/momo/ipn`
- Feature test cho `POST /payment/vnpay/ipn`
- Feature test cho `GET /payment/momo/return`

```php
// tests/Feature/Payment/MoMoIpnTest.php
class MoMoIpnTest extends TestCase
{
    use RefreshDatabase;

    // Test cases:
    // valid IPN → order updated to confirmed
    // invalid signature → 400
    // duplicate IPN → 200 (idempotency)
    // order not found → 400
    // IPN dispatches ProcessIPNJob
}
```

**Checklist:**
- [ ] `MoMoIpnTest` — 4 test cases
- [ ] `VNPayIpnTest` — 4 test cases
- [ ] `MoMoReturnTest` — success + failure paths
- [ ] Verify `ProcessIPNJob` được dispatch (Queue::fake())

---

### Task P3-3: Fix phpunit.xml — thiếu QUEUE_CONNECTION

**Vấn đề:**
```xml
<!-- Hiện tại thiếu -->
<env name="QUEUE_CONNECTION" value="sync"/>
<!-- Nếu không có, jobs sẽ không chạy trong test → test sai kết quả -->
```

**Fix:**
```xml
<php>
    <env name="APP_ENV" value="testing"/>
    <env name="DB_CONNECTION" value="sqlite"/>
    <env name="DB_DATABASE" value=":memory:"/>
    <env name="QUEUE_CONNECTION" value="sync"/>    <!-- Thêm -->
    <env name="CACHE_STORE" value="array"/>
    <env name="MAIL_MAILER" value="array"/>
    <env name="SESSION_DRIVER" value="array"/>
    <env name="BROADCAST_CONNECTION" value="null"/><!-- Thêm -->
</php>
```

**Checklist:**
- [ ] Thêm `QUEUE_CONNECTION=sync` vào phpunit.xml
- [ ] Thêm `BROADCAST_CONNECTION=null` vào phpunit.xml
- [ ] Chạy lại toàn bộ test suite để verify không có regression

---

## NHÓM 4: API — Chuẩn hóa

### Task P4-1: Chuẩn hóa API routes và response format

**Vấn đề hiện tại:**
```php
// routes/api.php — lộn xộn
Route::get('/user', ...)->middleware('auth:sanctum');   // v0 style
Route::prefix('products')->group(...);                  // không versioned
Route::prefix('v1')->middleware([...])->group(...);      // v1 style

// → Không nhất quán, không có response format thống nhất
```

**Fix:**
```php
// routes/api.php — clean version
Route::prefix('v1')->name('api.v1.')->middleware(['throttle:api'])->group(function () {

    // Public endpoints
    Route::get('/products', [ProductController::class, 'index'])->name('products.index');

    // Auth endpoints
    Route::post('/auth/login',    [AuthController::class, 'login'])->name('auth.login');
    Route::post('/auth/register', [AuthController::class, 'register'])->name('auth.register');

    // Protected endpoints
    Route::middleware('auth:sanctum')->group(function () {
        Route::get('/auth/me',    [AuthController::class, 'me'])->name('auth.me');
        Route::post('/auth/logout', [AuthController::class, 'logout'])->name('auth.logout');
        Route::get('/orders',     [OrderController::class, 'index'])->name('orders.index');
    });
});
```

**Checklist:**
- [ ] Clean up `routes/api.php` — nhất quán v1 prefix
- [ ] Tạo `ApiResponse` helper class (đã học ở Task 16)
- [ ] Update `Api\ProductController` dùng `ApiResource`
- [ ] Thêm rate limiting cho auth endpoints (`throttle:auth`)

---

## NHÓM 5: Code Quality — Chuẩn hóa nhỏ

### Task P5-1: Upgrade constructor injection style

**Vấn đề:** Nhiều Services vẫn dùng style PHP 7:
```php
// Old style (PHP 7)
protected $menuRepo;
protected $menuItemRepo;

public function __construct(
    MenusRepositoryInterface $menuRepo,
    MenuItemRepositoryInterface $menuItemRepositoryInterface
) {
    $this->menuRepo = $menuRepo;
    $this->menuItemRepo = $menuItemRepositoryInterface;
}

// Modern style (PHP 8.1+)
public function __construct(
    private readonly MenusRepositoryInterface $menuRepo,
    private readonly MenuItemRepositoryInterface $menuItemRepo,
) {}
```

**Services cần upgrade:**
- `MenuService`
- `OrdersService` (Admin)
- `UserService`
- `ProductService`
- Tất cả Services còn dùng `protected $repo` style

**Checklist:**
- [ ] `MenuService` → constructor promotion
- [ ] `OrdersService` → constructor promotion
- [ ] `UserService` → constructor promotion
- [ ] Run tests sau mỗi file để verify không break

---

### Task P5-2: Thêm PHPDoc cho public methods trong Services

**Priority: Services được dùng nhiều nhất:**
```php
// Thêm PHPDoc đầy đủ
/**
 * Tạo đơn hàng mới từ giỏ hàng của user.
 *
 * @param  array  $data  Validated checkout data (full_name, email, phone, carts, etc.)
 * @return Orders        Order vừa được tạo
 *
 * @throws \Exception Khi coupon không còn hợp lệ
 * @throws \Exception Khi không đủ stock
 */
public function createOrder(array $data): Orders
```

**Checklist:**
- [ ] `CheckoutService` — tất cả public methods
- [ ] `PaymentService` — tất cả public methods
- [ ] `MoMoService` — tất cả public methods
- [ ] `VNPayService` — tất cả public methods

---

## Thứ tự thực hiện khuyến nghị

```
Tuần 1 — Security + Critical bugs:
P1-1 (IDOR fix) → P1-2 (missing index) → P2-2 (MenuService return) → P3-3 (phpunit.xml)

Tuần 2 — Refactoring:
P2-1 (PaymentController) → P2-3 (typo fix) → P2-4 (namespace conflict)

Tuần 3 — Tests:
P3-1 (Unit tests) → P3-2 (Feature tests IPN)

Tuần 4 — Polish:
P4-1 (API routes) → P5-1 (constructor style) → P5-2 (PHPDoc)
```

---

## Checklist tổng thể

### Security
- [ ] P1-1: IDOR fix với OrderPolicy
- [ ] P1-2: Missing index orders.order_number

### Refactoring
- [ ] P2-1: PaymentController tách sang PaymentReturnService
- [ ] P2-2: MenuService::getMenuItem() missing return
- [ ] P2-3: ArticleRepositoryInterface typo getALl → getAll
- [ ] P2-4: OrdersRepositoryInterface namespace conflict

### Tests
- [ ] P3-1: Unit tests cho CheckoutService, CartService
- [ ] P3-2: Feature tests cho IPN flow
- [ ] P3-3: phpunit.xml thêm QUEUE_CONNECTION

### API
- [ ] P4-1: Clean up routes/api.php

### Code Quality
- [ ] P5-1: Constructor promotion cho tất cả Services
- [ ] P5-2: PHPDoc cho critical Services
