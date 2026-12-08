# Task 29 — WooCommerce Feature Tasks: Các tính năng còn thiếu

> Dựa trên scan project, đây là các features chuẩn e-commerce chưa được implement.
> Mỗi feature được thiết kế để vừa hoàn thiện product, vừa áp dụng kiến thức đã học.

---

## Tổng quan — Đã có vs Chưa có

```
✅ Đã có:
- Product listing + detail
- Cart (session-based)
- Checkout + COD/MoMo/VNPay
- Coupon (model + service + apply/remove)
- Order management (user + admin)
- Review (store only)
- Address management
- Blog
- Search (Laravel Scout)
- Invoice PDF
- Social Login (Google)

❌ Chưa có (6 features quan trọng):
- Wishlist (tim sản phẩm yêu thích)
- Flash Sale (sale theo thời gian)
- Product Comparison (so sánh sản phẩm)
- Loyalty Points (tích điểm)
- User Notifications (thông báo cho user)
- Product scopes + filters (thiếu scopePublished, scopeOnSale)
```

---

## Feature 1: Wishlist — Danh sách yêu thích

**Kiến thức áp dụng:** Repository Pattern, Service Layer, AJAX, Auth middleware

### Tại sao cần?
User browse sản phẩm → muốn lưu lại để mua sau → không có wishlist = mất user intent.

### Schema

```php
// Migration: create_wishlists_table
Schema::create('wishlists', function (Blueprint $table) {
    $table->id();
    $table->foreignId('user_id')->constrained()->onDelete('cascade');
    $table->foreignId('product_id')->constrained()->onDelete('cascade');
    $table->timestamps();
    $table->unique(['user_id', 'product_id']); // Mỗi user chỉ tim 1 lần
});
```

### Implementation steps

```
1. Migration + Model Wishlist
2. WishlistRepositoryInterface + WishlistRepository
3. Bind trong RepositoryServiceProvider
4. WishlistService (toggle, getByUser, count)
5. WishlistController (index, toggle)
6. Routes + Blade view
7. AJAX toggle button trên product card
8. Unit test WishlistService
```

### Code mẫu

```php
// app/Services/Users/WishlistService.php
class WishlistService
{
    public function __construct(
        private readonly WishlistRepositoryInterface $wishlistRepo
    ) {}

    /**
     * Toggle: thêm nếu chưa có, xóa nếu đã có
     */
    public function toggle(int $userId, int $productId): array
    {
        $existing = $this->wishlistRepo->findByUserAndProduct($userId, $productId);

        if ($existing) {
            $this->wishlistRepo->delete($existing->id);
            return ['action' => 'removed', 'in_wishlist' => false];
        }

        $this->wishlistRepo->create(['user_id' => $userId, 'product_id' => $productId]);
        return ['action' => 'added', 'in_wishlist' => true];
    }

    public function getByUser(int $userId)
    {
        return $this->wishlistRepo->getByUser($userId);
    }

    public function isInWishlist(int $userId, int $productId): bool
    {
        return $this->wishlistRepo->exists($userId, $productId);
    }

    public function count(int $userId): int
    {
        return $this->wishlistRepo->countByUser($userId);
    }
}
```

```php
// routes/user.php — thêm vào
Route::middleware('auth')->group(function () {
    Route::get('/wishlist', [WishlistController::class, 'index'])->name('wishlist.index');
    Route::post('/wishlist/toggle/{productId}', [WishlistController::class, 'toggle'])
        ->name('wishlist.toggle');
});
```

```javascript
// AJAX toggle button
document.querySelectorAll('.btn-wishlist').forEach(btn => {
    btn.addEventListener('click', async (e) => {
        e.preventDefault();
        const productId = btn.dataset.productId;
        const res = await fetch(`/wishlist/toggle/${productId}`, {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content }
        });
        const data = await res.json();
        btn.classList.toggle('active', data.in_wishlist);
    });
});
```

### Checklist
- [ ] Migration `wishlists` với unique constraint
- [ ] Model `Wishlist` với relationships
- [ ] `WishlistRepositoryInterface` + `WishlistRepository`
- [ ] Bind trong `RepositoryServiceProvider`
- [ ] `WishlistService::toggle()`, `getByUser()`, `isInWishlist()`, `count()`
- [ ] `WishlistController::index()`, `toggle()` (AJAX response)
- [ ] Route `/wishlist` và `/wishlist/toggle/{id}`
- [ ] View `resources/views/users/pages/wishlist/index.blade.php`
- [ ] Tim button trên product card/detail với AJAX
- [ ] Unit test `WishlistService`

---

## Feature 2: Flash Sale — Khuyến mãi theo thời gian

**Kiến thức áp dụng:** Queue/Scheduler, Cache, Observer, Database transactions

### Tại sao cần?
Flash sale = giảm giá cực sốc trong thời gian ngắn → tạo urgency → tăng conversion rate.
Đây cũng là nơi áp dụng race condition prevention (nhiều người mua cùng lúc).

### Schema

```php
// Migration: create_flash_sales_table
Schema::create('flash_sales', function (Blueprint $table) {
    $table->id();
    $table->string('name');
    $table->timestamp('starts_at');
    $table->timestamp('ends_at');
    $table->boolean('is_active')->default(true);
    $table->timestamps();
});

// Migration: create_flash_sale_items_table
Schema::create('flash_sale_items', function (Blueprint $table) {
    $table->id();
    $table->foreignId('flash_sale_id')->constrained()->onDelete('cascade');
    $table->foreignId('product_id')->constrained()->onDelete('cascade');
    $table->decimal('sale_price', 15, 2);           // Giá flash sale
    $table->integer('stock_limit');                  // Số lượng giới hạn
    $table->integer('sold_count')->default(0);       // Đã bán
    $table->timestamps();
    $table->unique(['flash_sale_id', 'product_id']);
});
```

### Implementation steps

```
1. Migrations (flash_sales + flash_sale_items)
2. Models FlashSale + FlashSaleItem
3. FlashSaleService (getActive, getActiveItem, purchaseItem)
4. Admin: FlashSaleController CRUD
5. User: Flash sale page + countdown timer
6. Scheduler: tự động kích hoạt/hết hạn
7. Cache: cache active flash sales (invalidate khi thay đổi)
8. Race condition prevention khi purchase
```

### Code mẫu

```php
// app/Services/Admin/FlashSaleService.php
class FlashSaleService
{
    public function getActive(): ?FlashSale
    {
        return Cache::remember('flash_sale:active', 60, function () {
            return FlashSale::where('is_active', true)
                ->where('starts_at', '<=', now())
                ->where('ends_at', '>=', now())
                ->with('items.product')
                ->first();
        });
    }

    /**
     * Mua flash sale item — prevent race condition với DB lock
     */
    public function purchaseItem(int $flashSaleItemId, int $quantity = 1): bool
    {
        return DB::transaction(function () use ($flashSaleItemId, $quantity) {
            $item = FlashSaleItem::lockForUpdate()->find($flashSaleItemId);

            if (!$item) return false;

            $remaining = $item->stock_limit - $item->sold_count;
            if ($remaining < $quantity) {
                throw new \Exception('Sản phẩm flash sale đã hết.');
            }

            $item->increment('sold_count', $quantity);
            return true;
        });
    }

    public function invalidateCache(): void
    {
        Cache::forget('flash_sale:active');
    }
}
```

```php
// Scheduler trong routes/console.php
Schedule::call(function () {
    Cache::forget('flash_sale:active');
    Log::info('Flash sale cache invalidated by scheduler');
})->everyMinute(); // Check mỗi phút khi flash sale bắt đầu/kết thúc
```

### Checklist
- [ ] Migrations `flash_sales` + `flash_sale_items`
- [ ] Models `FlashSale` + `FlashSaleItem` với relationships
- [ ] `FlashSaleService::getActive()` với Cache
- [ ] `FlashSaleService::purchaseItem()` với `lockForUpdate()` (tránh oversell)
- [ ] Admin `FlashSaleController` CRUD (create/edit/delete)
- [ ] Admin routes + views (form tạo flash sale)
- [ ] User route `/flash-sale` với countdown timer (JS)
- [ ] Observer invalidate cache khi FlashSale được save/delete
- [ ] Integrate với Cart: check flash sale price khi add to cart
- [ ] Scheduler clear cache khi flash sale bắt đầu/kết thúc

---

## Feature 3: Product Comparison — So sánh sản phẩm

**Kiến thức áp dụng:** Session, AJAX, Blade components

### Tại sao cần?
User muốn mua điện thoại → cần so sánh 2-3 sản phẩm side by side → không có = user rời đi so sánh trên trang khác.

### Implementation (Session-based, không cần DB)

```php
// app/Services/Users/ComparisonService.php
class ComparisonService
{
    private const SESSION_KEY = 'product_comparison';
    private const MAX_ITEMS   = 3;

    public function add(int $productId): array
    {
        $ids = session(self::SESSION_KEY, []);

        if (in_array($productId, $ids)) {
            return ['success' => false, 'message' => 'Sản phẩm đã có trong danh sách so sánh.'];
        }

        if (count($ids) >= self::MAX_ITEMS) {
            return ['success' => false, 'message' => 'Chỉ so sánh tối đa ' . self::MAX_ITEMS . ' sản phẩm.'];
        }

        $ids[] = $productId;
        session([self::SESSION_KEY => $ids]);

        return ['success' => true, 'count' => count($ids)];
    }

    public function remove(int $productId): void
    {
        $ids = array_filter(session(self::SESSION_KEY, []), fn($id) => $id !== $productId);
        session([self::SESSION_KEY => array_values($ids)]);
    }

    public function getProducts()
    {
        $ids = session(self::SESSION_KEY, []);
        if (empty($ids)) return collect();

        return Product::whereIn('id', $ids)
            ->with(['specs', 'category'])
            ->get();
    }

    public function clear(): void
    {
        session()->forget(self::SESSION_KEY);
    }

    public function count(): int
    {
        return count(session(self::SESSION_KEY, []));
    }
}
```

```php
// routes/user.php — thêm
Route::prefix('compare')->name('compare.')->group(function () {
    Route::get('/', [ComparisonController::class, 'index'])->name('index');
    Route::post('/add/{productId}', [ComparisonController::class, 'add'])->name('add');
    Route::delete('/remove/{productId}', [ComparisonController::class, 'remove'])->name('remove');
    Route::delete('/clear', [ComparisonController::class, 'clear'])->name('clear');
});
```

### View — so sánh side by side

```
/compare page hiển thị:
- Tên sản phẩm
- Ảnh
- Giá
- Đánh giá
- Specs (dạng table, highlight khác biệt)
- Nút "Add to Cart"
```

### Checklist
- [ ] `ComparisonService` với session storage
- [ ] `ComparisonController` (index, add, remove, clear)
- [ ] Routes `/compare/*`
- [ ] View `compare/index.blade.php` với table so sánh
- [ ] AJAX button "So sánh" trên product card
- [ ] Floating comparison bar (hiển thị khi có sản phẩm đã chọn)
- [ ] Unit test `ComparisonService`

---

## Feature 4: User Notifications — Thông báo cho user

**Kiến thức áp dụng:** Laravel Notifications, Database channel, Queue, Broadcasting

### Tại sao cần?
User muốn biết: đơn hàng đã xác nhận, đơn đang giao, coupon mới → hiện tại chỉ có email, không có in-app notification.

### Schema

```php
// Dùng Laravel built-in notifications table
php artisan notifications:table
php artisan migrate
```

### Implementation

```php
// app/Notifications/OrderStatusChanged.php
class OrderStatusChanged extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        private readonly Orders $order,
        private readonly string $oldStatus,
    ) {}

    public function via($notifiable): array
    {
        return ['database', 'mail']; // Lưu DB + gửi email
    }

    public function toDatabase($notifiable): array
    {
        return [
            'title'     => 'Đơn hàng #' . $this->order->order_number,
            'message'   => 'Đơn hàng của bạn đã chuyển sang trạng thái: ' . $this->order->status->label(),
            'order_id'  => $this->order->id,
            'type'      => 'order_status',
            'url'       => route('order.show', $this->order->id),
        ];
    }

    public function toMail($notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Cập nhật đơn hàng #' . $this->order->order_number)
            ->line('Đơn hàng của bạn đã được cập nhật.')
            ->action('Xem đơn hàng', route('order.show', $this->order->id));
    }
}
```

```php
// Trigger trong OrdersService hoặc Observer
$order->user->notify(new OrderStatusChanged($order, $oldStatus));

// app/Notifications/NewCouponAvailable.php
// Khi admin tạo coupon mới → notify users
```

```php
// routes/user.php — thêm
Route::middleware('auth')->prefix('notifications')->name('notifications.')->group(function () {
    Route::get('/', [NotificationController::class, 'index'])->name('index');
    Route::post('/{id}/read', [NotificationController::class, 'markAsRead'])->name('read');
    Route::post('/read-all', [NotificationController::class, 'markAllAsRead'])->name('read-all');
});
```

### Checklist
- [ ] `php artisan notifications:table && php artisan migrate`
- [ ] `OrderStatusChanged` notification (database + mail)
- [ ] `NewCouponAvailable` notification (database only)
- [ ] Observer trigger notify khi order status thay đổi
- [ ] `NotificationController` (index, markAsRead, markAllAsRead)
- [ ] View `/notifications` với danh sách thông báo
- [ ] Badge đỏ trên header khi có unread notifications
- [ ] AJAX mark as read

---

## Feature 5: Loyalty Points — Tích điểm

**Kiến thức áp dụng:** DB transactions, Event/Observer, Business rules

### Tại sao cần?
Giữ chân khách hàng quay lại — mỗi đơn hàng tích điểm, dùng điểm để giảm giá.
Đây là feature áp dụng tốt State Machine và Transaction.

### Schema

```php
// Migration: create_loyalty_points_table (ledger pattern — không update, chỉ insert)
Schema::create('loyalty_points', function (Blueprint $table) {
    $table->id();
    $table->foreignId('user_id')->constrained()->onDelete('cascade');
    $table->foreignId('order_id')->nullable()->constrained()->onDelete('set null');
    $table->integer('points');           // Dương = cộng, Âm = trừ
    $table->string('type');              // 'earn', 'redeem', 'expire', 'adjust'
    $table->string('description');
    $table->timestamp('expires_at')->nullable();
    $table->timestamps();

    $table->index(['user_id', 'created_at']);
});
```

### Implementation

```php
// app/Services/Users/LoyaltyPointsService.php
class LoyaltyPointsService
{
    private const POINTS_PER_10K = 1;    // 10,000đ = 1 điểm
    private const POINTS_TO_VND  = 1000; // 1 điểm = 1,000đ

    public function getBalance(int $userId): int
    {
        return (int) LoyaltyPoint::where('user_id', $userId)->sum('points');
    }

    /**
     * Cộng điểm khi đơn hàng hoàn thành
     */
    public function earnFromOrder(Orders $order): void
    {
        $points = (int) floor($order->total / 10000) * self::POINTS_PER_10K;
        if ($points <= 0) return;

        LoyaltyPoint::create([
            'user_id'     => $order->user_id,
            'order_id'    => $order->id,
            'points'      => $points,
            'type'        => 'earn',
            'description' => "Tích điểm từ đơn hàng #{$order->order_number}",
            'expires_at'  => now()->addYear(),
        ]);
    }

    /**
     * Trừ điểm khi dùng để giảm giá
     */
    public function redeem(int $userId, int $points, int $orderId): float
    {
        if ($this->getBalance($userId) < $points) {
            throw new \Exception('Không đủ điểm để đổi.');
        }

        LoyaltyPoint::create([
            'user_id'     => $userId,
            'order_id'    => $orderId,
            'points'      => -$points, // Âm = trừ
            'type'        => 'redeem',
            'description' => "Đổi điểm giảm giá đơn hàng",
        ]);

        return $points * self::POINTS_TO_VND;
    }

    public function getHistory(int $userId)
    {
        return LoyaltyPoint::where('user_id', $userId)
            ->orderByDesc('created_at')
            ->paginate(20);
    }
}
```

```php
// Trigger trong OrderObserver khi status → completed
public function updated(Orders $order): void
{
    if ($order->wasChanged('status') && $order->status === OrderStatus::DELIVERED) {
        app(LoyaltyPointsService::class)->earnFromOrder($order);
    }
}
```

### Checklist
- [ ] Migration `loyalty_points` (ledger pattern)
- [ ] Model `LoyaltyPoint`
- [ ] `LoyaltyPointsService` với earn/redeem/getBalance/getHistory
- [ ] Observer: tự động cộng điểm khi order completed
- [ ] User: trang `/loyalty` xem lịch sử điểm + balance
- [ ] Tích hợp checkout: có thể dùng điểm giảm giá
- [ ] Admin: xem điểm của từng user
- [ ] Unit test `LoyaltyPointsService`

---

## Feature 6: Product Model Scopes — Còn thiếu

**Kiến thức áp dụng:** Eloquent scopes, Query optimization

### Vấn đề hiện tại
`Product` model không có scopes nào. Mỗi nơi filter lại viết điều kiện riêng → duplicate code.

### Fix

```php
// app/Models/Product.php — thêm scopes
public function scopePublished(Builder $query): Builder
{
    return $query->where('status', ProductStatus::PUBLISHED);
}

public function scopeOnSale(Builder $query): Builder
{
    return $query->whereNotNull('sale_price')
                 ->whereColumn('sale_price', '<', 'price');
}

public function scopeInStock(Builder $query): Builder
{
    return $query->where('stock_status', ProductStockStatus::IN_STOCK)
                 ->orWhere('stock_quantity', '>', 0);
}

public function scopeByCategory(Builder $query, int $categoryId): Builder
{
    return $query->where('category_id', $categoryId);
}

public function scopeSearch(Builder $query, string $keyword): Builder
{
    return $query->where(function ($q) use ($keyword) {
        $q->where('title', 'like', "%{$keyword}%")
          ->orWhere('description', 'like', "%{$keyword}%");
    });
}

public function scopeNewArrivals(Builder $query, int $days = 30): Builder
{
    return $query->where('created_at', '>=', now()->subDays($days));
}

// Sau khi có scopes, dùng thế này thay vì viết điều kiện raw:
Product::published()->onSale()->paginate(20);
Product::published()->byCategory(5)->inStock()->get();
```

### Checklist
- [ ] Thêm 6 scopes vào `Product` model
- [ ] Refactor `CategoryController` dùng scopes thay vì raw conditions
- [ ] Refactor `SearchController` dùng `scopeSearch`
- [ ] Refactor `IndexController` dùng scopes cho featured/new arrivals
- [ ] Unit test các scopes

---

## Feature 7: Review — Hiển thị + Admin quản lý (thiếu GET)

**Vấn đề hiện tại:**
```
ReviewController::store()  ✅ Có (POST /product/{id}/review)
ReviewController::index()  ❌ Thiếu (xem danh sách review của product)
Review approve/reject      ❌ Thiếu trong admin
```

### Fix

```php
// Thêm vào ReviewController
public function index(int $productId)
{
    $product = Product::published()->findOrFail($productId);
    $reviews = $product->reviews()
        ->with('user:id,first_name,last_name')
        ->orderByDesc('created_at')
        ->paginate(10);

    return view('users.pages.reviews.index', compact('product', 'reviews'));
}

// routes/user.php
Route::get('/product/{productId}/reviews', [ReviewController::class, 'index'])->name('review.index');
```

```php
// Admin ReviewController — approve/reject
public function approve(int $id): RedirectResponse
{
    Review::findOrFail($id)->update(['is_approved' => true]);
    return back()->with('success', 'Review đã được duyệt.');
}

public function reject(int $id): RedirectResponse
{
    Review::findOrFail($id)->update(['is_approved' => false]);
    return back()->with('success', 'Review đã bị từ chối.');
}
```

### Checklist
- [ ] `ReviewController::index()` cho user
- [ ] Route GET `/product/{id}/reviews`
- [ ] Admin: approve/reject review
- [ ] Admin: filter reviews by status (pending/approved/rejected)
- [ ] Hiển thị rating summary trên product detail page
- [ ] Unit test: chỉ approved reviews được hiển thị

---

## Thứ tự thực hiện khuyến nghị

```
Tuần 1 — Impact cao, implement nhanh:
F6 (Product scopes) → F7 (Review hiển thị) → F1 (Wishlist)

Tuần 2 — Core features:
F4 (User Notifications) → F2 (Flash Sale)

Tuần 3 — Advanced:
F3 (Product Comparison) → F5 (Loyalty Points)
```

---

## Checklist tổng thể features

### Wishlist
- [ ] Migration + Model
- [ ] Repository + Service
- [ ] Controller + Routes + View
- [ ] AJAX toggle button

### Flash Sale
- [ ] Migrations (2 tables)
- [ ] Models + Service
- [ ] Admin CRUD
- [ ] User page + countdown
- [ ] Scheduler + Cache

### Product Comparison
- [ ] Service (session-based)
- [ ] Controller + Routes
- [ ] View (table so sánh)
- [ ] AJAX button

### User Notifications
- [ ] notifications table migration
- [ ] Notification classes
- [ ] Observer trigger
- [ ] Controller + Routes + View

### Loyalty Points
- [ ] Migration (ledger pattern)
- [ ] Service (earn/redeem/balance)
- [ ] Observer tự động earn
- [ ] User page + checkout integration

### Product Scopes
- [ ] 6 scopes trong Product model
- [ ] Refactor Controllers dùng scopes

### Reviews
- [ ] GET index cho user
- [ ] Admin approve/reject
