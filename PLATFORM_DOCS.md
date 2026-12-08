# HoangHaMobile — Platform Documentation

> Tài liệu tổng quan hệ thống cho review & QA
> Cập nhật: 2026-03-22

---

## 1. Tổng quan kiến trúc

```
Laravel 11 + Blade + Alpine.js (Frontend)
Laravel 11 + Bootstrap Admin (Backend)
MySQL 8 · Redis · Docker
```

**Containers:**
| Container | Vai trò |
|---|---|
| `cellphones-app` | PHP-FPM + Laravel |
| `cellphones-db` | MySQL 8 |
| `cellphones-redis` | Redis (cart, cache) |
| `cellphones-nginx` | Nginx reverse proxy |

---

## 2. USER PAGES (Frontend)

### 2.1 Trang chủ — `/`
- **File:** `resources/views/users/pages/home.blade.php`
- **Controller:** `IndexController@index`
- **Hiển thị:** Banner slider, Flash Sale countdown (Alpine.js), danh mục, sản phẩm nổi bật, bài viết mới nhất
- **Data:** `$bannerHome`, `$categories`, `$flashSales`, `$articles`

### 2.2 Trang danh mục — `/category/{slug}`
- **File:** `resources/views/users/pages/category.blade.php`
- **Controller:** `CategoryController@index`
- **Hiển thị:** Danh sách sản phẩm theo danh mục, filter, pagination

### 2.3 Trang tìm kiếm — `/search?query=...`
- **File:** `resources/views/users/pages/search.blade.php`
- **Controller:** `SearchController@index`
- **Hiển thị:** Kết quả tìm kiếm, sort (giá, mới nhất), filter
- **Engine:** Meilisearch Scout (fallback DB nếu chưa config)

### 2.4 Trang chi tiết sản phẩm — `/product/{slug}`
- **File:** `resources/views/users/pages/product_detail.blade.php`
- **Controller:** `ProductDetailController@index`
- **Hiển thị:**
  - Ảnh sản phẩm (gallery + thumbnail)
  - Giá (có/không sale), % giảm giá
  - Chọn variant (màu/dung lượng) — Alpine.js
  - Số lượng + nút "MUA NGAY" / "Thêm giỏ hàng"
  - Tab: Thông tin sản phẩm | Thông số kỹ thuật | Đánh giá
  - Thông số kỹ thuật: lấy từ bảng `product_specs` (real data)
  - Đánh giá: danh sách + form viết review (cần đăng nhập)
  - Schema.org JSON-LD (SEO)

### 2.5 Giỏ hàng — `/cart`
- **File:** `resources/views/users/pages/cart.blade.php`
- **Controller:** `CartController@index`
- **Hiển thị:** Danh sách sản phẩm trong giỏ, cập nhật số lượng, xóa item, tổng tiền
- **Storage:** Redis (fallback session)
- **AJAX:** `POST /cart/add`, `POST /cart/update`, `POST /cart/delete`

### 2.6 Thanh toán — `/checkout`
- **File:** `resources/views/users/pages/checkout.blade.php`
- **Controller:** `CheckoutController@index` / `@store`
- **Hiển thị:**
  - Form thông tin giao hàng (họ tên, SĐT, địa chỉ)
  - Cascade tỉnh/huyện/xã (AJAX → `provinces.open-api.vn`)
  - Nhập mã coupon (AJAX apply/remove)
  - Chọn phương thức thanh toán (COD / VNPay / Momo)
  - Tóm tắt đơn hàng + tổng tiền
- **Redirect:** COD → `/order/success/{id}` | VNPay → `/payment/process/{id}`

### 2.7 Đăng nhập / Đăng ký — `/login`
- **File:** `resources/views/users/pages/auth/login.blade.php`
- **Controller:** `AuthController@login` / `@postLogin` / `@postRegister`
- **Test account:** `test@example.com / password`

### 2.8 Hồ sơ — `/profile`
- **File:** `resources/views/users/pages/profile.blade.php`
- **Controller:** `ProfileController@index` / `@update` / `@updatePassword`
- **Hiển thị:** Thông tin cá nhân, đổi mật khẩu, lịch sử đơn hàng (tabs Alpine.js)
- **Auth required:** ✅

### 2.9 Địa chỉ giao hàng — `/addresses`
- **File:** `resources/views/users/pages/addresses.blade.php`
- **Controller:** `AddressController` (CRUD + set default)
- **Auth required:** ✅

### 2.10 Lịch sử đơn hàng — `/order-history`
- **File:** `resources/views/users/pages/order-history.blade.php`
- **Controller:** `OrderController@index`
- **Auth required:** ✅

### 2.11 Chi tiết đơn hàng — `/order/{id}`
- **Controller:** `OrderController@show`

### 2.12 Thanh toán VNPay — `/payment/process/{id}`
- **Controller:** `PaymentController@process`
- **Flow:** Redirect → VNPay sandbox → IPN callback → update order status

### 2.13 Blog — `/blog`
- **Controller:** `BlogController@index` / `@detail` / `@topic`

### 2.14 Liên hệ — `/contact`
- **Controller:** `ContactController@index`

---

## 3. ADMIN PAGES (Backend)

**URL prefix:** `/admin`
**Auth:** `admin@example.com / password`
**Middleware:** `auth:admin`, `2fa`

### 3.1 Dashboard — `/admin/dashboard`
- **Controller:** `DashboardController@index`
- **Hiển thị:** Thống kê tổng quan (đơn hàng, doanh thu, users), widgets

### 3.2 Quản lý sản phẩm — `/admin/product`
- **Controller:** `ProductController` (CRUD)
- **Views:** `admin/pages/products/index.blade.php`, `create.blade.php`, `edit.blade.php`
- **Tính năng:**
  - Danh sách sản phẩm (DataTable)
  - Tạo/sửa sản phẩm: title, slug, giá, sale_price, mô tả (TinyMCE), ảnh (Dropify multi-upload)
  - Quản lý variants (attributes + giá + stock)
  - **Thông số kỹ thuật** (tab mới):
    - Form nhập tay 14 fields (màn hình, CPU, RAM, pin...)
    - Nút "Crawl từ CellphoneS" → nhập URL → tự động điền
    - Lưu riêng qua `POST /admin/product/{uuid}/specs`
  - SEO (meta title/description/keywords)
  - Combo products

### 3.3 Quản lý đơn hàng — `/admin/orders`
- **Controller:** `OrdersController` (index, show, update status)
- **Hiển thị:** Danh sách đơn, filter theo trạng thái, chi tiết đơn, cập nhật trạng thái

### 3.4 Quản lý danh mục — `/admin/category`
- **Controller:** `CategoryController` (CRUD)

### 3.5 Quản lý thuộc tính — `/admin/attribute`
- **Controller:** `AttributeController` (CRUD attributes + values)

### 3.6 Quản lý coupon — `/admin/coupon`
- **Controller:** `CouponController` (CRUD)
- **Loại:** percent | fixed | free_ship

### 3.7 Quản lý khuyến mãi — `/admin/promotion`
- **Controller:** `PromotionController` (CRUD + Flash Sale)

### 3.8 Quản lý đánh giá — `/admin/review`
- **Controller:** `ReviewController` (index, approve, delete)
- **Hiển thị:** Danh sách review chờ duyệt, duyệt/từ chối

### 3.9 Quản lý bài viết — `/admin/article`
- **Controller:** `ArticleController` (CRUD)

### 3.10 Quản lý banner — `/admin/banner`
- **Controller:** `BannersController` (CRUD)

### 3.11 Quản lý menu — `/admin/menu-widget`
- **Controller:** `MenuController` (CRUD + menu items)

### 3.12 Quản lý users — `/admin/user`
- **Controller:** `UserController` (CRUD)

### 3.13 Phân quyền — `/admin/role` & `/admin/permission`
- **Controller:** `RoleController`, `PermissionController`
- **Package:** Spatie Permission

### 3.14 Cài đặt — `/admin/setting`
- **Controller:** `SettingController`

### 3.15 Thông báo — `/admin/notifications` ✅ MỚI
- **Controller:** `NotificationController`
- **Hiển thị:**
  - Bell icon trên header với badge số lượng unread
  - Dropdown 10 thông báo gần nhất (polling 30s)
  - Trang danh sách đầy đủ với pagination
  - Đánh dấu đã đọc (từng cái / tất cả)
  - Xóa thông báo
- **Trigger tự động:**
  - Đơn hàng mới → `AdminNotification::notifyNewOrder()`
  - Review mới → `AdminNotification::notifyNewReview()`
  - Sắp hết hàng → `AdminNotification::notifyLowStock()`

---

## 4. Database Schema (Key Tables)

| Bảng | Mô tả |
|---|---|
| `users` | User + Admin (phân biệt bằng `role`) |
| `products` | Sản phẩm |
| `product_specs` | Thông số kỹ thuật (key-value) ✅ MỚI |
| `product_variants` | Biến thể sản phẩm |
| `product_attribute_values` | Mapping product ↔ attribute values |
| `product_variant_values` | Mapping variant ↔ attribute values |
| `categories` | Danh mục |
| `attributes` | Thuộc tính (màu, dung lượng...) |
| `attribute_values` | Giá trị thuộc tính |
| `orders` | Đơn hàng |
| `order_details` | Chi tiết đơn hàng |
| `coupons` | Mã giảm giá |
| `coupon_usages` | Lịch sử dùng coupon |
| `promotions` | Khuyến mãi / Flash Sale |
| `reviews` | Đánh giá sản phẩm |
| `user_addresses` | Địa chỉ giao hàng |
| `admin_notifications` | Thông báo admin ✅ MỚI |
| `articles` | Bài viết blog |
| `menus` + `menu_items` | Menu navigation |
| `banners` | Banner quảng cáo |

---

## 5. Crawler — Thông số kỹ thuật CellphoneS

**Flow:**
```
Admin nhập URL CellphoneS
    → POST /admin/product/{uuid}/specs/crawl
    → ProductSpecController@crawl
    → CellphoneSParser@parse (HTTP fetch + DomCrawler)
    → SpecImporter@importFromUrl (map → product_specs)
    → Response JSON → JS điền vào form
    → Admin click "Lưu thông số"
    → POST /admin/product/{uuid}/specs
    → SpecImporter@saveFromForm
```

**14 fields được crawl:**
Màn hình, CPU, RAM, Bộ nhớ trong, Camera sau, Camera trước, Pin, Hệ điều hành, SIM, Kết nối, Kích thước, Màu sắc, Bảo hành, Xuất xứ

**Files:**
- `app/Core/FieldRegistry/FieldManager.php` — registry
- `app/Core/FieldRegistry/Config/fields.php` — field definitions
- `app/Services/Crawler/Parsers/CellphoneSParser.php` — parser
- `app/Services/DataSync/SpecImporter.php` — importer

---

## 6. Test Accounts

| Role | Email | Password | URL |
|---|---|---|---|
| User | `test@example.com` | `password` | `/login` |
| Admin | `admin@example.com` | `password` | `/admin/login` |

---

## 7. Env Variables cần điền để test đầy đủ

```env
# VNPay
VNPAY_TMN_CODE=your_tmn_code
VNPAY_SECURITY_HASH=your_hash_key
VNPAY_URL=https://sandbox.vnpayment.vn/paymentv2/vpcpay.html
VNPAY_RETURN_URL=https://yourdomain.com/payment/success

# GHN Shipping
GHN_TOKEN=your_token
GHN_SHOP_ID=your_shop_id

# Meilisearch
MEILISEARCH_HOST=http://meilisearch:7700
MEILISEARCH_KEY=

# Redis (đã config)
REDIS_HOST=cellphones-redis
```

---

## 8. Các lệnh hữu ích

```bash
# Chạy migration
docker exec cellphones-app php artisan migrate

# Seed dữ liệu
docker exec cellphones-app php artisan db:seed

# Index sản phẩm vào Meilisearch
docker exec cellphones-app php artisan scout:import "App\Models\Product"

# Clear cache
docker exec cellphones-app php artisan cache:clear
docker exec cellphones-app php artisan view:clear
docker exec cellphones-app php artisan config:clear

# Tinker test
docker exec cellphones-app php artisan tinker
```

---

## 9. Remaining Tasks (Priority)

| # | Task | Priority | Status |
|---|---|---|---|
| 1 | Điền VNPay credentials vào .env để test sandbox | P0 | Pending config |
| 2 | Filter sidebar nâng cao (Alpine.js + AJAX) | P1 | ✅ Done |
| 3 | Admin upload ảnh qua Spatie Media Library | P1 | ✅ Done |
| 4 | Social Login (Google/Facebook) | P2 | Todo |
| 5 | Loyalty Points (Smember) | P2 | Todo |
| 6 | GHTK Shipping API | P2 | Todo |
| 7 | Queue workers cho email | P2 | Todo |
| 8 | Meta Tags management per product | P2 | Todo |
