# Hướng dẫn tích hợp Xác thực hai yếu tố (2FA)

## Giới thiệu

Hệ thống xác thực hai yếu tố (2FA) đã được triển khai để tăng cường bảo mật cho tài khoản người dùng. Hệ thống sử dụng thư viện Google2FA để tạo và xác thực mã TOTP (Time-based One-Time Password).

## Các tính năng

- Bật/tắt xác thực hai yếu tố
- Tạo mã QR để quét bằng ứng dụng xác thực (Google Authenticator, Authy, v.v.)
- Tạo và quản lý mã khôi phục (recovery codes)
- Xác thực bằng mã OTP hoặc mã khôi phục

## Cài đặt

### 1. Đăng ký routes

Để đăng ký các routes cho 2FA, bạn cần thêm đoạn code sau vào file `app/Providers/RouteServiceProvider.php` trong phương thức `boot()`:

```php
$this->routes(function () {
    // Các routes hiện tại
    
    // Thêm routes cho 2FA
    Route::middleware('web')
        ->group(base_path('routes/2fa.php'));
});
```

Hoặc bạn có thể include file `bootstrap/2fa_routes.php` trong file `bootstrap/app.php`:

```php
require_once __DIR__ . '/2fa_routes.php';
```

### 2. Chạy migration

Chạy migration để thêm các cột cần thiết vào bảng users:

```bash
php artisan migrate
```

### 3. Đăng ký middleware

Đăng ký middleware `TwoFactorMiddleware` trong file `app/Http/Kernel.php`:

```php
protected $routeMiddleware = [
    // Các middleware hiện tại
    '2fa' => \App\Http\Middleware\TwoFactorMiddleware::class,
];
```

## Sử dụng

### Bảo vệ routes với middleware 2FA

Để yêu cầu xác thực 2FA cho một route, thêm middleware `2fa` vào route đó:

```php
Route::middleware(['auth:admin', '2fa'])->group(function () {
    // Các routes cần bảo vệ bằng 2FA
});
```

### Quy trình xác thực

1. Người dùng đăng nhập bình thường
2. Nếu người dùng đã bật 2FA, họ sẽ được chuyển hướng đến trang nhập mã OTP
3. Người dùng nhập mã OTP từ ứng dụng xác thực hoặc sử dụng mã khôi phục
4. Sau khi xác thực thành công, người dùng được chuyển hướng đến trang đích

### Bật/tắt 2FA

Người dùng có thể bật/tắt 2FA trong trang cài đặt hồ sơ. Quy trình bật 2FA:

1. Người dùng truy cập trang bật 2FA
2. Hệ thống tạo secret key và mã QR
3. Người dùng quét mã QR bằng ứng dụng xác thực
4. Người dùng nhập mã OTP để xác nhận
5. Hệ thống tạo và hiển thị các mã khôi phục

## Best Practices

1. **Bảo mật secret key**: Luôn mã hóa secret key trước khi lưu vào database
2. **Mã khôi phục**: Tạo ít nhất 8 mã khôi phục và lưu dưới dạng mã hóa
3. **Xác thực mật khẩu**: Yêu cầu người dùng nhập mật khẩu khi bật/tắt 2FA
4. **Thông báo**: Gửi email thông báo khi có thay đổi về trạng thái 2FA
5. **Giới hạn thử**: Giới hạn số lần thử nhập mã OTP không đúng

## Cấu trúc thư mục

- `app/Http/Controllers/Admin/TwoFactorAuthenticationController.php`: Controller xử lý các chức năng 2FA
- `app/Http/Middleware/TwoFactorMiddleware.php`: Middleware kiểm tra xác thực 2FA
- `app/Models/Traits/TwoFactorAuthenticatable.php`: Trait cung cấp các phương thức 2FA cho model
- `resources/views/admin/auth/2fa/`: Thư mục chứa các view cho 2FA
- `routes/2fa.php`: File định nghĩa các routes cho 2FA

## Lưu ý

- Đảm bảo server và thiết bị của người dùng được đồng bộ thời gian chính xác
- Khuyến khích người dùng lưu trữ mã khôi phục ở nơi an toàn
- Cung cấp hướng dẫn chi tiết cho người dùng về cách sử dụng 2FA