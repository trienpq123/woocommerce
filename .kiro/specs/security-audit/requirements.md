# Security Audit Requirements

## Introduction

Tài liệu này liệt kê các lỗ hổng bảo mật được phát hiện qua khảo sát codebase WooCommerce clone (Laravel/PHP 8.2). Mỗi lỗ hổng được phân tích đầy đủ theo cấu trúc: WHY → Attack PoC → Root Cause → High Traffic Behavior → Fix → Test. Mục tiêu không chỉ là vá lỗ hổng mà còn giúp developer hiểu cơ chế tấn công để học tư duy bảo mật senior-level.

## Glossary

- **PoC (Proof of Concept)**: Đoạn code/lệnh tái hiện attack thực tế
- **CSRF**: Cross-Site Request Forgery — giả mạo request từ victim đã login
- **IDOR**: Insecure Direct Object Reference — truy cập tài nguyên người khác qua ID
- **TOCTOU**: Time-of-Check Time-of-Use — race condition giữa kiểm tra và thực thi
- **IPN**: Instant Payment Notification — callback từ payment gateway
- **Rate Limiting**: Giới hạn số request trong khoảng thời gian
- **Signature Verification**: Xác thực chữ ký HMAC từ payment gateway

---

## VUL-01 — CRITICAL: CSRF Protection Tắt Toàn Site

**User Story:** As an attacker, I want to forge requests on behalf of logged-in users, so that I can add items to their cart, submit checkouts, or cancel their orders without their knowledge.

**WHY:** `VerifyCsrfToken::$except = ['*']` vô hiệu hóa CSRF protection cho MỌI route. Đây là lỗi nghiêm trọng nhất vì nó mở cửa cho hàng loạt attack chỉ bằng một trang HTML độc hại.

### Attack PoC

```html
<!-- attacker-site.com/attack.html -->
<!-- Victim mở trang này trong khi đang login vào shop -->
<html>
<body onload="document.forms[0].submit()">
  <form action="https://shop.com/cart/add" method="POST">
    <input name="product_id" value="1">
    <input name="quantity" value="999">
  </form>
</body>
</html>
```

**Steps tái hiện:**
1. Victim login vào shop → có session cookie
2. Victim click link attacker gửi qua email/chat
3. Trình duyệt auto-submit form → add 999 items vào giỏ victim
4. Tương tự có thể POST `/checkout` để tạo order giả, hay `/addresses` để thêm địa chỉ

### Root Cause

**Configuration error** — `protected $except = ['*']` trong `VerifyCsrfToken.php`. Developer tắt CSRF để test payment callback (IPN không gửi CSRF token) rồi commit nhầm. Đúng ra chỉ nên exempt IPN endpoints cụ thể.

### Behavior Under High Traffic

Không liên quan đến traffic — lỗ hổng này hoạt động ngay với 1 request.

### Acceptance Criteria

1. WHEN a POST request is made to `/cart/add` without a valid CSRF token, THE System SHALL return HTTP 419 (Page Expired)
2. WHEN `POST /payment/momo/ipn` is called by MoMo server (no CSRF token), THE System SHALL NOT reject it (IPN endpoint exempted)
3. WHEN `POST /payment/vnpay/ipn` is called by VNPay server, THE System SHALL NOT reject it
4. IF any other POST/PUT/DELETE endpoint receives a request without valid CSRF token, THEN THE System SHALL reject with 419

### Fix Code

```php
// app/Http/Middleware/VerifyCsrfToken.php
class VerifyCsrfToken extends Middleware
{
    protected $except = [
        // ONLY exempt payment gateway callbacks — they don't have CSRF tokens
        '/payment/momo/ipn',
        '/payment/vnpay/ipn',
        '/payment/momo/return',  // MoMo redirect back — GET, safe
    ];
}
```

**Definition of Done:**
- POST `/cart/add` không có `_token` → HTTP 419
- POST `/payment/momo/ipn` không có `_token` → xử lý bình thường (HTTP 200)
- Test: `php artisan test --filter CsrfProtectionTest`

---

## VUL-02 — CRITICAL: Price Manipulation qua Cart Session/Redis

**User Story:** As an attacker, I want to modify the price stored in my cart session, so that I can checkout expensive products at price = 0đ.

**WHY:** `CartService` lưu `price` trực tiếp vào Redis (`cart:user:{id}`) hoặc session. `CheckoutService::createOrder()` tính `total` từ `$item['price']` trong cart — không re-validate price từ DB. Đây là lỗi kiến trúc: giá tiền là server-controlled data nhưng lại bị treat như client-controlled data.

### Attack PoC

```bash
# Bước 1: Login và add sản phẩm vào cart bình thường
# Bước 2: Trực tiếp modify Redis key
redis-cli SET cart:user:42 '{"1-5":{"product_id":1,"price":0,"quantity":1,"variants":{"product_variant_id":5}}}'

# Hoặc nếu dùng session, modify session file/cookie
# Bước 3: Checkout → total = 0đ
curl -X POST https://shop.com/checkout \
  -H "Cookie: laravel_session=..." \
  -d "full_name=Hacker&phone_number=0123456789&address=ABC&payment_method=cod"
# → Order created với total = 0
```

**Scenario thực tế:** Attacker có access vào Redis (shared hosting, misconfigured Redis không có auth) → scan keys `cart:user:*` → modify price → checkout.

### Root Cause

**Architecture flaw** — Dữ liệu nhạy cảm (giá tiền) được lưu trong storage mà client có thể ảnh hưởng. Nguyên tắc: **giá phải luôn được lấy từ DB tại thời điểm checkout**, không từ cart cache.

### Behavior Under High Traffic

Với high traffic, nếu Redis bị compromise → toàn bộ orders trong khoảng thời gian đó có thể có giá sai. Khó detect vì order vẫn được tạo thành công.

### Acceptance Criteria

1. WHEN `CheckoutService::createOrder()` calculates order total, THE System SHALL re-fetch product prices from the database, ignoring cart-stored prices
2. IF a cart item's stored price differs from the current DB price by more than 0đ, THEN THE System SHALL use the DB price
3. WHEN a product's price changes between cart-add and checkout, THE System SHALL notify the user and recalculate
4. THE Test_Suite SHALL verify that modifying cart price in storage does NOT affect the final order total

### Fix Code

```php
// app/Services/Users/CheckoutService.php — validateCartItems()
private function validateCartItems(array $carts): array
{
    return collect($carts)->map(function (array $item) {
        $variantId = $item['variants']['product_variant_id'] ?? null;
        $product   = $this->productService->getProductById((int) $item['product_id'], $variantId);

        if (! $product) {
            throw new \InvalidArgumentException('Sản phẩm không còn tồn tại.');
        }

        $validation = $this->productService->validatePurchase($product, $variantId, (int) $item['quantity']);

        // ✅ RE-VALIDATE PRICE FROM DB — không dùng $item['price']
        $variant  = $validation['variant'];
        $dbPrice  = $variant
            ? (($variant->sale_price > 0 && $variant->sale_price < $variant->price)
                ? $variant->sale_price
                : $variant->price)
            : (($product->sale_price > 0 && $product->sale_price < $product->price)
                ? $product->sale_price
                : $product->price);

        $item['price']          = $dbPrice;  // Override với giá từ DB
        $item['_product_model'] = $product;
        $item['_variant_model'] = $variant;

        return $item;
    })->values()->all();
}
```

**Definition of Done:**
- Order total luôn tính từ DB price, kể cả khi Redis/session bị modify
- Test: `test_checkout_uses_db_price_not_cart_price`

---

## VUL-03 — CRITICAL: MoMo Return URL Không Verify Signature

**User Story:** As an attacker, I want to call the MoMo return URL with fake parameters, so that I can confirm my order as paid without actually paying.

**WHY:** `PaymentController::momoReturn()` xử lý redirect từ MoMo sau khi thanh toán. Nó kiểm tra `resultCode === 0` và update `payment_status = CONFIRM` — nhưng **KHÔNG gọi `verifySignature()`**. So sánh: `momoIpn()` có verify signature, nhưng `momoReturn()` thì không. Bất kỳ ai biết `order_number` đều có thể giả lập một "thanh toán thành công".

### Attack PoC

```bash
# Attacker biết order_number (predictable: ORD-{uniqid})
# Gọi return URL với resultCode=0 (fake)
curl -G "https://shop.com/payment/momo/return" \
  --data-urlencode "orderId=ORD-64f1a2b3c4d5e" \
  --data-urlencode "resultCode=0" \
  --data-urlencode "transId=FAKE_TRANS_12345" \
  --data-urlencode "amount=1000000" \
  --data-urlencode "requestId=fake_request_id"

# Kết quả: order được update payment_status = CONFIRM
# PaymentTransaction được tạo với status='paid'
# Victim nhận email xác nhận đơn hàng
```

**Tại sao lại có thể?** MoMo return URL là GET request — không có CSRF protection (GET không cần). Không cần login. Không cần signature.

### Root Cause

**Code bug** — Developer implement `momoIpn()` đúng cách (có verify) nhưng copy code sang `momoReturn()` và bỏ sót bước verify signature. Đây là lỗi phổ biến khi xử lý 2 loại callback (IPN server-to-server vs return redirect browser).

### Behavior Under High Traffic

Attacker có thể script enumerate `order_number` và confirm hàng loạt orders cùng lúc mà không cần trả tiền.

### Acceptance Criteria

1. WHEN `momoReturn()` receives a GET request with `resultCode=0`, THE System SHALL verify the HMAC signature before updating order status
2. IF the signature is invalid or missing, THEN THE System SHALL NOT update `payment_status` and SHALL redirect user to order detail page with error message
3. WHEN signature verification passes and `resultCode=0`, THE System SHALL proceed with order confirmation as before
4. THE Test_Suite SHALL verify that `momoReturn()` with a fake signature does NOT confirm the order

### Fix Code

```php
// app/Http/Controllers/Users/PaymentController.php
public function momoReturn(Request $request)
{
    $data        = $request->all();
    $orderNumber = $data['orderId'] ?? '';
    $resultCode  = (int) ($data['resultCode'] ?? -1);

    $order = Orders::where('order_number', $orderNumber)->first();
    if (! $order) {
        return redirect()->route('index')->with('error', 'Không tìm thấy đơn hàng.');
    }

    // ✅ VERIFY SIGNATURE — giống như momoIpn()
    if (! $this->momoService->verifySignature($data)) {
        Log::warning('[MoMo Return] Invalid signature', [
            'order'  => $order->id,
            'data'   => array_keys($data), // log keys only, not values
        ]);
        return redirect()->route('order.show', $order->id)
            ->with('error', 'Phản hồi thanh toán không hợp lệ.');
    }

    // Existing logic sau khi signature verified...
    if ($resultCode === 0) {
        // ... confirm order
    }
}
```

**Definition of Done:**
- Request đến `momoReturn` không có valid signature → redirect với error, order status không đổi
- Request với valid signature → xử lý bình thường
- Test: `test_momo_return_rejects_invalid_signature`

---

## VUL-04 — CRITICAL: MoMo Status Endpoint Không Auth + Không Check Ownership

**User Story:** As an attacker, I want to poll the MoMo status endpoint for any order, so that I can trigger payment state writes for orders that don't belong to me.

**WHY:** `GET /payment/momo/status/{uuid}` không có `auth` middleware và không check `user_id`. Nguy hiểm hơn: method này không chỉ đọc — nó có thể **write** `PaymentTransaction` và update `order status` nếu MoMo query trả về `resultCode=0`.

### Attack PoC

```bash
# Step 1: Enumerate order numbers (predictable — xem VUL-11)
for i in $(seq 1 1000); do
  ORDER="ORD-$(php -r "echo uniqid('', false);")";
  curl -s "https://shop.com/payment/momo/status/$ORDER" | jq '.status'
done

# Step 2: Khi tìm được order ở trạng thái pending của người khác
# Gọi endpoint → trigger MoMo query → nếu MoMo trả về paid
# → Order người khác bị update sai trạng thái

# Thực tế nguy hiểm hơn:
# Attacker có order của mình đang pending
# Gọi status endpoint liên tục để trigger write race conditions
```

**Information disclosure:** Ngay cả khi không write được, attacker có thể **enumerate trạng thái thanh toán** của mọi order — thông tin nhạy cảm.

### Root Cause

**Missing authentication + authorization** — Route không có `middleware('auth')`, method không có `where('user_id', auth()->id())` filter.

### Behavior Under High Traffic

Với 1000 req/s, endpoint này trigger 1000 MoMo API queries → MoMo có thể rate-limit → legitimate users bị blocked. Cũng là DoS vector.

### Acceptance Criteria

1. WHEN an unauthenticated user calls `GET /payment/momo/status/{uuid}`, THE System SHALL return HTTP 401
2. WHEN an authenticated user calls the endpoint for an order that doesn't belong to them, THE System SHALL return HTTP 403 or 404
3. IF the endpoint triggers a MoMo query that returns paid status, THE System SHALL only update the order if `order->user_id === auth()->id()`
4. THE route SHALL have `middleware('auth')` applied
5. THE Test_Suite SHALL verify that user A cannot poll status for user B's order

### Fix Code

```php
// routes/user.php — thêm vào group middleware('auth')
Route::middleware('auth')->group(function () {
    // existing auth routes ...

    // ✅ MoMo status — requires auth
    Route::get('/payment/momo/status/{uuid}', [PaymentController::class, 'momoStatus'])
        ->name('payment.momo.status');
});

// app/Http/Controllers/Users/PaymentController.php
public function momoStatus(Request $request, string $uuid)
{
    // ✅ Check ownership
    $order = Orders::where(function ($q) use ($uuid) {
            $q->where('uuid', $uuid)->orWhere('order_number', $uuid);
        })
        ->where('user_id', auth()->id())  // ✅ ownership guard
        ->firstOrFail();

    // ... rest of method unchanged
}
```

**Definition of Done:**
- Unauthenticated request → 401
- Authenticated request for another user's order → 404
- Test: `test_momo_status_requires_auth`, `test_momo_status_rejects_other_user_order`

---

## VUL-05 — CRITICAL: Coupon Race Condition — Double Spend

**User Story:** As an attacker with two accounts (or scripting concurrent requests), I want to apply a one-time coupon multiple times simultaneously, so that I get unlimited discounts on a limited coupon.

**WHY:** `CouponService::validate()` đọc `used_count`, check `<= usage_limit` — rồi sau đó `recordUsage()` mới increment. Đây là TOCTOU classic: khoảng thời gian giữa check và write là "race window". Với 2 concurrent requests, cả 2 đọc `used_count=0`, cả 2 pass check, cả 2 dùng coupon.

### Attack PoC

```php
// Simulate 2 concurrent requests — test với Guzzle Promise
use GuzzleHttp\Client;
use GuzzleHttp\Promise;

$client  = new Client(['base_uri' => 'https://shop.com']);
$coupon  = 'FLASH50'; // usage_limit = 1

$requests = [
    $client->postAsync('/ajax/coupon/apply', [
        'form_params' => ['code' => $coupon, 'subtotal' => 500000],
        'cookies'     => $cookiesUser1,
    ]),
    $client->postAsync('/ajax/coupon/apply', [
        'form_params' => ['code' => $coupon, 'subtotal' => 500000],
        'cookies'     => $cookiesUser2,
    ]),
];

$results = Promise\Utils::settle($requests)->wait();
// Kết quả: CẢ HAI đều nhận {"success": true, "discount": 250000}
// Coupon used_count có thể = 2 dù usage_limit = 1
```

**High Traffic Scenario:** 1000 concurrent requests với coupon `usage_limit=10` → tất cả 1000 pass nếu không có locking → coupon dùng được 1000 lần thay vì 10.

### Root Cause

**TOCTOU race condition** + thiếu DB-level constraint. Cần atomic increment với conditional check (UPDATE + WHERE clause), không phải SELECT rồi UPDATE riêng.

### Behavior Under High Traffic

- 100 concurrent requests với `usage_limit=1` → ~100 usages
- Thiệt hại tuyến tính theo traffic
- Database `used_count` sẽ cao hơn `usage_limit` rất nhiều

### Acceptance Criteria

1. WHEN two concurrent requests attempt to use a coupon with `usage_limit=1`, THE System SHALL ensure exactly one succeeds and the other receives an error
2. WHEN `used_count` reaches `usage_limit`, THE System SHALL reject all subsequent applications atomically
3. THE coupon application SHALL use a database-level atomic operation to prevent race conditions
4. UNDER 1000 concurrent requests for a coupon with `usage_limit=10`, THE System SHALL allow exactly 10 successful applications

### Fix — Atomic DB Lock

```php
// app/Services/Users/CouponService.php
public function validate(string $code, float $subtotal, ?int $userId = null, array $cartItems = []): array
{
    // ✅ Dùng lockForUpdate() để prevent race condition
    $coupon = Coupon::where('code', strtoupper($code))
        ->lockForUpdate()  // SELECT ... FOR UPDATE
        ->first();

    // ... existing validation logic unchanged ...
}

// recordUsage() — atomic increment với conditional
public function recordUsage(int $couponId, int $orderId, ?int $userId = null): void
{
    CouponUsage::create([
        'coupon_id' => $couponId,
        'order_id'  => $orderId,
        'user_id'   => $userId,
    ]);

    // ✅ Atomic conditional increment — chỉ increment nếu chưa vượt limit
    $updated = DB::table('coupons')
        ->where('id', $couponId)
        ->where(function ($q) {
            $q->whereNull('usage_limit')
              ->orWhereRaw('used_count < usage_limit');
        })
        ->increment('used_count');

    if (! $updated) {
        throw new \Exception('Mã giảm giá đã đạt giới hạn sử dụng.');
    }
}
```

**Quan trọng:** `validate()` với `lockForUpdate()` phải được gọi **bên trong DB::transaction()** tại checkout time, không phải khi user chỉ apply coupon vào cart.

**Definition of Done:**
- 100 concurrent requests với `usage_limit=1` → đúng 1 success
- `used_count` trong DB không bao giờ vượt `usage_limit`
- Integration test với MySQL: `test_coupon_race_condition_atomic`

---

## VUL-06 — HIGH: IDOR — fail() Endpoint Không Check Ownership

**User Story:** As an attacker, I want to call the payment fail endpoint with another user's order ID, so that I can cancel their active orders maliciously.

**WHY:** `PaymentController::fail($id)` gọi `Orders::find($id)` không có `user_id` filter. Bất kỳ authenticated (hoặc thậm chí unauthenticated — route không có auth middleware) user nào cũng có thể cancel order của người khác bằng cách đoán order ID.

### Attack PoC

```bash
# Route: GET /payment/fail/{id} — no auth required!
# Attacker enumerate order IDs
for id in $(seq 100 200); do
  curl -s "https://shop.com/payment/fail/$id"
  # Mỗi request cancel order tương ứng nếu status = PROCESS
done
```

**Tác động:** Order của legitimate users bị cancel → họ mất đơn hàng, phải đặt lại, stock bị trả về sai.

### Root Cause

**Missing authorization** — `Orders::find($id)` không có `where('user_id', ...)`. Route cũng không có auth middleware.

### Acceptance Criteria

1. WHEN `GET /payment/fail/{id}` is called without authentication, THE System SHALL return HTTP 401 or redirect to login
2. WHEN an authenticated user calls `fail()` for another user's order, THE System SHALL return HTTP 404 (not 403 — don't reveal existence)
3. WHEN the owner calls `fail()` for their own order, THE System SHALL proceed normally

### Fix Code

```php
// routes/user.php — thêm fail route vào auth group
Route::middleware('auth')->group(function () {
    Route::get('/payment/fail/{id}', [PaymentController::class, 'fail'])->name('payment.fail');
    // ... other auth routes
});

// app/Http/Controllers/Users/PaymentController.php
public function fail($id)
{
    // ✅ Ownership check
    $order = Orders::where('id', $id)
        ->where('user_id', auth()->id())
        ->first();

    if (! $order) {
        return redirect()->route('index')->with('error', 'Không tìm thấy đơn hàng.');
    }

    if ($order->payment_status->value === PaymentStatus::PROCESS->value) {
        $order->update([
            'payment_status' => PaymentStatus::CANCELLED->value,
            'status'         => OrderStatus::CANCEL->value,
        ]);
    }

    return redirect()->route('order.show', $id)->with('error', 'Thanh toán không thành công.');
}
```

**Definition of Done:**
- Unauthenticated call → redirect to login
- Authenticated call with another user's order ID → 404
- Test: `test_fail_endpoint_requires_ownership`

---

## VUL-07 — HIGH: Coupon Brute Force — Không Rate Limiting

**User Story:** As an attacker, I want to enumerate all valid coupon codes by sending thousands of requests per second, so that I can collect coupon codes and use them or sell them.

**WHY:** `POST /ajax/coupon/apply` không có throttle middleware. Coupon codes thường ngắn (`SALE10`, `VIP50`, `FLASH100`) → brute-forceable trong vài giây với wordlist phổ biến.

### Attack PoC

```bash
# Wordlist attack với 10,000 common coupon codes
cat common_coupons.txt | parallel -j 100 \
  'curl -s -X POST https://shop.com/ajax/coupon/apply \
    -d "code={}" -d "subtotal=500000" \
    -H "Cookie: laravel_session=..." \
    | grep "\"success\":true" && echo "FOUND: {}"'

# Rate: ~500 req/s → enumerate 10,000 codes trong 20 giây
```

**High Traffic Impact:** DB bị hammered bởi `SELECT * FROM coupons WHERE code = ?` — có thể gây latency tăng cho toàn bộ site.

### Root Cause

**Missing rate limiting** trên sensitive endpoint. Route `ajax.php` không có throttle middleware.

### Acceptance Criteria

1. WHEN more than 10 coupon apply requests are made from the same IP within 1 minute, THE System SHALL return HTTP 429 (Too Many Requests)
2. WHEN more than 5 failed coupon attempts are made by the same authenticated user within 5 minutes, THE System SHALL temporarily block further attempts
3. THE rate limit SHALL apply per IP AND per user ID

### Fix Code

```php
// routes/user.php — thêm throttle vào coupon endpoint
Route::prefix('ajax')->name('ajax.')->group(function () {
    // ✅ Rate limit: 10 attempts per minute per IP
    Route::post('coupon/apply', [CouponController::class, 'apply'])
        ->name('coupon.apply')
        ->middleware('throttle:10,1');

    Route::delete('coupon/remove', [CouponController::class, 'remove'])
        ->name('coupon.remove');
    // ...
});
```

**Definition of Done:**
- 11th request trong 1 phút → HTTP 429
- Test: `test_coupon_apply_rate_limited`

---

## VUL-08 — HIGH: Thiếu Validation payment_method

**User Story:** As an attacker, I want to submit a checkout with an arbitrary payment method string, so that I can bypass payment flow or cause application errors.

**WHY:** `CheckoutRequest` không có rule cho `payment_method`. Attacker gửi `payment_method=hack` → `PaymentService::buildPaymentGateway()` match vào `default` case → trả về empty string → redirect đến empty URL.

### Attack PoC

```bash
curl -X POST https://shop.com/checkout \
  -d "full_name=Test&phone_number=0123456789&address=ABC" \
  -d "payment_method=../../../../etc/passwd"  # path traversal attempt
  # Hoặc: payment_method=<script>alert(1)</script>
  # Hoặc: payment_method=' OR '1'='1  # SQL injection attempt
```

### Root Cause

**Incomplete input validation** — `CheckoutRequest::rules()` không list `payment_method`.

### Acceptance Criteria

1. WHEN a checkout request is submitted with an invalid `payment_method`, THE System SHALL return HTTP 422 with validation error
2. THE valid payment methods SHALL be enumerated from `PaymentMethod` enum cases only

### Fix Code

```php
// app/Http/Requests/Users/CheckoutRequest.php
use App\Enums\PaymentMethod;
use Illuminate\Validation\Rules\Enum;

public function rules(): array
{
    return [
        'full_name'       => ['required', 'string', 'max:255'],
        'phone_number'    => ['required', 'string', 'max:20'],
        'email_address'   => ['nullable', 'email', 'max:255'],
        'address'         => ['required', 'string', 'max:255'],
        'payment_method'  => ['required', new Enum(PaymentMethod::class)], // ✅ ADD
        // ... other fields
    ];
}
```

**Definition of Done:**
- `payment_method=hack` → HTTP 422
- `payment_method=cod` → passes validation
- Test: `test_checkout_rejects_invalid_payment_method`

---

## VUL-09 — HIGH: Security Headers Thiếu Trên User-Facing Routes

**User Story:** As an attacker, I want to embed the shop in an iframe on my malicious site, so that I can perform clickjacking attacks to trick users into clicking checkout buttons.

**WHY:** `security-headers` middleware chỉ apply cho `/admin` routes. User-facing routes (`/checkout`, `/cart`, `/payment`) thiếu `X-Frame-Options: DENY` và `Content-Security-Policy`. Clickjacking attack: attacker nhúng trang checkout trong iframe transparent → user tưởng click vào game → thực ra click vào "Đặt hàng".

### Attack PoC

```html
<!-- attacker-site.com -->
<style>
  iframe { opacity: 0.01; position: absolute; top: 0; left: 0; }
  button { position: absolute; top: 200px; left: 200px; }
</style>
<iframe src="https://shop.com/checkout" width="800" height="600"></iframe>
<button>Click để nhận quà!</button>
<!-- User click "nhận quà" → thực ra click vào nút "Đặt hàng" trong iframe -->
```

### Root Cause

**Middleware scoping error** — `security-headers` middleware chỉ được apply trong `routes/admin.php`:
```php
Route::prefix('admin')->group(function() {
    // ...
})->middleware('security-headers'); // ← chỉ admin
```
User routes không được bảo vệ.

### Fix Code

```php
// app/Http/Kernel.php — thêm vào global middleware
protected $middleware = [
    // ...
    \App\Http\Middleware\SecurityHeaders::class,  // ✅ Apply globally
];

// Hoặc apply trong RouteServiceProvider cho web group
// bootstrap/app.php (Laravel 11)
->withMiddleware(function (Middleware $middleware) {
    $middleware->web(append: [
        \App\Http\Middleware\SecurityHeaders::class,
    ]);
})
```

**Definition of Done:**
- Response từ `/checkout` có header `X-Frame-Options: DENY`
- Response từ `/cart` có header `Content-Security-Policy`
- Test: `test_user_routes_have_security_headers`

---

## VUL-10 — HIGH: VNPay Amount Mismatch — Không Verify Amount

**User Story:** As an attacker, I want to create a real VNPay transaction for 1,000đ but claim it's for an order worth 10,000,000đ, so that I get expensive goods for almost free.

**WHY:** `vnpayIpn()` verify signature (đúng) nhưng **không compare `vnp_Amount` với `order->total`**. VNPay amount trong IPN là amount của transaction thực tế — phải khớp với order total.

### Attack PoC

```
1. Tạo order với total = 10,000,000đ
2. Tạo VNPay transaction riêng với amount = 1,000đ (thanh toán thật)
3. Lấy IPN callback data từ transaction 1,000đ
4. Gửi IPN với orderId của order 10,000,000đ
   → signature valid (dùng real transaction data)
   → amount không được check
   → order 10,000,000đ bị mark as paid
```

### Root Cause

**Missing business logic validation** — Signature verify là cần nhưng chưa đủ. Cần verify rằng số tiền trong IPN khớp với order total.

### Fix Code

```php
// app/Http/Controllers/Users/PaymentController.php
public function vnpayIpn(Request $request)
{
    $data = $request->all();

    if (! $this->vnPayService->verifySignature($data)) {
        return response()->json(['RspCode' => '97', 'Message' => 'Invalid signature'], 200);
    }

    $order = Orders::find($orderId);
    if (! $order) {
        return response()->json(['RspCode' => '01', 'Message' => 'Order not found'], 200);
    }

    // ✅ VERIFY AMOUNT — VNPay sends amount * 100
    $ipnAmount    = (int) ($data['vnp_Amount'] ?? 0);
    $expectedAmount = (int) ($order->total * 100);

    if ($ipnAmount !== $expectedAmount) {
        Log::warning('[VNPay IPN] Amount mismatch', [
            'order'       => $order->id,
            'ipn_amount'  => $ipnAmount,
            'expected'    => $expectedAmount,
        ]);
        return response()->json(['RspCode' => '04', 'Message' => 'Invalid amount'], 200);
    }

    // ... rest of processing
}
```

**Definition of Done:**
- IPN với `vnp_Amount` sai → RspCode 04, order không update
- Test: `test_vnpay_ipn_rejects_amount_mismatch`

---

## VUL-11 — MEDIUM: Order Number Predictable — uniqid() Timing Attack

**User Story:** As an attacker, I want to predict valid order numbers, so that I can enumerate orders for other attacks (momoStatus polling, etc.).

**WHY:** `'order_number' => 'ORD-'.uniqid()` — PHP `uniqid()` dựa trên microtime (microseconds từ epoch). Nếu 2 orders được tạo trong cùng 1 giây, chúng sẽ có order numbers rất gần nhau và có thể enumerate được.

### Root Cause

**Weak entropy** trong ID generation. `uniqid()` không đủ random cho security-sensitive identifiers.

### Fix Code

```php
// app/Services/Users/CheckoutService.php
$order = $this->orderRepository->create([
    // ✅ Dùng cryptographically secure random
    'order_number' => 'ORD-' . strtoupper(bin2hex(random_bytes(8))),
    // Ví dụ: ORD-A3F2C8D91B4E0752 — không predictable
    // ...
]);
```

**Definition of Done:**
- Order numbers không có pattern dự đoán được
- Test: `test_order_numbers_are_unique_and_random`

---

## VUL-12 — MEDIUM: VNPay success() Không Check Ownership

**User Story:** As an attacker, I want to access another user's order success page, so that I can see their order details and personal information.

**WHY:** `PaymentController::success($id)` gọi `Orders::find($id)` không có `user_id` check. Trang success hiển thị tên, email, địa chỉ giao hàng của chủ đơn hàng → information disclosure.

### Fix Code

```php
public function success(Request $request, $id)
{
    // ✅ Check ownership nếu user đã login
    $query = Orders::query();
    if (auth()->check()) {
        $query->where('user_id', auth()->id());
    }
    $order = $query->find($id);

    if (! $order) {
        return redirect()->route('index')->with('error', 'Không tìm thấy đơn hàng.');
    }
    // ...
}
```

**Definition of Done:**
- Authenticated user A cannot see user B's success page
- Test: `test_success_page_requires_ownership`

---

## Summary — Priority Matrix

| ID | Severity | Root Cause | High Traffic Risk | Fix Effort |
|----|----------|-----------|-------------------|------------|
| VUL-01 | 🔴 CRITICAL | Configuration | Low | 5 min |
| VUL-02 | 🔴 CRITICAL | Architecture | Medium | 1 hour |
| VUL-03 | 🔴 CRITICAL | Code bug | Low | 30 min |
| VUL-04 | 🔴 CRITICAL | Missing auth | High (DoS) | 30 min |
| VUL-05 | 🔴 CRITICAL | Race condition | Very High | 2 hours |
| VUL-06 | 🟠 HIGH | Missing authz | Low | 20 min |
| VUL-07 | 🟠 HIGH | Missing rate limit | Very High | 10 min |
| VUL-08 | 🟠 HIGH | Input validation | Low | 15 min |
| VUL-09 | 🟠 HIGH | Middleware scope | Low | 10 min |
| VUL-10 | 🟠 HIGH | Business logic | Medium | 30 min |
| VUL-11 | 🟡 MEDIUM | Weak entropy | Low | 10 min |
| VUL-12 | 🟡 MEDIUM | Missing authz | Low | 15 min |

**Fix ngay trong tuần đầu:** VUL-01, VUL-03, VUL-06, VUL-07, VUL-09 — tổng < 2 giờ, impact cực cao.
