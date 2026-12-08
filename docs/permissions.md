# Phân quyền admin (T13 / SEC-10)

Back-office dùng `spatie/laravel-permission` trên guard **`admin`**. Mọi route trong `routes/admin.php` (trừ dashboard, profile, logout, 2FA) gắn middleware `permission:<resource>.<action>,admin`. Thiếu quyền thì trả **403**. Middleware `permission` chạy sau `auth:admin` và `2fa`.

## Cơ chế
- `App\Models\Admin` dùng `HasRoles`, `$guard_name = 'admin'`. `getMorphClass()` trả `App\Models\User`, nên role gán từ màn hình quản lý user (model `User`) và role mà guard admin đọc nằm trên cùng các dòng `model_has_roles`.
- Role `super-admin` qua mọi kiểm tra nhờ `Gate::before` trong `app/Providers/AppServiceProvider.php` (chỉ áp dụng cho instance `Admin`).
- Cột `users.role` (admin/staff/customer) **chỉ** quyết định ai được đăng nhập guard admin (T02). Quyền chi tiết lấy từ role và permission của Spatie.
- Danh mục quyền nằm ở `Database\Seeders\AdminPermissionSeeder::RESOURCES`. Thêm resource mới thì bổ sung vào đó, rồi gắn `$resource(...)` hoặc `$can(...)` trong `routes/admin.php`.

## Ánh xạ action
| Route resource | Permission |
|---|---|
| index, show | `<resource>.view` |
| create, store | `<resource>.create` |
| edit, update | `<resource>.update` |
| destroy | `<resource>.delete` |

Các route đặc biệt:
- `setting.index` cần `setting.view`; `setting.update` cần `setting.update`.
- `notifications.index` và `notifications.unread` cần `notifications.view`; `read` và `read-all` cần `notifications.update`; `destroy` cần `notifications.delete`.
- `product.specs.*` và `product.media.*` cần `products.update`.
- `exports.orders` cần `exports.view`.
- `dashboard`, `profile.*`, `logout` và `2fa.*`: mọi tài khoản back-office đều vào được.

## Ma trận quyền mặc định
| Resource | Action có | super-admin | staff |
|---|---|---|---|
| products | view, create, update, delete | tất cả | view, create, update |
| orders | view, create, update, delete | tất cả | view, update |
| coupon | view, create, update, delete | tất cả | view, update |
| promotion | view, create, update, delete | tất cả | view |
| review | view, update, delete | tất cả | view, update |
| category | view, create, update, delete | tất cả | view |
| attribute | view, create, update, delete | tất cả | view |
| article | view, create, update, delete | tất cả | view |
| topic | view, create, update, delete | tất cả | – |
| banner | view, create, update, delete | tất cả | – |
| menu-widget | view, create, update, delete | tất cả | – |
| dashboard-widgets | view, create, update, delete | tất cả | – |
| user | view, create, update, delete | tất cả | – |
| role | view, create, update, delete | tất cả | – |
| permission | view, create, update, delete | tất cả | – |
| setting | view, update | tất cả | – |
| notifications | view, update, delete | tất cả | view, update |
| exports | view | tất cả | – |

## Cách chạy
- **Deploy:** `php artisan migrate`. Migration dữ liệu `2026_12_08_300001_seed_admin_permissions` gọi `AdminPermissionSeeder`.
- **Chạy lại bất kỳ lúc nào (idempotent):** `php artisan db:seed --class=AdminPermissionSeeder`.
- `AdminSeeder` và `AdminUserSeeder` cũng gọi seeder này sau khi tạo `admin@example.com`.

Seeder làm các việc sau:
1. Tạo (`findOrCreate`) mọi permission trong danh mục, guard `admin`.
2. Tạo role `super-admin` và đồng bộ toàn bộ permission cho nó (chỉ để hiển thị, vì quyền thực tế đến từ `Gate::before`).
3. Tạo role `staff`. Tập quyền mặc định **chỉ được gán khi role vừa được tạo lần đầu**, nên chỉnh sửa trên màn hình Role không bị ghi đè.
4. Gán `super-admin` cho `admin@example.com`. Với tài khoản chưa có role nào trên guard admin: `users.role = admin` được gán `super-admin`, `users.role = staff` được gán `staff`. Tài khoản đã có role thì giữ nguyên.

## Lưu ý vận hành
- Tài khoản admin hoặc staff **tạo mới sau khi deploy** chưa có quyền gì (chỉ vào được dashboard và profile) cho đến khi được gán role trên màn hình User, hoặc chạy lại seeder.
- Ai có `user.update`, `role.update` hoặc `permission.*` thì có thể tự nâng quyền (ví dụ gán `super-admin`). Chỉ cấp các quyền này cho super-admin.
- Cache của Spatie: seeder gọi `forgetCachedPermissions()`. Nếu sửa trực tiếp trong DB, chạy `php artisan permission:cache-reset`.
