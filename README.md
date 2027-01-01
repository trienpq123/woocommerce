# Laravel Commerce & AI Lab

[![CI](https://github.com/trienpq123/woocommerce/actions/workflows/ci.yml/badge.svg?branch=main)](https://github.com/trienpq123/woocommerce/actions/workflows/ci.yml)

A full-stack electronics store built with **Laravel 12, PHP 8.3, MySQL and Redis**. This personal engineering project explores transactional checkout, payment reconciliation, admin access control, and grounded AI assistance for product discovery.

> This is a portfolio project, not a live store or an official WooCommerce/WordPress integration. External payment and AI providers require separate sandbox verification. The repository name is retained for historical reasons.

## Engineering highlights

- **Commerce integrity:** server-side pricing, transaction-scoped inventory/coupon locks, and MySQL concurrency tests to prevent overselling and duplicate coupon redemption.
- **Payments:** a centralized payment-state service, authenticated gateway callbacks, idempotent transaction handling and after-commit side effects.
- **Security:** separate admin authentication, TOTP 2FA, role/permission checks and order-ownership tests.
- **Applied AI:** Gemini/Anthropic LLM adapters, embeddings, database vector retrieval, product-only RAG, rate/budget limits, PII redaction and explicit fallback when relevant knowledge is absent.
- **Delivery:** Docker Compose for development; GitHub Actions builds frontend assets and runs SQLite tests plus MySQL race tests.

**Verified CI baseline (26 Dec 2026, commit [`07dc875`](https://github.com/trienpq123/woocommerce/commit/07dc875b528c203b6e4f4f2e9442833cb6b12237)):** [436 SQLite tests + 2 MySQL concurrency tests passed](https://github.com/trienpq123/woocommerce/actions/runs/51911078901); 1,413 assertions in total. See [verification notes](#verification-notes--remaining-work) for limits and code-style status.

Public deployment instructions: [read-only portfolio demo](docs/portfolio-demo.md). The demo is not a live shop and does not accept accounts, orders, payments or AI requests.

Chi tiết kỹ thuật và hướng dẫn cài đặt bên dưới được giữ bằng tiếng Việt.

---

## Mục lục

1. [Tech stack](#tech-stack)
2. [Tính năng](#tính-năng)
3. [Cài đặt nhanh](#cài-đặt-nhanh)
4. [Cấu trúc thư mục](#cấu-trúc-thư-mục)
5. [Kiến trúc & luồng chính](#kiến-trúc--luồng-chính)
6. [Testing](#testing)
7. [Applied AI — architecture and safety](#applied-ai--architecture-and-safety)
8. [Làm việc với AI agent](#làm-việc-với-ai-agent)
9. [Verification notes & remaining work](#verification-notes--remaining-work)
10. [Tài liệu liên quan](#tài-liệu-liên-quan)

---

## Tech stack

| Lớp | Công nghệ |
|---|---|
| Backend | PHP 8.3 (deployment target), Laravel 12 |
| Storefront | Blade + Alpine.js + Tailwind (Vite) |
| Admin | Blade + Bootstrap (asset tĩnh trong `public/admin`) |
| Database | MySQL 8 (dev/prod), SQLite in-memory (test) |
| Cache / giỏ hàng | Redis (`predis`), fallback về session |
| Tìm kiếm | Laravel Scout + Meilisearch (fallback DB), optional semantic search |
| AI | Gemini / Anthropic adapter, Gemini / OpenAI-compatible embeddings, database vector store |
| Thanh toán | COD, chuyển khoản, MoMo, VNPay |
| Vận chuyển | GHN integration module; checkout hiện dùng phí cố định, địa giới hành chính từ `provinces.open-api.vn` |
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

Yêu cầu Docker Compose v2, Node 20+ và một cơ sở dữ liệu MySQL **local mới dành riêng cho demo**. Không chạy các bước seed trên database có dữ liệu cần giữ: `DatabaseSeeder` xóa dữ liệu mẫu trước khi tạo lại.

```bash
cp .env.example .env            # sửa DB_*; DB_HOST=db; REDIS_HOST=redis
docker compose up -d --build --wait
docker compose exec app composer install --no-interaction --prefer-dist
docker compose exec app php artisan key:generate
docker compose exec app php artisan migrate --seed
docker compose exec app php artisan db:seed --class=AdminUserSeeder
docker compose exec app php artisan storage:link
npm ci && npm run build          # build asset storefront
```

Các tích hợp AI thanh toán và dữ liệu ngoài nên giữ ở chế độ tắt/sandbox khi thử demo; không nhập thông tin production. Docker build chưa chạy trong đợt xác minh CI bên dưới.

| Dịch vụ | URL |
|---|---|
| App | http://localhost:8000 |
| phpMyAdmin | http://localhost:8080 |

### Cách 2: Chạy trực tiếp trên máy

Cần PHP 8.3 (PHP 8.2 vẫn tương thích Composer nhưng không dùng cho deployment), Composer, Node 20+, MySQL 8 (Redis và Meilisearch là tùy chọn; cấu hình mức local phù hợp). Chỉ seed database demo mới.

```bash
cp .env.example .env
composer install
php artisan key:generate
php artisan migrate --seed
php artisan db:seed --class=AdminUserSeeder
php artisan storage:link
npm ci
composer dev        # chạy song song: artisan serve + queue:listen + vite
```

### Tài khoản demo local

`AdminUserSeeder` tạo tài khoản test sau khi chạy lệnh ở trên. Đây là thông tin giả dành riêng cho máy local; không tái sử dụng trong môi trường triển khai. Admin cần thiết lập xác thực hai lớp theo luồng của ứng dụng.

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
php artisan test --exclude-group=mysql            # chạy test SQLite cô lập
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
│   │   └── Auth/         # Breeze password reset + email verification (không trùng login storefront)
│   ├── Middleware/       # 2FA, SecurityHeaders, RequestId, SetLocale, CheckTokenExpiry
│   └── Requests/         # FormRequest validation
├── Services/
│   ├── Admin/            # nghiệp vụ admin
│   ├── Users/            # nghiệp vụ storefront: Cart, Checkout, Coupon, Order, Product...
│   ├── Payment/          # PaymentService, MoMoService, VNPayService, Contract/PaymentInterface
│   ├── Shipping/         # GHNService
│   ├── Ai/               # gateway, retrieval, RAG, guardrails and provider adapters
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
                    ├─ kiểm tra lại coupon và giá tại server
                    ├─ khóa hàng tồn kho/coupon cần dùng (SELECT ... FOR UPDATE)
                    ├─ tạo Orders + OrderDetails
                    ├─ trừ tồn kho có điều kiện, ghi CouponUsage
                    └─ commit → gửi email + AdminNotification
          ──► /payment/{id} ──► PaymentService::buildPaymentGateway
                    ├─ COD           → xác nhận ngay → /order/success/{id}
                    ├─ bank_transfer → trang thông tin chuyển khoản
                    └─ momo | vnpay  → PaymentGateFactory → redirect cổng thanh toán
                                        └─ IPN → ProcessIPNJob → PaymentStateService
                                                         └─ khóa đơn, đối chiếu giao dịch/số tiền, cập nhật một lần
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
php artisan route:list                  # kiểm tra route
php artisan test --exclude-group=mysql  # SQLite tests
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

Chạy group mysql cục bộ (MySQL 8 đang chạy, database `testing` đã tạo). **Chỉ dùng DB test riêng không chứa dữ liệu thật:** `migrate:fresh` xóa toàn bộ bảng trong DB được chọn.

```bash
DB_CONNECTION=mysql DB_HOST=127.0.0.1 DB_PORT=3306 DB_DATABASE=testing \
DB_USERNAME=root DB_PASSWORD=root php artisan migrate:fresh --force
DB_CONNECTION=mysql DB_HOST=127.0.0.1 DB_PORT=3306 DB_DATABASE=testing \
DB_USERNAME=root DB_PASSWORD=root php artisan test --group=mysql
```

---

## Applied AI — architecture and safety

The AI layer is separate from the checkout/payment domain. It can answer product questions and retrieve public catalog data, but it must not decide inventory, pricing, coupon, or order state.

```mermaid
flowchart LR
    Product[Published catalog] --> Indexer[Indexer / embeddings]
    Indexer --> Store[(DB vector store)]
    Search[Customer search] --> Retriever[Retriever]
    Retriever --> Store
    Retriever --> Result[Ranked catalog results]
    Chat[Product chat] --> Guard[Scope and rate guards]
    Guard --> RAG[RAG answerer]
    RAG --> Retriever
    RAG --> Gateway[AI Gateway: PII / budget / limits]
    QA[Product-page Q&A] --> Gateway
    Gateway --> Provider[Gemini or Anthropic]
    Provider --> Output[Filtered / grounded response]
```

| Capability | Implementation & verification |
|---|---|
| Semantic search | `/search` uses optional semantic retrieval; normal search remains available when AI is disabled. |
| Product chatbot | `POST /ai/chat`, scoped to catalog information, with a no-knowledge fallback and price verification. Single-turn; no conversation memory. |
| Product Q&A | `POST /product/{slug}/ask` answers questions from published product information and approved reviews; hidden/draft products are excluded. |
| Provider abstraction | `app/Contracts/Ai/` and `app/Services/Ai/` isolate LLM, embedding, retrieval and vector-store implementations. |
| Safeguards | AI features default off; per-user limits, daily call budget, input/output filters and PII redaction reduce exposure and cost. No guarantee against every prompt injection or PII pattern. |

For local experimentation, use the separate AI flags (`AI_ENABLED`, `AI_SEMANTIC_SEARCH`, `AI_CHATBOT`, `AI_PRODUCT_QA`) and sandbox API credentials only. Build the product index and evaluate retrieval before enabling semantic search:

```bash
php artisan ai:index products
php artisan ai:ask products "phone with long battery life" --no-llm
# Configure a test evaluation set; see docs/ai/WBS.md
php artisan ai:eval products
```

Automated AI tests use fake providers/embeddings, not real paid APIs. Real-model retrieval quality, latency, cost and guardrail effectiveness still need evaluation in an approved test environment. See [AI roadmap and design notes](docs/ai/WBS.md).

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

## Verification notes & remaining work

The original audit dated 8 December 2026 reported 74 passing and 33 failing tests. That is historical, not the current status. The [26 December CI run at `07dc875`](https://github.com/trienpq123/woocommerce/actions/runs/51911078901) establishes this baseline:

| Check | Verified result |
|---|---|
| SQLite unit/feature suite | **436 passed**, 1,387 assertions |
| MySQL inventory + coupon concurrency | **2 passed**, 26 assertions |
| Frontend asset build | PASS (`npm ci`, `npm run build`) |
| Whole-repo Pint | 36 style issues; this baseline was non-blocking in CI |

**Local repair verification (1 January 2027, isolated PHP 8.2.37 environment):** 436/436 SQLite tests (1,387 assertions), 229 routes unchanged, strict PSR-4 autoload passed, Pint passed for all 579 PHP files, and `npm ci` + `npm run build` passed. Actual localhost HTTP requests returned 200 for storefront home, a synthetic blog-topic fixture, and admin login. MySQL race tests are verified by the cited CI baseline; Docker image and real providers were not exercised locally.

**Laravel 12 security upgrade verification (1 January 2027):** Laravel 12.78.0 on PHP 8.3.38, clean compiled views: **437 passing tests, 1,449 assertions**, 229 routes, Composer production audit zero known advisories, strict autoload, Pint and Vite build passed. A separate no-dev production-like SQLite demo returned 200 for eight storefront/health/assets GET paths and 403 for thirteen blocked direct PHP, admin, checkout, payment and AI requests. Docker/hosted CI and MySQL race tests still require rerun against this new dependency lock.

Routing and controller references, inventory/coupon locking, server-side pricing, after-commit side effects, and CI placement have been addressed since the initial audit. See [technical audit and resolution history](docs/board.md) for detail.

Remaining work (not represented as completed):

- Validate online payment callbacks and model quality against approved sandbox providers; automated fake-based tests do not prove live integration.
- Decide checkout shipping policy (currently fixed fee), unpaid-order expiry, refunds and COD settlement rules before changing money behavior.
- Improve real-catalog AI retrieval evaluation and choose a scalable vector backend if data volume requires it.
- Verify a clean Docker setup and browser flow; the CI run does not exercise the Compose environment.
- Continue dependency/security maintenance and resolve any outstanding credential rotation from the historical security audit.

Feature roadmap: [`tasks/29-woocommerce-features.md`](tasks/29-woocommerce-features.md).

---

## Tài liệu liên quan

- [PLATFORM_DOCS.md](PLATFORM_DOCS.md): bản đồ từng trang, controller, bảng DB
- [DOCUMENTATION.md](DOCUMENTATION.md): nguyên tắc SOLID, API sản phẩm
- [README_2FA.md](README_2FA.md): xác thực 2 lớp cho admin
- [SOURCE_ORGANIZATION_REVIEW.md](SOURCE_ORGANIZATION_REVIEW.md): đánh giá cách tổ chức source và lộ trình dọn dẹp
- [.kiro/specs/level-up-to-senior/](.kiro/specs/level-up-to-senior/): kế hoạch cải tiến kỹ thuật 12 tuần

## License

MIT
