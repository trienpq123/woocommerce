# Design Document — Security Audit

## Overview

### WHAT
Fix 12 lỗ hổng bảo mật đã được xác định, chia theo độ ưu tiên. Mỗi fix được thiết kế để không break existing functionality và có test coverage.

### WHY — Tư duy senior về security
Senior engineer không chỉ "fix bug" mà phải hiểu attack surface. Mỗi lỗ hổng là bằng chứng của một pattern tư duy sai:
- VUL-01/09: Bỏ qua bảo mật vì "không tiện"
- VUL-02: Tin tưởng client-side data
- VUL-03/10: Làm đúng một nơi, bỏ sót nơi khác
- VUL-04/06/12: "Forgot to add auth check"
- VUL-05: Không nghĩ đến concurrency
- VUL-07/08/11: Không có secure-by-default mindset

### HOW
Fixes được nhóm thành 3 waves để minimize regression risk:
- **Wave 1** (< 2 giờ): Configuration + Authorization fixes — zero behavior change
- **Wave 2** (1 ngày): Business logic fixes — cần test kỹ
- **Wave 3** (2 ngày): Architecture fixes + Integration tests

---

## Wave 1: Quick Wins — Configuration & Authorization

### Fix VUL-01: CSRF (5 phút)

**Before:**
```php
protected $except = ['*'];
```

**After:**
```php
protected $except = [
    '/payment/momo/ipn',
    '/payment/vnpay/ipn',
];
// momoReturn là GET → không cần exempt (GET không require CSRF)
```

**Tại sao chỉ exempt 2 routes?** IPN là server-to-server callback từ payment gateway — họ không thể gửi CSRF token. Return URL là GET request — CSRF chỉ áp dụng cho state-changing requests (POST/PUT/DELETE).

---

### Fix VUL-04: MoMo Status Auth (30 phút)

**Route change:**
```php
// Chuyển từ public vào auth group
Route::middleware('auth')->group(function () {
    Route::get('/payment/momo/status/{uuid}', [...]);
    // ...
});
```

**Controller change:**
```php
$order = Orders::where(function ($q) use ($uuid) {
    $q->where('uuid', $uuid)->orWhere('order_number', $uuid);
})->where('user_id', auth()->id())->firstOrFail();
```

---

### Fix VUL-06: fail() Ownership (20 phút)

**Route change:** Move `/payment/fail/{id}` vào `middleware('auth')` group.

**Controller change:** `Orders::find($id)` → `Orders::where('id',$id)->where('user_id', auth()->id())->first()`

---

### Fix VUL-09: Security Headers Global (10 phút)

```php
// bootstrap/app.php (Laravel 11) hoặc Kernel.php (Laravel 10)
$middleware->web(append: [
    \App\Http\Middleware\SecurityHeaders::class,
]);
```

---

### Fix VUL-12: success() Ownership (15 phút)

```php
$order = Orders::where('id', $id)
    ->when(auth()->check(), fn($q) => $q->where('user_id', auth()->id()))
    ->first();
```

---

## Wave 2: Business Logic Fixes

### Fix VUL-03: MoMo Return Signature Verification

Thêm `verifySignature()` call vào đầu `momoReturn()` trước bất kỳ DB write nào.

**Sequence diagram:**
```
Browser → momoReturn(data)
    → verifySignature(data) ← ✅ NEW
    → if invalid: redirect với error, NO DB write
    → if valid: existing logic (check resultCode, update order)
```

---

### Fix VUL-07: Rate Limiting Coupon (10 phút)

```php
Route::post('coupon/apply', [CouponController::class, 'apply'])
    ->middleware('throttle:10,1');  // 10 req/min per IP
```

---

### Fix VUL-08: payment_method Validation (15 phút)

```php
'payment_method' => ['required', new Enum(PaymentMethod::class)],
```

---

### Fix VUL-10: VNPay Amount Verification

```php
// Sau verifySignature(), trước khi dispatch job:
$ipnAmount      = (int) ($data['vnp_Amount'] ?? 0);
$expectedAmount = (int) ($order->total * 100); // VNPay gửi * 100

if (abs($ipnAmount - $expectedAmount) > 0) {
    Log::warning('[VNPay] Amount mismatch', [...]);
    return response()->json(['RspCode' => '04', 'Message' => 'Invalid amount'], 200);
}
```

---

### Fix VUL-11: Secure Order Number

```php
'order_number' => 'ORD-' . strtoupper(bin2hex(random_bytes(8))),
```

---

## Wave 3: Architecture Fixes

### Fix VUL-02: Server-Side Price Re-validation (1 giờ)

**Architecture change:** `CheckoutService::validateCartItems()` override `item['price']` với giá từ DB.

```
Cart (Redis/Session)
    ↓ chứa product_id, variant_id, quantity (NOT price)
validateCartItems()
    ↓ fetch product từ DB → lấy giá DB
    ↓ override item['price'] = db_price
createOrder()
    ↓ tính total từ db_price × quantity
```

**Breaking change risk:** LOW — behavior visible change chỉ khi giá trong cart khác DB (expired sale prices). Đây là behavior đúng.

---

### Fix VUL-05: Coupon Atomic Lock (2 giờ)

**Architecture:** Coupon validation với `lockForUpdate()` phải nằm trong `DB::transaction()` của `CheckoutService::createOrder()`, không phải khi user apply coupon vào cart.

```
CartController: user apply coupon
    → CouponService::validate() — NO lock (just preview, can fail)
    → Store in session

CheckoutController: user submit checkout
    → CheckoutService::createOrder()
        → DB::transaction()
            → CouponService::validateWithLock()  ← ✅ WITH lockForUpdate()
            → if invalid: rollback, throw
            → create order
            → recordUsage() atomic increment
        → commit
```

**Tại sao không lock tại cart apply?** Lock được held đến khi transaction commit — nếu lock khi apply coupon, user phải complete checkout trong vài giây hoặc lock expire. Tốt hơn là re-validate tại checkout với lock.

---

## Correctness Properties

### Property S1: CSRF Integrity
*For any* POST/PUT/DELETE request without a valid CSRF token to non-exempted endpoints, THE System SHALL return HTTP 419 and NOT execute the operation.

### Property S2: Price Immutability
*For any* checkout, the order total SHALL equal `sum(db_price[item] × quantity[item]) - discount + shipping`, regardless of what prices are stored in cart session/Redis.

### Property S3: Payment Signature Integrity
*For any* payment callback (IPN or return URL), THE System SHALL NOT update order status unless `verifySignature()` returns `true`.

### Property S4: Coupon Limit Enforcement
*For any* coupon with `usage_limit = N`, the total number of successful applications SHALL never exceed N, even under concurrent load.

### Property S5: Order Ownership
*For any* order operation (view, pay, cancel, status), the authenticated user SHALL only be able to affect orders where `orders.user_id = auth()->id()`.

---

## Testing Strategy

### Unit Tests (SQLite — fast feedback)
- CSRF middleware behavior
- Payment method enum validation
- Order number entropy (statistical uniqueness test)
- VNPay amount mismatch detection

### Feature Tests (SQLite + Cache::fake())
- `momoReturn` with invalid signature → no DB write
- `momoStatus` unauthenticated → 401
- `fail()` with another user's order → 404
- Coupon apply rate limiting → 429 on 11th request
- Checkout price uses DB price not cart price

### Integration Tests (MySQL — locking)
- Coupon race condition: 10 concurrent requests với `usage_limit=1` → đúng 1 success
- Inventory + coupon combined: concurrent checkout với coupon → atomic

### Security Regression Tests
- Mỗi VUL phải có ít nhất 1 test verify attack không còn work
- Tests chạy trong CI — nếu fail → pipeline red
