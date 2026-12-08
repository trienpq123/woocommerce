# WooCommerce Security + High-Traffic Study Audit

Tài liệu này không cố "kể lại spec", mà đối chiếu trực tiếp với code hiện tại trong repo để bạn học theo kiểu senior: nhìn bug từ góc attacker, tester, reviewer, rồi truy ngược lại quyết định kiến trúc nào đã tạo ra bug đó.

## Cách đọc tài liệu này

- `confirmed in code`: mình đã nhìn thấy đường code cụ thể và có thể mô tả cách tái hiện hợp lý từ implementation hiện tại.
- `needs proof`: có dấu hiệu rủi ro rõ ràng, nhưng muốn kết luận production-grade thì nên chạy thêm test/integration/load test.
- `Layer`: phân loại gốc lỗi là `system design`, `code`, `SQL/data consistency`, `authz`, `race`, `traffic`.

## Nguồn code nóng cần trace trước

- `app/Http/Middleware/VerifyCsrfToken.php`
- `routes/user.php`
- `app/Http/Controllers/Users/PaymentController.php`
- `app/Services/Users/CheckoutService.php`
- `app/Services/Users/CartService.php`
- `app/Services/Users/CouponService.php`
- `app/Services/Users/ProductService.php`
- `app/Services/Payment/MoMoService.php`
- `app/Services/Payment/VNPayService.php`
- `database/migrations/2026_03_21_000002_create_coupons_table.php`
- `database/migrations/2026_03_28_025025_create_payment_transactions_table.php`

## Executive Map

| ID | Severity | Status | Nhóm | Ý chính |
| --- | --- | --- | --- | --- |
| VUL-01 | Critical | confirmed in code | Immediate exploit | CSRF bị tắt toàn site |
| VUL-02 | Critical | confirmed in code | Immediate exploit | MoMo return không verify signature nhưng vẫn confirm paid |
| VUL-03 | Critical | confirmed in code | Immediate exploit | VNPay success dùng `route {id}` làm source of truth, không đối chiếu với signed payload |
| VUL-04 | High | confirmed in code | Immediate exploit | Public `payment/fail/{id}` cho phép hủy order đang `PROCESS` bằng ID |
| VUL-05 | High | confirmed in code | Immediate exploit | Public `momo/status/{uuid}` cho phép probe trạng thái và có thể trigger state mutation |
| VUL-06 | Critical | confirmed in code | Business/data integrity | Checkout tin `total_amount` và `item['price']` từ cart/request thay vì DB |
| VUL-07 | High | confirmed in code | Business/data integrity | Coupon validation cũng tin `subtotal` và `price` phía cart/request |
| VUL-08 | High | confirmed in code | Business/data integrity | `order_number` và `vnp_TxnRef` có tính đoán được cao |
| VUL-09 | High | confirmed in code | Traffic/concurrency | Coupon usage limit không được enforce atomically |
| VUL-10 | High | confirmed in code | Traffic/concurrency | Stock check và stock decrement không khóa record, có thể oversell |
| VUL-11 | Medium | confirmed in code | Traffic/concurrency | Payment idempotency dùng check-then-create, thiếu unique constraint/lock |
| FUP-01 | Medium | needs proof | Follow-up | Coupon brute-force/rate-limit abuse |
| FUP-02 | Medium | needs proof | Follow-up | Query amplification qua payment status polling |

## Immediate Exploit Findings

### VUL-01 — Critical — CSRF Protection Tắt Toàn Site

**Status:** `confirmed in code`  
**Layer:** `code`, `authz`

**Trace nhanh**

- `app/Http/Middleware/VerifyCsrfToken.php:14-17`
- `routes/user.php:37-42`
- `routes/user.php:97-100`

**Vấn đề là gì**

Middleware CSRF đang để `protected $except = ['*']`, nghĩa là toàn bộ web routes đều bỏ qua CSRF check. Với app storefront dùng session cookie, đây là lỗi "mở cửa chính" cho attacker ép browser của victim gửi POST/PUT/DELETE ngoài ý muốn.

**Attack/Test cách tái hiện**

Manual PoC:

```html
<html>
  <body onload="document.forms[0].submit()">
    <form action="https://shop.local/cart/add" method="POST">
      <input name="product_id" value="1">
      <input name="quantity" value="10">
    </form>
  </body>
</html>
```

Quan sát:

- Victim đang login chỉ cần mở trang độc hại là cart bị thay đổi.
- Cùng pattern có thể dùng với `/checkout`, `/addresses`, `/profile/update`.

Regression test nên có:

- POST `/cart/add` không có CSRF token phải trả `419`.
- POST `/checkout` không có CSRF token phải trả `419`.
- POST `/addresses` không có CSRF token phải trả `419`.
- Chỉ các IPN/payment callback cần được exempt có chủ đích.

**Root cause thật trong code**

Đây không phải bug business logic, mà là cấu hình middleware bị mở quá rộng. Nói cách khác: security boundary bị xóa ở layer framework.

**Ảnh hưởng dưới tải cao**

Traffic không làm bug này nguy hiểm hơn về mặt kỹ thuật, nhưng làm blast radius tăng mạnh: chỉ cần phishing hoặc ad injection đủ lớn thì hàng loạt browser hợp lệ sẽ tự bắn request hợp lệ vào app.

**Các hướng fix**

- Chỉ exempt đúng callback route cần thiết, ví dụ `/payment/momo/ipn`, `/payment/vnpay/ipn`.
- Giữ toàn bộ state-changing web routes dưới CSRF protection mặc định.
- Sau khi fix, thêm feature tests để tránh ai đó "tắt tạm" rồi commit lại.

**Vì sao chọn hướng fix tốt nhất**

Fix đúng ở đây là `restore secure-by-default`, không phải vá từng controller. Nếu middleware vẫn hở, mọi endpoint mới thêm sau này lại tiếp tục hở theo.

**Checklist test để tự nhìn thấy lỗi**

- Login browser thật.
- Mở HTML độc hại.
- Nếu cart/address/order đổi trạng thái mà không cần token, bug còn sống.
- Sau fix, request tương tự phải chết ở middleware trước khi chạm controller.

### VUL-02 — Critical — MoMo Return Confirm Paid Mà Không Verify Signature

**Status:** `confirmed in code`  
**Layer:** `code`, `authz`

**Trace nhanh**

- `routes/user.php:68-70`
- `app/Http/Controllers/Users/PaymentController.php:200-263`
- `app/Services/Payment/MoMoService.php:114-135`

**Vấn đề là gì**

`momoReturn()` lấy browser redirect params, nhìn `resultCode === 0`, rồi tự tạo `PaymentTransaction` và update order sang `CONFIRM`. Nhưng flow này không hề gọi `verifySignature()`, dù service đã có hàm verify riêng.

**Attack/Test cách tái hiện**

Manual PoC:

```bash
curl -G 'https://shop.local/payment/momo/return' \
  --data-urlencode 'orderId=ORD-64f1a2b3c4d5e' \
  --data-urlencode 'resultCode=0' \
  --data-urlencode 'transId=FAKE123' \
  --data-urlencode 'requestId=FAKE_REQ' \
  --data-urlencode 'amount=1000'
```

Quan sát:

- Nếu order tồn tại, app có thể ghi transaction `paid` và update `payment_status = CONFIRM`.
- Không cần login.
- Không cần signature hợp lệ.

Regression test nên có:

- `momoReturn` với fake signature hoặc thiếu signature không được đổi DB.
- `momoReturn` với signature đúng mới được confirm.

**Root cause thật trong code**

Code path IPN và code path return bị tách đôi. `momoIpn()` có verify chữ ký, nhưng `momoReturn()` là nhánh copy logic thanh toán thành công mà bỏ mất security gate.

**Ảnh hưởng dưới tải cao**

Nếu attacker đoán hoặc thu được `order_number`, có thể script confirm hàng loạt order. Đây là loại bug rất nguy hiểm vì order vẫn trông "đúng quy trình" trong DB.

**Các hướng fix**

- `momoReturn()` phải verify signature trước mọi DB write.
- Không nên xem browser return là source of truth cuối cùng cho payment state.
- Tốt hơn nữa: browser return chỉ hiển thị kết quả, còn state chính thức chỉ update bởi IPN/query server-to-server.

**Vì sao chọn hướng fix tốt nhất**

Hướng tốt nhất là `browser redirect is not trusted state`. Redirect do client cầm. Server-to-server callback mới là nguồn trạng thái đáng tin hơn.

**Checklist test để tự nhìn thấy lỗi**

- Gọi return URL với `resultCode=0` nhưng không có signature.
- Nếu order vẫn sang paid thì bug còn sống.
- Sau fix, phải log cảnh báo và redirect lỗi, không có transaction mới.

### VUL-03 — Critical — VNPay Success Tin `route {id}` Hơn Signed Payload

**Status:** `confirmed in code`  
**Layer:** `code`, `authz`, `system design`

**Trace nhanh**

- `routes/user.php:63-65`
- `app/Http/Controllers/Users/PaymentController.php:340-412`
- `app/Services/Payment/VNPayService.php:30-55`

**Vấn đề là gì**

`success(Request $request, $id)` load order bằng `Orders::find($id)`. Khi có `vnp_ResponseCode`, controller verify chữ ký của query params nhưng không hề đối chiếu `route id` với order thật sự nằm trong `vnp_TxnRef`. Nghĩa là signed payload và target order có thể lệch nhau.

**Attack/Test cách tái hiện**

Kịch bản thực chiến:

1. Attacker tạo một order rẻ của chính mình, đi qua flow VNPay hợp lệ để có full query string đã được gateway ký.
2. Attacker thay URL từ `/payment/success/{attackerOrderId}?signed_query...` thành `/payment/success/{victimOrderId}?signed_query...`.
3. Server verify chữ ký vẫn pass, vì chữ ký không cover path param.
4. Controller update order của victim vì nó tin `route {id}`.

Manual check:

- Lưu full return URL hợp lệ từ VNPay sandbox.
- Chỉ sửa path id, giữ nguyên toàn bộ query.
- Gửi lại request và quan sát order nào bị update.

**Root cause thật trong code**

Source of truth bị split sai:

- Signed data nằm ở query params (`vnp_TxnRef`).
- Order target lại lấy từ path param `$id`.

Đây là kiểu bug senior rất hay soi: "security signature verified, nhưng verified xong lại apply vào nhầm object".

**Ảnh hưởng dưới tải cao**

Không cần high traffic để khai thác, nhưng traffic lớn làm việc detect khó hơn vì transaction/log trông vẫn là callback hợp lệ.

**Các hướng fix**

- Bỏ dùng `$id` làm key quyết định trạng thái thanh toán.
- Parse order từ `vnp_TxnRef`, rồi đối chiếu route id nếu vẫn muốn giữ route param.
- Nếu `route id !== parsed order id`, reject ngay và log security event.

**Vì sao chọn hướng fix tốt nhất**

Chữ ký chỉ có giá trị nếu object được mutate chính là object mà chữ ký đang ràng buộc. Cho nên fix tốt nhất là `bind state transition to signed identifier`, không phải chỉ "có verify hash".

**Checklist test để tự nhìn thấy lỗi**

- Dùng một signed callback/query hợp lệ.
- Thay path param thành order khác.
- Nếu order khác vẫn bị update, bug còn sống.
- Sau fix, request phải bị reject hoặc log mismatch.

### VUL-04 — High — Public `payment/fail/{id}` Cho Phép Hủy Order Theo ID

**Status:** `confirmed in code`  
**Layer:** `authz`, `code`

**Trace nhanh**

- `routes/user.php:63-65`
- `app/Http/Controllers/Users/PaymentController.php:418-430`

**Vấn đề là gì**

Endpoint fail đang public, chỉ cần `Orders::find($id)` rồi nếu payment status là `PROCESS` thì tự chuyển sang `CANCELLED`. Không auth, không ownership, không signature, không CSRF vì CSRF đã bị tắt toàn site.

**Attack/Test cách tái hiện**

```bash
curl -i 'https://shop.local/payment/fail/123'
```

Quan sát:

- Nếu order `123` đang `PROCESS`, nó có thể bị chuyển sang `CANCELLED`.

**Root cause thật trong code**

Developer xem fail page như một trang hiển thị, nhưng implementation lại có side effect ghi DB. Một view endpoint biến thành state-changing endpoint.

**Ảnh hưởng dưới tải cao**

Attacker có thể enumerate ID hàng loạt. Nếu order IDs tuần tự và checkout nhiều, đây là kiểu "business sabotage" khá rẻ tiền.

**Các hướng fix**

- Không cho fail page mutate DB nếu không có callback proof hợp lệ.
- Nếu cần hủy order, chỉ hủy trong signed callback hoặc trong flow user-authenticated có ownership check.
- Tách `display fail page` ra khỏi `change order state`.

**Vì sao chọn hướng fix tốt nhất**

Không nên sửa kiểu "thêm auth vào route fail" rồi giữ side effect đó nguyên vẹn. Bug gốc là trộn read endpoint với write side effect.

**Checklist test để tự nhìn thấy lỗi**

- Tạo order đang `PROCESS`.
- Hit `/payment/fail/{id}` từ browser ẩn danh.
- Nếu DB đổi trạng thái, bug còn sống.

### VUL-05 — High — Public `momo/status/{uuid}` Vừa Lộ Trạng Thái Vừa Có Thể Mutate DB

**Status:** `confirmed in code`  
**Layer:** `authz`, `code`, `traffic`

**Trace nhanh**

- `routes/user.php:67-70`
- `app/Http/Controllers/Users/PaymentController.php:269-335`
- `app/Services/Payment/MoMoService.php:186-217`

**Vấn đề là gì**

`momoStatus()` public hoàn toàn, nhận `uuid` hoặc `order_number`, không check owner. Nếu chưa có paid IPN, endpoint còn gọi `queryTransaction()` tới MoMo và nếu trả về success thì tự tạo transaction + update order.

**Attack/Test cách tái hiện**

Manual PoC:

```bash
curl -i 'https://shop.local/payment/momo/status/ORD-64f1a2b3c4d5e'
```

Quan sát:

- Có thể probe order nào đang `paid`, `failed`, `pending`.
- Có thể ép app gọi outbound query đến MoMo cho order đó.
- Nếu query trả success, endpoint này còn mutate DB.

**Root cause thật trong code**

Developer muốn làm polling tiện cho FE, nhưng route polling lại trở thành public state-oracle kèm side effect. Đây là vấn đề boundary design, không chỉ là thiếu middleware.

**Ảnh hưởng dưới tải cao**

- Information leak: script có thể quét status của nhiều order.
- Outbound amplification: spam polling tạo thêm call sang MoMo.
- State race: polling, IPN, return có thể cùng tranh nhau ghi transaction/order.

**Các hướng fix**

- Bắt buộc auth + ownership nếu endpoint dành cho user.
- Nếu vẫn cần public callback polling, dùng opaque signed token một lần thay vì raw order identifiers.
- Không để polling endpoint tự update paid state nếu không có idempotent guard đủ mạnh.

**Vì sao chọn hướng fix tốt nhất**

Fix tốt là `query boundary + authority boundary` rõ ràng. Polling chỉ nên đọc trạng thái của principal hiện tại, không nên là public orchestration endpoint.

**Checklist test để tự nhìn thấy lỗi**

- Gọi status endpoint khi chưa login.
- Gọi với order number của account khác.
- Spam nhiều lần và theo dõi log/outbound query.
- Nếu ẩn danh vẫn thấy trạng thái hoặc làm DB đổi trạng thái, bug còn sống.

## Business And Data Integrity Findings

### VUL-06 — Critical — Checkout Tin `total_amount` Và `item['price']` Từ Cart/Request

**Status:** `confirmed in code`  
**Layer:** `system design`, `code`, `SQL/data consistency`

**Trace nhanh**

- `app/Services/Users/CartService.php:103-124`
- `app/Services/Users/CheckoutService.php:31-76`
- `app/Services/Users/CheckoutService.php:152-176`

**Vấn đề là gì**

Cart đang lưu `price` trong Redis/session. Khi checkout:

- `discount` được validate dựa trên `total_amount` và `item['price']` từ input/cart.
- `order.total` và `order.sub_total` cũng lấy từ `data['total_amount']`.
- `validateCartItems()` chỉ check product tồn tại và stock, không overwrite price bằng DB price.

Nghĩa là `price` và `subtotal` không còn là server-controlled truth.

**Attack/Test cách tái hiện**

Manual PoC:

1. Add sản phẩm bình thường.
2. Sửa Redis key `cart:user:{id}` hoặc session payload để `price = 1`.
3. Submit checkout với `total_amount` khớp payload đã sửa.

Quan sát:

- Order item có thể dùng `item['price']` từ cart.
- `sub_total` và `total` của order đang phụ thuộc mạnh vào dữ liệu đầu vào.

**Root cause thật trong code**

Sai lầm ở đây là sai lầm thiết kế: cart cache bị đối xử như nguồn sự thật tài chính. Cache/session chỉ nên giữ `product_id`, `variant_id`, `quantity`, không nên quyết định giá thanh toán cuối cùng.

**Ảnh hưởng dưới tải cao**

Khi giá sản phẩm thay đổi liên tục hoặc Redis/session có vấn đề, hệ thống sẽ tạo ra order total sai mà không cần attacker mạnh. Đây là lỗi vừa security vừa consistency.

**Các hướng fix**

- Checkout phải re-read price từ DB ngay trước khi tính order total.
- `validateCartItems()` nên trả về normalized item gồm `db_price`, `variant`, `product`.
- `total_amount` từ client chỉ dùng để detect UX mismatch, không dùng làm nguồn tính toán cuối.

**Vì sao chọn hướng fix tốt nhất**

Fix tốt nhất là `server-side source of truth`. Mọi fix kiểu sanitize payload hoặc “ẩn field price ở FE” đều không đủ, vì dữ liệu bẩn đã vào đến server boundary rồi.

**Checklist test để tự nhìn thấy lỗi**

- Ghi đè `price` trong cart storage.
- Checkout.
- So sánh `orders.total`, `orders.sub_total`, `order_details.price` với DB price thật.
- Sau fix, các field đó phải luôn khớp DB.

### VUL-07 — High — Coupon Validation Cũng Tin `subtotal` Và `cart price` Từ Input

**Status:** `confirmed in code`  
**Layer:** `system design`, `code`

**Trace nhanh**

- `app/Http/Controllers/Ajax/CouponController.php:20-47`
- `app/Services/Users/CouponService.php:13-51`
- `app/Services/Users/CheckoutService.php:31-49`

**Vấn đề là gì**

`CouponController::apply()` lấy `subtotal` từ request input và `price` từ cart storage để validate coupon. `CheckoutService` lặp lại pattern tương tự khi revalidate coupon. Nếu cart price bị sửa xuống hoặc subtotal bị submit khống, coupon logic bị lệch theo.

**Attack/Test cách tái hiện**

Manual PoC:

```bash
curl -X POST 'https://shop.local/ajax/coupon/apply' \
  -d 'code=SALE50' \
  -d 'subtotal=999999999'
```

Kết hợp với cart price tampering:

- Giảm `price` để thay đổi `applicableSubtotal`.
- Tăng `subtotal` giả để vượt `min_order_amount`.

**Root cause thật trong code**

Coupon engine đang tính toán trên dữ liệu presentation-layer thay vì order-calculation-layer. Đây là bug rất hay gặp khi team muốn làm UX coupon nhanh.

**Ảnh hưởng dưới tải cao**

Không chỉ là abuse security. Khi promotion nhiều và price thay đổi nhanh, user hợp lệ cũng có thể thấy coupon apply một kiểu, checkout tính kiểu khác.

**Các hướng fix**

- Server tự tính subtotal từ normalized cart DB-backed.
- `subtotal` từ request nên bỏ khỏi trust boundary.
- Revalidate coupon trong cùng transaction của checkout sau khi đã normalize giá/stock.

**Vì sao chọn hướng fix tốt nhất**

Coupon chỉ là hàm tính trên dữ liệu order thật. Cho nên fix đúng là rút nó gần hơn với order transaction, không phải tăng validation string hay regex ở controller.

**Checklist test để tự nhìn thấy lỗi**

- Gửi `subtotal` khống.
- Apply coupon với cart đã bị chỉnh giá.
- Nếu coupon hợp lệ trên dữ liệu giả, bug còn sống.

### VUL-08 — High — `order_number` Và `vnp_TxnRef` Có Tính Đoán Được Cao

**Status:** `confirmed in code`  
**Layer:** `code`, `system design`

**Trace nhanh**

- `app/Services/Users/CheckoutService.php:61-76`
- `app/Services/Payment/VNPayService.php:30-45`

**Vấn đề là gì**

- `order_number` dùng `ORD-` + `uniqid()`.
- `vnp_TxnRef` dùng `HSN-YYYYMMDD-{order_id_padded}`.

Một cái có entropy thấp và phụ thuộc thời gian, một cái gần như public mapping trực tiếp từ sequential DB id.

**Attack/Test cách tái hiện**

Manual observation:

- Tạo liên tiếp nhiều order, so pattern.
- Với VNPay, nhìn `vnp_TxnRef` là suy ra `order_id`.

Đây không phải lúc nào cũng thành exploit một mình, nhưng nó làm các bug khác mạnh hơn:

- `payment/fail/{id}` dễ enumerate hơn.
- `momo/status/{uuid}` dễ thử hơn nếu order numbers bị lộ đâu đó.

**Root cause thật trong code**

Team đang dùng order identifiers vừa cho internal correlation vừa cho external exposure, nhưng không tách mục tiêu `human readable`, `traceable`, và `unguessable`.

**Ảnh hưởng dưới tải cao**

Khi số order lớn, enumeration và correlation dễ tự động hóa hơn rất nhiều.

**Các hướng fix**

- Dùng random cryptographic identifier cho external-facing payment/order references.
- Nếu cần mã đẹp cho CSKH, tách mã hiển thị khỏi mã security-sensitive.
- Với VNPay, payload nên chứa opaque external token map về order nội bộ.

**Vì sao chọn hướng fix tốt nhất**

Identifier design là một phần của security design. Không thể sửa tận gốc bằng cách "che UI" nếu backend vẫn expose object references đoán được.

**Checklist test để tự nhìn thấy lỗi**

- Tạo 10 order liên tiếp.
- So sánh khả năng suy đoán order kế tiếp.
- Nếu nhìn pattern là đoán được, coi như bug còn hiện hữu.

## Traffic And Concurrency Findings

### VUL-09 — High — Coupon Usage Limit Không Được Enforce Atomically

**Status:** `confirmed in code`  
**Layer:** `race`, `SQL/data consistency`, `traffic`

**Trace nhanh**

- `app/Services/Users/CouponService.php:13-23`
- `app/Services/Users/CouponService.php:54-63`
- `database/migrations/2026_03_21_000002_create_coupons_table.php:29-35`

**Vấn đề là gì**

Flow hiện tại:

1. `validate()` đọc coupon và check `used_count >= usage_limit`.
2. Checkout tiếp tục làm việc khác.
3. Sau cùng `recordUsage()` mới insert `coupon_usages` và `increment('used_count')`.

Không có `lockForUpdate`, không có unique constraint để chặn double consume.

**Attack/Test cách tái hiện**

High-traffic simulation:

1. Tạo coupon `usage_limit = 1`.
2. Bắn 10 checkout đồng thời dùng cùng coupon.
3. Quan sát `used_count` và số order thành công.

Kết quả mong đợi trước fix:

- Nhiều request có thể cùng nhìn thấy coupon "còn 1 slot".

**Root cause thật trong code**

Đây là classic TOCTOU: check ở thời điểm A, use ở thời điểm B, nhưng không khóa trạng thái ở giữa.

**Ảnh hưởng dưới tải cao**

Under concurrency đây là bug business rất thật: khuyến mãi giới hạn 1 lần nhưng bị xài vượt quota.

**Các hướng fix**

- Revalidate coupon trong transaction checkout.
- Khóa row coupon bằng `SELECT ... FOR UPDATE` hoặc equivalent Eloquent pattern.
- Cân nhắc unique/index constraint ở `coupon_usages` tùy rule business.

**Vì sao chọn hướng fix tốt nhất**

Đây không phải bug mà `if` statement giải quyết được. Race condition cần `atomicity`, không phải thêm nhiều `validate()` hơn.

**Checklist test để tự nhìn thấy lỗi**

- Chạy concurrent checkout.
- So `usage_limit`, `used_count`, số order thành công.
- Sau fix, số success không được vượt giới hạn.

### VUL-10 — High — Stock Validation Và Stock Decrement Không Khóa Record

**Status:** `confirmed in code`  
**Layer:** `race`, `SQL/data consistency`, `traffic`

**Trace nhanh**

- `app/Services/Users/CheckoutService.php:98-106`
- `app/Services/Users/ProductService.php:100-158`

**Vấn đề là gì**

Flow hiện tại:

1. `validatePurchase()` đọc tồn kho hiện tại.
2. Sau đó order được tạo.
3. Cuối transaction mới `decrementStock()`.

Không có row lock tại thời điểm validate stock. Hai request đồng thời có thể cùng thấy stock còn 1 rồi cùng đi qua.

**Attack/Test cách tái hiện**

High-traffic simulation:

1. Tạo sản phẩm stock = 1.
2. Bắn 2 hoặc 10 checkout đồng thời, quantity = 1.
3. So số order thành công với stock ban đầu.

**Root cause thật trong code**

Validation đang là optimistic read, còn write là update sau. Không có invariant database-level nào đảm bảo "stock không âm" hoặc "một request thắng, request kia thua".

**Ảnh hưởng dưới tải cao**

Đây là loại bug chỉ cần flash sale nhỏ là lòi ra ngay: oversell, stock âm, hoặc order được tạo nhưng fulfillment không thể đáp ứng.

**Các hướng fix**

- Lock row stock trong transaction checkout.
- Hoặc dùng atomic update kiểu `where stock >= quantity` rồi check affected rows.
- Với variant stock cũng cần cùng mức atomicity, không chỉ stock cha.

**Vì sao chọn hướng fix tốt nhất**

Inventory là shared mutable state. Shared mutable state dưới concurrency mà không atomic thì sớm muộn cũng vỡ.

**Checklist test để tự nhìn thấy lỗi**

- Stock = 1.
- Concurrent checkout 2+ request.
- Nếu có hơn 1 order success, bug còn sống.

### VUL-11 — Medium — Payment Idempotency Là Check-Then-Create, Thiếu DB Guard

**Status:** `confirmed in code`  
**Layer:** `race`, `traffic`, `SQL/data consistency`

**Trace nhanh**

- `app/Http/Controllers/Users/PaymentController.php:147-159`
- `app/Http/Controllers/Users/PaymentController.php:214-237`
- `app/Services/Payment/MoMoService.php:147-184`
- `app/Services/Payment/VNPayService.php:90-125`
- `database/migrations/2026_03_28_025025_create_payment_transactions_table.php:47-49`

**Vấn đề là gì**

Idempotency hiện tại chủ yếu là:

- `exists()` xem đã có paid transaction chưa.
- Nếu chưa thì `PaymentTransaction::create(...)`.

Nhưng không có unique constraint trên `gateway_transaction_id`, `request_id`, hay composite business key. Dưới race, hai worker/request đều có thể thấy "chưa có" rồi cùng insert.

**Attack/Test cách tái hiện**

High-traffic simulation:

1. Gửi cùng một IPN/callback payload nhiều lần gần như đồng thời.
2. Hoặc để `momoReturn`, `momoStatus`, và IPN cùng xử lý cùng một order.
3. Theo dõi số `payment_transactions` được tạo.

**Root cause thật trong code**

Idempotency đang ở application layer nhưng không được DB layer chống lưng. Đây là kiểu bug "trông có exists check nên tưởng an toàn".

**Ảnh hưởng dưới tải cao**

- Duplicate transaction rows.
- Log/payment history bẩn.
- Khó audit.
- Có thể kéo theo multiple state transitions hoặc confusing reconciliation.

**Các hướng fix**

- Đặt unique constraint phù hợp cho transaction identity.
- Dùng upsert hoặc insert-on-conflict cho payment transaction writes.
- Với queue jobs, cân nhắc unique job key hoặc lock theo order/payment reference.

**Vì sao chọn hướng fix tốt nhất**

Idempotency đáng tin phải có `database-enforced uniqueness` hoặc lock. `exists()` một mình không phải concurrency control.

**Checklist test để tự nhìn thấy lỗi**

- Replay cùng callback nhiều lần.
- Gọi đồng thời return + status + IPN.
- Nếu có nhiều row đại diện cùng một payment event, bug còn sống.

## Follow-Up Investigations

### FUP-01 — Medium — Coupon Brute Force Và Abuse Chưa Thấy Rate Limit Rõ Ràng

**Status:** `needs proof`  
**Layer:** `traffic`, `authz`

**Trace nhanh**

- `routes/user.php:81-87`
- `app/Http/Controllers/Ajax/CouponController.php:17-47`

**Vì sao mới ở mức needs proof**

Route `ajax/coupon/apply` đang public và chưa thấy throttle ở route/controller. Đây là tín hiệu xấu, nhưng mức độ impact thực tế còn tùy:

- app có global rate limiter ở nơi khác hay không,
- mã coupon có entropy đủ cao không,
- log/monitoring có detect abuse không.

**Cách tái hiện nên làm**

- Dùng một wordlist coupon codes.
- Bắn nhiều request/phút từ cùng IP và từ nhiều IP.
- Đo xem app có `429`, block, hay cứ trả business response bình thường.

**Hướng fix thiên về senior mindset**

- Throttle theo IP và theo session/user.
- Track failed coupon attempts.
- Nếu coupon có giá trị cao, cân nhắc thêm cooldown hoặc risk signals.

### FUP-02 — Medium — Payment Status Polling Có Dấu Hiệu Query Amplification

**Status:** `needs proof`  
**Layer:** `traffic`, `system design`

**Trace nhanh**

- `app/Http/Controllers/Users/PaymentController.php:298-334`
- `app/Services/Payment/MoMoService.php:189-217`

**Vì sao mới ở mức needs proof**

`momoStatus()` có thể gọi server-to-server query khi chưa có IPN. Rủi ro amplification là có thật về mặt code path, nhưng muốn kết luận mức độ nghiêm trọng cần biết:

- FE poll bao nhiêu lần/giây,
- có cache/debounce ngoài controller không,
- gateway có rate-limit phản hồi ra sao.

**Cách tái hiện nên làm**

- Mô phỏng 100-1000 request polling cho cùng một order.
- Đếm outbound requests sang MoMo và thời gian phản hồi.
- Theo dõi log lỗi gateway timeout.

**Hướng fix thiên về senior mindset**

- Cache trạng thái pending trong thời gian ngắn.
- Poll token/session-bound thay vì public identifier.
- Tách read polling khỏi write side effect.

## Test Matrix Gợi Ý

| Loại test | Mục tiêu |
| --- | --- |
| Feature test | Chứng minh request không hợp lệ không còn mutate DB |
| Integration test | Chứng minh payment callback/coupon/checkout đi qua đúng boundaries |
| Concurrency test | Chứng minh coupon/stock/payment không vỡ dưới request đồng thời |
| Security regression | Giữ các bug exploit cũ không quay lại |

### Security regression nên ưu tiên viết trước

- `CsrfProtectionTest`
- `MomoReturnSignatureTest`
- `VnpayReturnBindsSignedOrderTest`
- `PaymentFailAuthorizationTest`
- `MomoStatusOwnershipTest`

### Data integrity regression nên viết tiếp theo

- `CheckoutUsesDbPriceTest`
- `CouponValidationUsesServerSubtotalTest`
- `OrderNumberEntropyTest`

### Traffic/concurrency test nên có cuối cùng

- `CouponUsageLimitConcurrencyTest`
- `InventoryOversellConcurrencyTest`
- `PaymentIdempotencyReplayTest`

## Kết Luận Học Senior Từ Những Lỗi Này

Pattern lặp lại nhiều nhất trong code hiện tại không phải là "viết thiếu if", mà là 5 sai lầm tư duy:

1. Tin dữ liệu presentation-layer như thể nó là source of truth backend.
2. Trộn read endpoint với write side effect.
3. Verify chữ ký nhưng mutate sai object hoặc mutate ở nhánh không verify.
4. Dùng `exists()` như thể đó là concurrency control.
5. Expose object reference/public status flow quá rộng so với principal thực sự được phép xem hoặc đổi trạng thái.

Nếu bạn muốn up level lên senior, hãy học cách luôn tự hỏi 4 câu khi review flow giống thế này:

1. Dữ liệu nào là authoritative, dữ liệu nào chỉ là hint từ client/cache?
2. Endpoint này đang đọc hay đang ghi? Nếu ghi, ai có quyền?
3. Callback/signature này đang bind vào đúng object chưa?
4. Dưới 2 request đồng thời, điều gì bảo vệ invariant ở DB?
