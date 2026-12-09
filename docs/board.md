# Bảng task: Audit 2026-12-08

Nguồn: 4 báo cáo audit (security SEC-xx, ba FEAT-xx, tester TEST/COV-xx, architect ARCH-xx). Các mục trùng nhau đã gộp lại. Mã gốc ghi trong ngoặc để tra ngược.

Trạng thái: `todo` → `doing` → `review` → `done` | `blocked`. Base branch: `main-2`.

## Đợt 0: Việc của người dùng (agent không làm thay được)

| ID | Việc | Ghi chú |
|---|---|---|
| U1 | Đổi mật khẩu SMTP và tạo lại key reCAPTCHA đã lộ trong `.env.testing` (SEC-15) | Agent devops (T05) sẽ thay giá trị trong file bằng giá trị giả. Xóa khỏi lịch sử git cần bạn duyệt riêng |
| U2 | Trả lời các câu hỏi nghiệp vụ ở cuối file | Chặn đợt 3 |

## Đợt 1: Chạy song song ngay (các task không sửa chung file)

| ID | Việc | Vai trò / model | Worktree · Branch | Phạm vi file (độc quyền) | Trạng thái |
|---|---|---|---|---|---|
| **T01** ✅ | **Routing & controller hỏng**: sửa namespace 5 controller + xóa `Admin/CartController` (ARCH-13, FEAT-01); bỏ tham số `$locale` thừa ở 12 action admin (ARCH-14); gỡ route trùng giữa Breeze và storefront, giữ storefront làm chuẩn và giữ Breeze reset password (ARCH-15, ARCH-17 phần route, TEST-03/04, SEC-22); áp dụng đúng `security-headers` (SEC-23); xóa `dd()` (FEAT-07); xóa `routes/index.php` | backend · opus | `wt-backend` · `agent/backend/fix-routing` | `routes/{web,user,admin,auth,ajax}.php`, `routes/index.php`, `app/Http/Controllers/Admin/**` (trừ TwoFactor, LoginController), `app/Http/Controllers/Auth/**`, `bootstrap/app.php` | done |
| **T02** ✅ | **Bảo mật admin & auth**: guard admin phải kiểm tra role (SEC-02); route 2FA bắt buộc qua `2fa`, disable/regenerate cần OTP và mật khẩu, không trả lại secret (SEC-03); recovery code so sánh strict + throttle + guard admin (SEC-04); bắt buộc 2FA + throttle verify (SEC-09); xóa log mật khẩu (SEC-14); ẩn cột 2FA trong `User`, giới hạn `/api/user` (SEC-08); throttle login storefront và dùng thông báo lỗi chung (SEC-16); chặn open redirect (SEC-21) | backend · opus | `wt-backend-auth` · `agent/backend/harden-auth` | `routes/2fa.php`, `routes/api.php`, `app/Http/Controllers/Admin/{TwoFactorAuthenticationController,LoginController}.php`, `app/Http/Requests/Admin/LoginRequest.php`, `app/Http/Middleware/**`, `app/Models/{User,Admin}.php`, `app/Http/Controllers/Users/Auth/**`, `config/{auth,sanctum}.php` | done |
| **T03** ✅ | **Tiền & tồn kho**: coupon so sánh enum (ARCH-01, TEST-01); `subtotal_min` → `min_order_amount` (TEST-06); khóa dòng tồn kho + decrement có điều kiện (ARCH-02, SEC-11); tính lại giá ở server (ARCH-07, SEC-20); khóa coupon + increment có điều kiện (ARCH-04, SEC-12); gửi mail sau commit, bỏ mail COD trùng (ARCH-08); IDOR ở order/invoice (SEC-05, TEST-02, ARCH-18 phần repository) | backend · opus | `wt-backend-money` · `agent/backend/money-integrity` | `app/Services/Users/{Checkout,Product,Coupon,Cart,Order}Service.php`, `app/Services/Admin/CouponService.php`, `app/Models/Coupon.php`, `app/Repositories/Users/**`, `app/Http/Controllers/Users/{Checkout,Order,Invoice}Controller.php`, `app/Notifications/OrderConfirmation.php`, `app/Services/Payment/PaymentService.php` (chỉ phần mail COD) | done |
| **T04** ✅ | **Test**: sửa test lỗi thời và lỗi môi trường (TEST-05..09, `RefreshDatabase`, `HeaderSecure.php`); state cho `CouponFactory`; viết test theo tiêu chí nghiệm thu cho T03 (COV-01, 06, 07, 08, 09, 11). Được phép đỏ cho tới khi T03 được merge | tester · sonnet | `wt-tester` · `agent/tester/audit-coverage` | `tests/**`, `database/factories/**`, `phpunit.xml` | done |
| **T05** ✅ | **Hạ tầng**: CI đặt trong `.github/workflows/ci.yml` (ARCH-19); thay secret trong `.env.testing` bằng giá trị giả (SEC-15); `.env.example` đặt `APP_DEBUG=false`, `LOG_LEVEL` an toàn; nginx chặn thực thi SVG trong `/storage` (SEC-13 phía server); `orca.yaml` cấp `vendor` riêng cho từng worktree (ARCH-20); xóa `.github/ci.yml` cũ | devops · sonnet | `wt-devops` · `agent/devops/ci-and-secrets` | `.github/**`, `.env.testing`, `.env.example`, `docker/**`, `orca.yaml`, `.worktreeinclude` | done |
| **T06** ✅ | **Frontend nhanh**: route `payment.test.success` không tồn tại trong `momo-qr` (FEAT-06); xóa giá trị prefill email/password ở form login (FEAT-10); sửa link "Quên mật khẩu" (FEAT-11, chỉ phần link, trỏ tới `password.request`); xóa thư mục rác `topics 13-13-14-620`, `menus 22-19-48-689` (ARCH-18) | frontend · sonnet | `wt-frontend` · `agent/frontend/quick-fixes` | `resources/views/**`, `app/View/Components/**` | done |

## Kết quả đợt 1 (branch `integration/wave-1`)

- Đã merge T01, T06, T02, T05, T04, T03 vào `integration/wave-1`; không có xung đột.
- `route:list` chạy được (236 route). Test: 38 fail / 69 pass → **5 fail / 1 skip / 213 pass**. 5 test còn lại là test thanh toán, chờ T10.
- Chưa kiểm chứng: race condition đồng thời trên MySQL thật, CSP trên trình duyệt, nginx, CI trên GitHub.

## Kết quả đợt 2 (đã merge vào `integration/wave-1`)

- ✅ T10 (gồm phần hủy đơn của T11), T12, T13, T14, T15, T17, T18.
- Test SQLite: **305 pass, 0 fail**, exit 0. Race test kho + coupon: 2 pass trên MariaDB 12; `migrate:fresh` và rollback 6 bước chạy được.
- Lỗi tích hợp đã sửa: admin hủy đơn không hoàn kho; `PaymentServiceTest` sai tên class nên chưa từng chạy.
- Chưa kiểm chứng: MySQL 8, trình duyệt, nginx, CI trên GitHub.
- ✅ T16 security review (phạm vi hẹp): không có P0; 7 P1 đã sửa, trừ quy tắc COD (Q8). 311 test pass, ổn định qua 6 lần chạy.
- Cần thử trên sandbox: VNPay ký chuỗi bằng `PHP_QUERY_RFC3986` (có từ code gốc), có thể lệch với mẫu của VNPay.
- Còn lại: job tự hủy đơn quá hạn (phần còn lại của T11, chờ Q3), view sửa đơn admin và ẩn sidebar theo quyền (frontend).

## Đợt 2: Base `integration/wave-1`

| ID | Việc | Vai trò | Phụ thuộc |
|---|---|---|---|
| T10 | **Gom trạng thái thanh toán về một chỗ**: `PaymentStateService` dùng transaction + lock; return URL chỉ hiển thị, không ghi trạng thái; đối chiếu `TxnRef`, số tiền và chủ đơn (SEC-01, SEC-06, SEC-07, SEC-17, SEC-18, ARCH-05, FEAT-23); IPN VNPay nhận GET, success/fail không yêu cầu auth (FEAT-09); sửa cột `uuid` ở `momoStatus` (ARCH-16); dừng lại nếu secret rỗng, bỏ secret hardcode (SEC-19) | backend (opus) + tester + security review | T01, T03 |
| T11 | **Hủy đơn idempotent**: hoàn kho + hoàn coupon (ARCH-06, FEAT-02); job tự hủy đơn quá hạn chưa thanh toán (FEAT-15) | backend + tester | T10, câu hỏi Q3 |
| T12 | **Migration ràng buộc**: `order_number` unique, unique cho `gateway_transaction_id`, unique cho `coupon_usages`, FK của `order_details` không được cascade (ARCH-11, ARCH-03) | backend | T03 |
| T13 | **Phân quyền admin bằng Spatie** `permission:` cho từng resource (SEC-10) | backend + security | T01, T02 |
| T14 | **Upload review** chỉ nhận ảnh raster (SEC-13); sanitize HTML cho mô tả sản phẩm và bài viết (SEC-25); SSRF crawler: allowlist host (SEC-24) | backend + frontend | T01 |
| T15 | **Admin sửa đơn**: chỉ cho sửa trạng thái/địa chỉ/ghi chú, sửa lỗi `delete` (ARCH-10, FEAT-18 whitelist cho export) | backend + tester | T01 |
| T16 | **Security review** toàn bộ thay đổi của đợt 1 | security (opus) | T01, T02, T03 |
| T17 | **Frontend đợt 2**: so sánh enum ở view coupon admin (`->value`); checkout JS hiển thị tổng và ship theo server; toastr dùng https/cdnjs và bỏ `cdn.bootcss.com` khỏi CSP; nút POST tạo lại recovery code | frontend | T02, T03 |
| T18 | **Test trên MySQL**: job CI có MySQL chạy group `mysql`, viết test race thật cho kho và coupon; `UserFactory` mặc định role CUSTOMER | devops + tester | T03 |

## Đợt 3: Cần người dùng quyết định trước

| ID | Việc | Câu hỏi |
|---|---|---|
| T20 | State machine đơn hàng / thanh toán + thống nhất kiểu tiền (ARCH-09, ARCH-12, FEAT-13) | Q1, Q5 |
| T21 | Khách tự hủy đơn (FEAT-05) | Q1 |
| T22 | Hoàn tiền (FEAT-14) | Q2 |
| T23 | Phí ship qua GHN (FEAT-08) | Q4 |
| T24 | Email theo từng trạng thái qua queue (FEAT-16) | — |
| T25 | Form liên hệ, CRUD khách hàng trong admin, lọc review (FEAT-12, 17, 19) | Q6 |
| T26 | Tính năng mới trong task 29: wishlist, flash sale, so sánh, tích điểm (FEAT-20, 21) | Q7 |

## Câu hỏi cho người dùng

- **Q1.** Khách được tự hủy đơn ở trạng thái nào? Có phí hủy không?
- **Q2.** Hoàn tiền làm tự động qua API MoMo/VNPay, hay chuyển khoản thủ công rồi admin đánh dấu?
- **Q3.** Đơn online chưa thanh toán được giữ kho bao lâu (đề xuất 30 phút)? Chuyển khoản ngân hàng được giữ bao lâu?
- **Q4.** Phí ship lấy thật từ GHN, theo bảng phí theo vùng, hay cố định 30.000đ (miễn phí từ mức X)?
- **Q5.** Đồng ý tách `OrderStatus` (pending/confirmed/shipping/completed/cancelled) và `PaymentStatus` (pending/paid/failed/refunded) không?
- **Q6.** Review chỉ dành cho người đã mua (đơn hoàn tất)? Có cần duyệt trước khi hiển thị không?
- **Q7.** Sau khi hoàn thiện lõi, ưu tiên tính năng nào trong task 29?
- **Q8.** Đơn COD hiện được đánh dấu "đã thanh toán" ngay khi đặt, nên admin không hủy/hoàn kho được và doanh thu tính cả tiền chưa thu. Đổi thành "chờ thu tiền" cho tới khi giao xong?
