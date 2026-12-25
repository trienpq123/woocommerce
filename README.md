# WooCommerce Clone (HoangHaMobile / CellphoneS style)

Ứng dụng thương mại điện tử bán điện thoại, viết bằng **Laravel 11**. Có đầy đủ storefront (xem hàng, giỏ hàng, checkout, thanh toán online) và trang quản trị (sản phẩm, đơn hàng, khuyến mãi, phân quyền, 2FA).

> Tên repo là "woocommerce" nhưng **không dùng WordPress/WooCommerce**. Đây là app Laravel thuần, lấy cảm hứng từ tính năng của WooCommerce.

---

## Mục lục

1. [Tech stack](#tech-stack)
2. [Tính năng](#tính-năng)
3. [Cài đặt nhanh](#cài-đặt-nhanh)
4. [Cấu trúc thư mục](#cấu-trúc-thư-mục)
5. [Kiến trúc & luồng chính](#kiến-trúc--luồng-chính)
6. [Testing](#testing)
7. [Làm việc với AI agent](#làm-việc-với-ai-agent)
8. [Trạng thái hiện tại & việc còn tồn đọng](#trạng-thái-hiện-tại--việc-còn-tồn-đọng)
9. [Tài liệu liên quan](#tài-liệu-liên-quan)

---

## Tech stack

| Lớp | Công nghệ |
|---|---|
| Backend | PHP 8.2, Laravel 11 |
| Storefront | Blade + Alpine.js + Tailwind (Vite) |
| Admin | Blade + Bootstrap (asset tĩnh trong `public/admin`) |
| Database | MySQL 8 (dev/prod), SQLite in-memory (test) |
| Cache / giỏ hàng | Redis (`predis`), fallback về session |
| Tìm kiếm | Laravel Scout + Meilisearch (fallback DB) |
| Thanh toán | COD, chuyển khoản, MoMo, VNPay |
| Vận chuyển | GHN API, địa giới hành chính từ `provinces.open-api.vn` |
| Package chính | Sanctum, Socialite (Google), Spatie Permission / MediaLibrary / ActivityLog / Sitemap, DomPDF, Maatwebsite Excel, Google2FA |
| Hạ tầng local | Docker Compose: `app` (PHP-FPM), `nginx`, `db` (MySQL), `redis`, `phpmyadmin` |

---

## Tính năng

### Storefront (`routes/user.php`)
- Trang chủ: banner, flash sale, danh mục, sản phẩm nổi bật, bài viết mới
- Danh mục + bộ lọc (giá, tình trạng, tồn kho, sắp xếp), tìm kiếm
- Chi tiết sản phẩm: gallery, biến thể (màu/dung lượng), thông số kỹ thuật, đánh giá, JSON-LD SEO
- Giỏ hàng (Redis, TTL 7 ngày), mã giảm giá (percent / fixed / free ship)
- Checkout: chọn tỉnh/huyện/xã, kiểm tra lại coupon, trừ tồn kho trong transaction
- Thanh toán COD / chuyển khoản / MoMo / VNPay (return URL + IPN qua queue job)
- Tài khoản: hồ sơ, đổi mật khẩu, sổ địa chỉ, lịch sử đơn, tải hóa đơn PDF, đăng nhập Google
- Blog theo chủ đề, trang liên hệ / giới thiệu / chính sách, `sitemap.xml`

### Admin (`routes/admin.php`, prefix `/admin`, cần `auth:admin` + `2fa`)
- Dashboard với các widget cấu hình được
- Sản phẩm: CRUD, biến thể, upload media, thông số kỹ thuật (nhập tay hoặc crawl từ CellphoneS)
- Đơn hàng (lọc, cập nhật trạng thái, xuất Excel), coupon, khuyến mãi / flash sale, duyệt review
- Danh mục, thuộc tính, bài viết, chủ đề, banner, menu
- User, role, permission (Spatie), cài đặt hệ thống, thông báo admin (polling)
- Xác thực 2 lớp (TOTP + recovery code), xem [README_2FA.md](README_2FA.md)

### API (`routes/api.php`)
- `POST /api/login` lấy token Sanctum
- `GET /api/products`, `GET /api/v1/products` (cần token, có kiểm tra hết hạn + rate limit)

---

## Cài đặt nhanh

### Cách 1: Docker (khuyến nghị)

```bash
cp .env.example .env            # sửa DB_*, REDIS_HOST=redis, DB_HOST=db
docker compose up -d --build
docker exec cellphones-app composer install
docker exec cellphones-app php artisan key:generate
docker exec cellphones-app php artisan migrate --seed
docker exec cellphones-app php artisan storage:link
npm install && npm run dev      # build asset storefront
```

| Dịch vụ | URL |
|---|---|
| App | http://localhost:8000 |
| phpMyAdmin | http://localhost:8080 |

### Cách 2: Chạy trực tiếp trên máy

Cần PHP 8.2, Composer, Node 18+, MySQL 8 (Redis và Meilisearch là tùy chọn).

```bash
cp .env.example .env
composer install
php artisan key:generate
php artisan migrate --seed
php artisan storage:link
npm install
composer dev        # chạy song song: artisan serve + queue:listen + vite
```

### Tài khoản seed sẵn

| Vai trò | Email | Mật khẩu | URL |
|---|---|---|---|
| Khách hàng | `test@example.com` | `password` | `/login` |
| Admin | `admin@example.com` | `password` | `/admin/login` |

### Biến môi trường cho tích hợp ngoài

Chỉ cần điền khi muốn test các tích hợp này:

```env
# VNPay sandbox
VNPAY_TMN_CODE=
VNPAY_SECURITY_HASH=
VNPAY_URL=https://sandbox.vnpayment.vn/paymentv2/vpcpay.html
VNPAY_RETURN_URL=

# MoMo sandbox
MOMO_PARTNER_CODE=
MOMO_ACCESS_KEY=
MOMO_SECRET_KEY=
MOMO_ENDPOINT=

# GHN
GHN_URL=
GHN_TOKEN=
GHN_SHOP_ID=
GHN_FROM_DISTRICT_ID=

# Meilisearch (bỏ trống thì search chạy bằng DB)
SCOUT_DRIVER=meilisearch
MEILISEARCH_HOST=http://meilisearch:7700
MEILISEARCH_KEY=

# Google login
GOOGLE_CLIENT_ID=
GOOGLE_CLIENT_SECRET=
GOOGLE_REDIRECT_URI=
```

IPN của MoMo/VNPay được xử lý bằng `ProcessIPNJob`, nên cần chạy worker: `php artisan queue:work`.

### Lệnh hay dùng

```bash
php artisan test                                  # chạy test
vendor/bin/pint                                   # format code
php artisan scout:import "App\Models\Product"     # index sản phẩm vào Meilisearch
php artisan optimize:clear                        # xóa cache config/route/view
```

---

## Cấu trúc thư mục

```text
app/
├── Http/
│   ├── Controllers/
│   │   ├── Admin/        # trang quản trị
│   │   ├── Users/        # storefront
│   │   ├── Ajax/         # endpoint AJAX (tỉnh/huyện, coupon, shipping, admin helpers)
│   │   ├── Api/          # REST API (Sanctum)
│   │   └── Auth/         # scaffold Breeze (đang chồng route với Users/Auth)
│   ├── Middleware/       # 2FA, SecurityHeaders, RequestId, SetLocale, CheckTokenExpiry
│   └── Requests/         # FormRequest validation
├── Services/
│   ├── Admin/            # nghiệp vụ admin
│   ├── Users/            # nghiệp vụ storefront: Cart, Checkout, Coupon, Order, Product...
│   ├── Payment/          # PaymentService, MoMoService, VNPayService, Contract/PaymentInterface
│   ├── Shipping/         # GHNService
│   ├── Crawler/ + DataSync/   # crawl & import thông số kỹ thuật
│   └── Invoices/         # xuất hóa đơn PDF
├── Repositories/         # data access, bind interface trong RepositoryServiceProvider
├── Models/               # Eloquent models (Orders, Product, ProductVariants, Coupon...)
├── Enums/                # OrderStatus, PaymentStatus, CouponType, ProductStatus...
├── Factories/            # PaymentGateFactory, WidgetFactory
├── Jobs/                 # ProcessIPNJob, OrderConfirmationJob, GenerateSEOSlug...
├── Filters/              # bộ lọc sản phẩm (giá, tình trạng, tồn kho, sắp xếp)
└── Dashboards/Widgets/   # widget dashboard admin
routes/        web.php (nạp admin.php, auth.php, user.php), api.php, ajax.php, 2fa.php
resources/views/   admin/ và users/
database/      migrations, seeders, factories
tests/         Unit/ (service), Feature/ (HTTP flow)
docker/        Dockerfile PHP, nginx, mysql config
.agent/        vai trò & quy tắc cho AI agent (xem phần dưới)
```

---

## Kiến trúc & luồng chính

Luồng chuẩn của một request:

```text
Route → Controller (mỏng) → FormRequest (validate) → Service (business rule)
      → Repository / Eloquent → View hoặc JSON
```

### Mua hàng

```text
/cart/add ──► CartService (Redis: cart:user:{id} | cart:session:{id})
/checkout ──► CheckoutController@store
              └─► CheckoutService::createOrder   [DB transaction]
                    ├─ kiểm tra lại coupon (CouponService)
                    ├─ kiểm tra tồn kho từng item (ProductService::validatePurchase)
                    ├─ tạo Orders + OrderDetails
                    ├─ trừ tồn kho, ghi CouponUsage
                    └─ gửi email + AdminNotification
          ──► /payment/{id} ──► PaymentService::buildPaymentGateway
                    ├─ COD           → xác nhận ngay → /order/success/{id}
                    ├─ bank_transfer → trang thông tin chuyển khoản
                    └─ momo | vnpay  → PaymentGateFactory → redirect cổng thanh toán
                                        └─ IPN → ProcessIPNJob → cập nhật đơn + PaymentTransaction
```

### Quy ước code
- Controller không chứa business rule; rule nằm trong Service.
- Chỉ dùng Repository khi query lặp lại hoặc phức tạp; logic đơn giản thì gọi Eloquent trực tiếp.
- Trạng thái dùng Enum trong `app/Enums`, không hard-code string.
- Thao tác tiền / tồn kho phải nằm trong transaction và có test.
- Code style: Laravel Pint (`vendor/bin/pint`).

---

## Testing

```bash
php artisan test                        # toàn bộ
php artisan test --testsuite=Unit
php artisan test --filter=CheckoutServiceTest
```

Test chạy với SQLite in-memory (`phpunit.xml`), queue `sync`, mail `array`.

### CI (`.github/workflows/ci.yml`)

| Job | Nội dung |
|---|---|
| `test` | `php artisan test --exclude-group=mysql` (SQLite); upload `storage/logs` khi fail |
| `test-mysql` | Service MySQL 8.0, `migrate:fresh --force`, rồi `php artisan test --group=mysql` (cần `pdo_mysql`, `pcntl`, `posix`) |
| `lint` | Pint bắt buộc pass cho file PHP đổi so với `main` (chỉ PR); Pint toàn repo cho phép fail |
| `assets` | `npm ci` + `npm run build` |

Chạy group mysql cục bộ (MySQL 8 đang chạy, database `testing` đã tạo):

```bash
DB_CONNECTION=mysql DB_HOST=127.0.0.1 DB_PORT=3306 DB_DATABASE=testing \
DB_USERNAME=root DB_PASSWORD=root php artisan migrate:fresh --force
DB_CONNECTION=mysql DB_HOST=127.0.0.1 DB_PORT=3306 DB_DATABASE=testing \
DB_USERNAME=root DB_PASSWORD=root php artisan test --group=mysql
```

---

## Làm việc với AI agent

Repo được tổ chức để nhiều AI agent làm việc song song mà không giẫm chân nhau:

| File | Vai trò |
|---|---|
| [`AGENT.MD`](AGENT.MD) | Quy tắc chung cho mọi agent làm việc trong repo |
| [`.agent/agent/README.md`](.agent/agent/README.md) | Điều phối: phân loại task, chọn vai trò, quy trình branch, vùng sở hữu, mẫu bàn giao, review |
| `.agent/agent/<role>/SKILL.md` | Mô tả từng vai trò: manager, ba, architect, designer, backend, frontend, tester, security, devops |
| `.claude/agents/<role>.md` | Định nghĩa subagent cho Claude Code, trỏ về SKILL tương ứng |

Tóm tắt: **1 checkout duy nhất, 1 task = 1 branch `agent/<role>/<slug>`, xong thì merge và quay về branch nhà**. Mỗi agent chỉ sửa trong vùng file được giao, và bàn giao theo mẫu chung.

---

## Trạng thái hiện tại & việc còn tồn đọng

Kết quả kiểm tra ngày 2026-12-08: `php artisan test` cho **74 pass / 33 fail**.

| # | Vấn đề | Mức |
|---|---|---|
| 1 | Route trỏ tới controller không tồn tại: `App\Http\Controllers\{ProfileController, ArticleController, RoleController, ContactController, SitemapController}`, khiến `php artisan route:list` lỗi | P0 |
| 2 | Trừ tồn kho không khóa dòng (`lockForUpdate`), có thể bán vượt tồn kho khi đặt hàng đồng thời | P0 |
| 3 | `.github/ci.yml` sai cấu trúc và nằm sai thư mục (cần `.github/workflows/`), nên CI không chạy | P1 |
| 4 | Route trùng tên/URI giữa `auth.php`, `web.php` và `user.php` (`login`, `register`, `profile`...) | P1 |
| 5 | Phí ship cố định 30.000đ dù đã có `GHNService`; email được gửi bên trong DB transaction | P1 |
| 6 | Test unit gọi method không còn tồn tại; thiếu migration `coupons` cho SQLite | P1 |
| 7 | File rác: `routes/index.php`, thư mục có hậu tố timestamp (`menus 22-19-48-689`, `topics 13-13-14-620`) | P2 |

Roadmap tính năng: [`tasks/29-woocommerce-features.md`](tasks/29-woocommerce-features.md) (wishlist, flash sale, so sánh sản phẩm, tích điểm, thông báo user).

---

## Tài liệu liên quan

- [PLATFORM_DOCS.md](PLATFORM_DOCS.md): bản đồ từng trang, controller, bảng DB
- [DOCUMENTATION.md](DOCUMENTATION.md): nguyên tắc SOLID, API sản phẩm
- [README_2FA.md](README_2FA.md): xác thực 2 lớp cho admin
- [SOURCE_ORGANIZATION_REVIEW.md](SOURCE_ORGANIZATION_REVIEW.md): đánh giá cách tổ chức source và lộ trình dọn dẹp
- [.kiro/specs/level-up-to-senior/](.kiro/specs/level-up-to-senior/): kế hoạch cải tiến kỹ thuật 12 tuần

## License

MIT
