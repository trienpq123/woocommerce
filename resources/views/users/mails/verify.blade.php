<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Xác minh Tài khoản Của Bạn</title>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap');
        body, table, td, a { -webkit-text-size-adjust: 100%; -ms-text-size-adjust: 100%; }
        table, td { mso-table-lspace: 0pt; mso-table-rspace: 0pt; }
        img { -ms-interpolation-mode: bicubic; }
        a[x-apple-data-detectors] { font-family: inherit !important; font-size: inherit !important; font-weight: inherit !important; line-height: inherit !important; color: inherit !important; text-decoration: none !important; }
        .btn:hover { background-color: #3b82f6 !important; }
        @media only screen and (max-width: 600px) {
            .mobile-padding { padding: 10px !important; }
            .mobile-title { font-size: 24px !important; }
            .mobile-content { font-size: 16px !important; }
        }
    </style>
</head>
<body style="margin: 0; padding: 0; background-color: #f3f4f6; font-family: 'Inter', Arial, sans-serif;">
    <div style="max-width: 600px; margin: 0 auto; padding: 20px;">
        <!-- Header -->
        <table border="0" cellpadding="0" cellspacing="0" width="100%" style="border-radius: 12px 12px 0 0; background-color: #fff; padding: 20px;">
            <tr>
                <td align="center" style="font-size: 0; padding: 0;">
                    <img src="https://placehold.co/150x50/1e40af/ffffff?text=LOGO+SHOP+ACC" alt="Logo Shop" style="display: block; width: 150px; height: auto;">
                </td>
            </tr>
        </table>
        
        <!-- Main Content -->
        <table border="0" cellpadding="0" cellspacing="0" width="100%" style="background-color: #fff; padding: 20px; border-radius: 0 0 12px 12px;">
            <tr>
                <td class="mobile-padding" style="padding: 24px;">
                    <h1 class="mobile-title" style="font-size: 28px; font-weight: 700; color: #1f2937; margin: 0 0 16px;">Chào mừng đến với Shop Acc!</h1>
                    <p class="mobile-content" style="font-size: 18px; line-height: 1.5; color: #4b5563; margin: 0 0 24px;">
                        Cảm ơn bạn đã đăng ký tài khoản. Vui lòng xác minh địa chỉ email của bạn để bắt đầu sử dụng dịch vụ của chúng tôi.
                    </p>
                    
                    <!-- Verification Button -->
                    <table border="0" cellpadding="0" cellspacing="0" width="100%">
                        <tr>
                            <td align="center" style="padding: 20px 0;">
                                <a href="{{ $verifyUrl }}" target="_blank" class="btn" style="display: inline-block; padding: 15px 30px; font-size: 18px; color: #fff; background-color: #2563eb; border-radius: 8px; text-decoration: none; font-weight: 600;">
                                    Xác minh Tài khoản của bạn
                                </a>
                            </td>
                        </tr>
                    </table>
                    
                    <p class="mobile-content" style="font-size: 16px; line-height: 1.5; color: #4b5563; margin: 0 0 16px;">
                        Nếu bạn không thể nhấp vào nút, vui lòng sao chép và dán liên kết sau vào trình duyệt của bạn:
                        <br>
                        <a href="{{ $verifyUrl }}" style="color: #2563eb; text-decoration: underline; word-break: break-all;">
                            Xác minh ngay
                        </a>
                    </p>
                    <p class="mobile-content" style="font-size: 16px; line-height: 1.5; color: #4b5563; margin: 0 0 16px;">
                        Mã xác minh này chỉ có hiệu lực trong 24 giờ.
                    </p>
                    <p class="mobile-content" style="font-size: 16px; line-height: 1.5; color: #4b5563; margin: 0 0 16px;">
                        Nếu bạn không đăng ký tài khoản, bạn có thể bỏ qua email này.
                    </p>
                </td>
            </tr>
        </table>

        <!-- Footer -->
        <table border="0" cellpadding="0" cellspacing="0" width="100%" style="padding: 20px 0;">
            <tr>
                <td align="center" style="font-size: 12px; line-height: 1.5; color: #6b7280;">
                    © <span id="current-year"></span> Shop Acc. Tất cả quyền được bảo lưu.
                    <br>
                    <a href="#" style="color: #6b7280; text-decoration: underline;">Chính sách bảo mật</a> | 
                    <a href="#" style="color: #6b7280; text-decoration: underline;">Điều khoản dịch vụ</a>
                </td>
            </tr>
        </table>
    </div>
    <script>
        document.getElementById('current-year').innerText = new Date().getFullYear();
    </script>
</body>
</html>
