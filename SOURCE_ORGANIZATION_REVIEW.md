# Gop y to chuc source `woocommerce`

Ngay review: 2026-06-21

Pham vi: review nhanh theo tinh trang thu muc `woocommerce/` hien tai, tap trung vao cach to chuc source, ranh gioi module, tai lieu hoc tap, va kha nang maintain ve sau. Day khong phai code review chi tiet tung bug.

## Ket luan ngan

Source hien tai co gia tri de hoc va thuc chien vi no gom nhieu bai toan that: admin, storefront, cart, checkout, payment, invoice, coupon, shipping, import/export, 2FA, social auth, testing. Tuy nhien cach to chuc dang bi tron 3 vai tro vao cung mot noi:

1. Ung dung Laravel dang chay.
2. Tai lieu hoc tap / roadmap / lab.
3. File tam, file debug, artifact local, ban copy source, screenshot, dependency da install.

Neu tiep tuc phat trien theo trang thai nay, rui ro lon nhat khong phai la "code chua hay", ma la kho phan biet dau la source of truth. Khi debug, deploy, viet test, hoac on-board lai sau vai thang, ban se ton nhieu thoi gian de hoi: file nao dang dung, route nao that, service nao la chuan, tai lieu nao nen doc.

Huong nen lam: giu `woocommerce/` la app Laravel sach; dua learning material thanh tang rieng; xoa hoac ignore artifact local; chuan hoa boundary theo domain nhu product, cart, checkout, payment, order, coupon.

## Diem tot nen giu

- App da co nhieu domain thuc te: product, category, cart, checkout, payment, order, invoice, coupon, promotion, review, shipping, admin, user.
- Da bat dau tach `Controllers`, `Requests`, `Services`, `Repositories`, `Enums`, `Jobs`, `Mail`, `Exports`, `Imports`, `Notifications`.
- Payment da co huong dung: `PaymentService`, `PaymentInterface`, `MoMoService`, `VNPayService`, callback/IPN, transaction.
- Co test cho mot so service quan trong: checkout, coupon, payment, MoMo.
- `senior-handbook/labs/woocommerce/tasks/README.md` da dinh vi dung hon: task la lab/case study, khong phai roadmap chinh.
- Ben ngoai `woocommerce/` da co `senior-handbook/`, `senior-handbook/labs/woocommerce/tasks/` va `roadmaps/`, day la huong to chuc dung cho learning system.

## Van de lon can sua truoc

### 1. `woocommerce/` khong nen bi tron app source voi learning docs

Trang thai sau khi don: `senior-handbook/labs/woocommerce/tasks/` da la kho bai hoc/lab rieng, con `woocommerce/` nen giu vai tro Laravel app. Day la huong dung; viec con lai la giu ranh gioi nay on dinh de app root khong bi "day" len boi tai lieu hoc tap hoac file tam.

Nen lam:

- Giu `woocommerce/` chi la Laravel application.
- Giu lab o `senior-handbook/labs/woocommerce/tasks/`.
- Trong `senior-handbook/README.md` hoac `roadmaps/roadmaps.md`, link ve lab tuong ung.
- Neu van muon de gan source de tien doi chieu, tao `docs/labs/` thay vi `tasks/`, va noi ro day khong phai runtime code.

Muc tieu: khi vao `woocommerce/`, mot developer phai thay day la source app, khong phai vua app vua sach hoc.

### 2. Nhieu artifact local dang nam trong app root

Dang thay cac file/thu muc nhu:

- `.DS_Store`
- `cookies.txt`
- `temp.js`
- `test.html`
- `exit`
- `homepage*.png`
- `refresh.png`
- `screenshots/*.png`
- `storage/debugbar/*.json`
- `node_modules/`
- `vendor/`
- `laravel-docker 16-24-51-974/src`

Mot so muc nhu `vendor/` va `node_modules/` da co trong `.gitignore`, nhung van ton tai trong working tree. Neu cac file nay bi commit nham hoac de lan trong review, source se rat kho doc.

Nen lam:

- Dam bao cac muc local/artifact khong bi track trong git.
- Them cac pattern neu chua co:

```gitignore
.DS_Store
/screenshots/
/*.png
/cookies.txt
/temp.js
/test.html
/exit
/storage/debugbar/
/laravel-docker*/
```

- Neu can giu screenshot cho tai lieu, dua vao `docs/assets/` va dat ten co y nghia, vi du `docs/assets/login-page-after-2fa.png`.
- Xoa ban copy `laravel-docker 16-24-51-974/src` khoi app root neu khong con dung. Neu day la reference, nen dua ra ngoai repo hoac note link trong docs.

### 3. README van la README mac dinh cua Laravel

`woocommerce/README.md` hien van la README skeleton cua Laravel. Voi project hoc thuc chien, README nen la ban do cua chinh source nay.

Nen viet lai README theo format:

- Project nay la gi.
- Stack: Laravel 11, PHP 8.2, Sanctum, Scout/Meilisearch, Redis/Predis, Spatie Permission, Media Library, DomPDF, Excel, Google2FA.
- Cac module chinh: Admin, Storefront, Cart, Checkout, Payment, Invoice, Coupon, Shipping, Product/Catalog.
- Cach setup local bang Docker hoac PHP host.
- Cach chay migrate/seed.
- Cach chay test.
- Cach chay queue.
- Payment callback/IPN can cau hinh env nao.
- Tai lieu lien quan: link sang handbook/lab.

Muc tieu: sau 6 thang quay lai, chi can doc README la dung source duoc.

### 4. Route production dang lan voi route test/debug

Trong `routes/user.php` co cac route nhu:

- `/test-login`
- `/test-cart`
- `/test-checkout`

Day la route tien de debug, nhung neu nam trong web route production thi rat nguy hiem. No co the tao order gia, login user test, hoac expose hanh vi noi bo.

Nen lam:

- Dua route test vao file rieng, vi du `routes/dev.php`.
- Chi load khi `app()->environment(['local', 'testing'])`.
- Hoac xoa han va thay bang Feature test / Seeder / Artisan command.

Vi du huong chuan:

```php
if (app()->environment(['local', 'testing'])) {
    require __DIR__.'/dev.php';
}
```

### 5. Co dau hieu duplicate / file rac trong controller

Dang thay cac file dang nghi:

- `BaseControlsler.php` co ve sai ten.
- `CartController.php 14-32-02-703.php` la file copy/tam.
- `Ajax/MenuController::resource.php` ten file khong binh thuong.
- `.DS_Store` trong nhieu thu muc app.

Nen lam:

- Kiem tra file nao dang duoc route/import thuc su.
- Neu khong dung, xoa khoi source.
- Neu dang dung, doi ten lai dung convention PSR-4.
- Chay `composer dump-autoload` va test sau khi don.

Day la viec nen lam truoc khi refactor logic, vi duplicate file lam IDE/autoload va nguoi doc bi nhieu.

## Gop y ve kien truc Laravel

### 1. Tach module theo domain ro hon

Hien tai dang tach theo layer:

```text
app/Http/Controllers/Admin
app/Http/Controllers/Users
app/Services/Admin
app/Services/Users
app/Repositories
app/Models
```

Cach nay dung o muc dau, nhung khi domain lon, developer phai nhay qua nhieu thu muc de theo mot flow. Vi du checkout co controller, request, service, repository, model, view, payment, coupon, shipping nam rai rac.

Khong can doi sang modular architecture ngay. Nen di tung buoc:

- Giu Laravel convention hien tai.
- Dat rule moi: moi feature quan trong phai co flow doc trong docs.
- Gom naming theo domain nhat quan:
  - `Users/CheckoutController`
  - `Users/CheckoutService`
  - `Users/CheckoutRequest`
  - `CheckoutServiceTest`
- Voi domain phuc tap nhu payment, co the tach subfolder rieng:

```text
app/Services/Payment/
app/Http/Requests/Users/Payments/
app/Jobs/ProcessIPNJob.php
app/Models/PaymentTransaction.php
```

Payment dang di dung huong; nen lay no lam mau cho cac flow khac.

### 2. Dung Repository co chon loc, khong can ap dung may moc

Source co rat nhieu repository/interface. Repository pattern co ich khi:

- Query lap lai o nhieu noi.
- Can dong goi dieu kien phuc tap.
- Can test service ma khong muon cham DB that.
- Can thay doi data source.

Nhung neu moi model deu co repository CRUD mong, no co the lam code dai hon ma khong tang y nghia.

Nen lam:

- Giu repository cho domain co query phuc tap: product, order, coupon, menu/category.
- Voi logic don gian, co the cho service dung Eloquent truc tiep.
- Moi repository method nen mang nghia business/query ro, vi du:
  - `findActiveCouponByCode`
  - `getVisibleProductsForListing`
  - `getOrdersForAdminExport`
- Han che method chung chung kieu `getAll`, `findById` neu chi boc lai Eloquent.

### 3. Service nen la noi giu business rule, controller nen mong

Huong dung:

```text
Controller -> FormRequest -> Service -> Repository/Model -> Resource/View
```

Can canh giac:

- Controller xu ly qua nhieu rule checkout/payment/coupon.
- Service vua validate request, vua render view, vua goi gateway, vua update session.
- Payment callback update order ma khong co transaction/idempotency.

Nen dat checklist cho moi flow:

- Rule nam o service nao?
- Validation nam o request nao?
- DB transaction nam o dau?
- Neu request bi retry thi co bi double charge/double order khong?
- Log/audit event nam o dau?
- Test nao cover happy path va failure path?

### 4. Can chuan hoa ranh gioi Admin va Storefront

Hien co `Admin`, `Users`, `Api`, `Ajax`, controller goc khong namespace ro. Day la bieu hien thuong gap khi project lon dan.

Nen chuan hoa:

- Admin route/controller/service dung prefix `Admin`.
- Storefront user-facing dung prefix `Users` hoac `Storefront`, chon mot ten va giu nhat quan.
- API rieng dung `Api`.
- AJAX neu phuc vu storefront thi dat ro `Users/Ajax` hoac route name ro.
- Khong de cung mot use case xuat hien o ca controller goc va controller `Users` neu khong co ly do.

## Gop y ve docs va learning system

### 1. Hien tai `tasks/` khong nen la roadmap chinh

`tasks/README.md` da noi dung: task la lab/case study di kem Senior Handbook. Diem nay dung, nen giu. Nhung vi `tasks/` nam trong Laravel app, nguoi doc van co cam giac no la mot phan app.

Nen lam:

- `roadmaps/roadmaps.md`: ban do ngan, doc truoc.
- `senior-handbook/README.md`: sach chinh, doc theo chuong.
- `learning/labs/woocommerce/`: bai thuc hanh gan voi source.
- `woocommerce/docs/`: chi de docs runtime cua app, nhu setup, architecture, payment runbook, deployment.

Ranh gioi de nho:

- `senior-handbook/`: hoc de hieu ban chat.
- `labs/`: bai thuc hanh.
- `woocommerce/docs/`: tai lieu van hanh source nay.
- `woocommerce/app`: code chay that.

### 2. Nen them docs theo flow thuc te

Nhung docs nen co trong `woocommerce/docs/`:

- `architecture.md`: tong quan module va dependency direction.
- `checkout-flow.md`: cart -> checkout -> order -> payment -> invoice.
- `payment-runbook.md`: MoMo/VNPay request, return, IPN, retry, idempotency.
- `admin-flow.md`: admin login, 2FA, product/order/coupon management.
- `testing-strategy.md`: test nao la unit, feature, integration; cach chay.
- `deployment.md`: env, queue, scheduler, storage link, cache config.

Khong can viet dai ngay. Moi file chi can bat dau bang flow, entrypoint, data thay doi, failure modes, command verify.

## Gop y ve test va CI

### 1. Test nen bam vao domain critical

Da co test cho payment/checkout/coupon, day la dung trong tam. Nen tiep tuc theo thu tu:

1. Checkout tao order dung total, discount, shipping.
2. Payment callback/IPN khong tao duplicate transaction.
3. Coupon het han/qua gioi han/khong dung user khong duoc apply.
4. Cart update/delete tinh lai total dung.
5. Admin export order dung filter.
6. Security headers va auth guard cho admin/user.

### 2. Can tach test local/debug khoi production behavior

Neu can route test, nen thay bang:

- Seeder tao du lieu mau.
- Feature test goi endpoint that.
- Artisan command local.
- Factory cho order/product/coupon.

Dung route `/test-*` trong web route chi nen la buoc tam thoi.

### 3. CI nen chay toi thieu

Checklist CI toi thieu:

- `composer validate`
- `composer install --no-interaction --prefer-dist`
- `php artisan test`
- `vendor/bin/pint --test`
- `npm ci`
- `npm run build`

Sau khi source sach hon, them migration test voi SQLite hoac MySQL service.

## Thu tu hanh dong de follow

### P0 - Don nhung thu co nguy co gay nham lan

- [x] Kiem tra file nao dang duoc git track trong `vendor/`, `node_modules/`, `storage/debugbar`, screenshot, `.DS_Store`.
- [x] Cap nhat `.gitignore` cho artifact local.
- [x] Xoa hoac move `laravel-docker 16-24-51-974/src`.
- [x] Xoa file copy/tam trong controller neu khong dung.
- [x] Dua `/test-login`, `/test-cart`, `/test-checkout` ra `routes/dev.php` hoac xoa.

### P1 - Lam app root de doc hon

- [ ] Viet lai `woocommerce/README.md` thanh README cua project.
- [ ] Tao `woocommerce/docs/architecture.md`.
- [ ] Tao `woocommerce/docs/checkout-flow.md`.
- [ ] Tao `woocommerce/docs/payment-runbook.md`.
- [x] Dua lab ra ngoai Laravel app tai `senior-handbook/labs/woocommerce/tasks/`.

### P2 - Chuan hoa module dang co

- [ ] Chon naming nhat quan: `Users` hay `Storefront`.
- [ ] Review controller goc va controller trong `Users` de tranh trung use case.
- [ ] Review repository nao chi boc CRUD thi can nhac bo bot.
- [ ] Lay payment lam mau cho cac domain phuc tap: interface, service, transaction, job, test.
- [ ] Moi flow critical co FormRequest, Service, test va docs ngan.

### P3 - Nang chat luong production

- [ ] Them idempotency va transaction checklist cho payment/checkout.
- [ ] Them structured logging cho payment callback, checkout failure, coupon apply.
- [ ] Them test failure paths.
- [ ] Them CI toi thieu.
- [ ] Them deployment/runbook: queue, scheduler, env, storage, cache.

## Cau truc muc tieu goi y

Day la cau truc nen huong toi, khong can doi het trong mot lan:

```text
cellphones/
├── roadmaps/
│   └── roadmaps.md
├── senior-handbook/
│   ├── README.md
│   └── ...
├── learning/
│   └── labs/
│       └── woocommerce/
│           ├── README.md
│           ├── 01-momo-payment.md
│           └── ...
└── woocommerce/
    ├── README.md
    ├── docs/
    │   ├── architecture.md
    │   ├── checkout-flow.md
    │   ├── payment-runbook.md
    │   ├── testing-strategy.md
    │   └── deployment.md
    ├── app/
    ├── bootstrap/
    ├── config/
    ├── database/
    ├── public/
    ├── resources/
    ├── routes/
    ├── tests/
    ├── composer.json
    └── package.json
```

## Nguyen tac giu source sach tu bay gio

- File trong app root phai tra loi duoc: "runtime can no khong?" Neu khong, dua vao docs, learning, tmp, hoac ignore.
- Route production khong chua shortcut test/debug.
- Moi feature quan trong co mot flow doc ngan.
- Service giu business rule; controller chi dieu phoi request/response.
- Repository chi ton tai khi no giam lap query hoac dong goi logic truy van co y nghia.
- Test uu tien dong tien, checkout, order, coupon, payment, auth/security.
- Tai lieu hoc tap khong tron voi source runtime.

## Nhan xet thang

Neu muc tieu cua ban la hoc len senior tu source nay, thi source hien tai rat tot de lam "case study that". No co du thu de ban luyen payment, queue, auth, checkout, docs, test, deployment, refactor.

Nhung neu de nguyen cach to chuc hien tai, no se day ban vao kieu hoc theo task va chua thay ro production boundary. Viec can lam khong phai la viet them feature ngay, ma la bien repo nay thanh mot he thong co ranh gioi ro: source chay that, docs van hanh, lab hoc tap, artifact local. Khi ranh gioi sach, moi lan debug/refactor se giong mot bai hoc senior dung nghia hon.
