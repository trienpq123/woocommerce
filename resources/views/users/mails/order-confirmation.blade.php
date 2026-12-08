<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Xác nhận Đơn Hàng</title>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap');

        body,
        table,
        td,
        a {
            -webkit-text-size-adjust: 100%;
            -ms-text-size-adjust: 100%;
        }

        table,
        td {
            mso-table-lspace: 0pt;
            mso-table-rspace: 0pt;
        }

        img {
            -ms-interpolation-mode: bicubic;
        }

        a[x-apple-data-detectors] {
            font-family: inherit !important;
            font-size: inherit !important;
            font-weight: inherit !important;
            line-height: inherit !important;
            color: inherit !important;
            text-decoration: none !important;
        }

        .btn:hover {
            background-color: #3b82f6 !important;
        }

        @media only screen and (max-width: 600px) {
            .mobile-padding {
                padding: 10px !important;
            }

            .mobile-title {
                font-size: 24px !important;
            }

            .mobile-content {
                font-size: 16px !important;
            }
        }
    </style>
</head>

<body style="margin: 0; padding: 0; background-color: #f3f4f6; font-family: 'Inter', Arial, sans-serif;">
    <div style="max-width: 600px; margin: 0 auto; padding: 20px;">
        <!-- Header -->
        <table border="0" cellpadding="0" cellspacing="0" width="100%"
            style="border-radius: 12px 12px 0 0; background-color: #fff; padding: 20px;">
            <tr>
                <td align="center" style="font-size: 0; padding: 0;">
                    <img src="https://placehold.co/150x50/ef4444/ffffff?text=HOANGHAMOBILE" alt="Logo HoangHaMobile"
                        style="display: block; width: 150px; height: auto;">
                </td>
            </tr>
        </table>

        <!-- Main Content -->
        <table border="0" cellpadding="0" cellspacing="0" width="100%"
            style="background-color: #fff; padding: 20px; border-radius: 0 0 12px 12px;">
            <tr>
                <td class="mobile-padding" style="padding: 24px;">
                    <h1 class="mobile-title"
                        style="font-size: 28px; font-weight: 700; color: #1f2937; margin: 0 0 16px;">Đơn Hàng Được Xác
                        Nhận!</h1>
                    <p class="mobile-content"
                        style="font-size: 18px; line-height: 1.5; color: #4b5563; margin: 0 0 24px;">
                        Cảm ơn bạn đã mua sắm tại <strong>HoangHaMobile</strong>. Đơn hàng của bạn đã được xác nhận và
                        đang chờ xử lý.
                    </p>

                    <!-- Order Information -->
                    <table border="0" cellpadding="0" cellspacing="0" width="100%" style="margin: 0 0 24px;">
                        <tr>
                            <td style="padding: 0 0 16px;">
                                <h3 style="font-size: 20px; font-weight: 600; color: #1f2937; margin: 0 0 12px;">Thông
                                    Tin Đơn Hàng</h3>
                                <table border="0" cellpadding="0" cellspacing="0" width="100%">
                                    <tr>
                                        <td style="padding: 6px 0; font-size: 16px; color: #4b5563; width: 40%;">Mã đơn
                                            hàng:</td>
                                        <td style="padding: 6px 0; font-size: 16px; color: #1f2937; font-weight: 600;">
                                            #HHM-{{ date('Ymd', strtotime($order->created_at)) }}-{{ str_pad($order->id, 4, '0', STR_PAD_LEFT) }}
                                        </td>
                                    </tr>
                                    <tr>
                                        <td style="padding: 6px 0; font-size: 16px; color: #4b5563;">Ngày đặt hàng:</td>
                                        <td style="padding: 6px 0; font-size: 16px; color: #1f2937;">
                                            {{ date('d/m/Y H:i', strtotime($order->created_at)) }}
                                        </td>
                                    </tr>
                                    <tr>
                                        <td style="padding: 6px 0; font-size: 16px; color: #4b5563;">Tổng tiền:</td>
                                        <td style="padding: 6px 0; font-size: 16px; color: #f97316; font-weight: 600;">
                                            {{ number_format($order->total_amount, 0, ',', '.') }}₫
                                        </td>
                                    </tr>
                                    <tr>
                                        <td style="padding: 6px 0; font-size: 16px; color: #4b5563;">Phương thức thanh
                                            toán:</td>
                                        <td style="padding: 6px 0; font-size: 16px; color: #1f2937;">
                                            {{ $order?->payment_method?->label() }}
                                        </td>
                                    </tr>
                                </table>
                            </td>
                        </tr>
                    </table>

                    <!-- Customer Information -->
                    <table border="0" cellpadding="0" cellspacing="0" width="100%" style="margin: 0 0 24px;">
                        <tr>
                            <td style="padding: 0 0 16px;">
                                <h3 style="font-size: 20px; font-weight: 600; color: #1f2937; margin: 0 0 12px;">Thông
                                    Tin Khách Hàng</h3>
                                <table border="0" cellpadding="0" cellspacing="0" width="100%">
                                    <tr>
                                        <td style="padding: 6px 0; font-size: 16px; color: #4b5563; width: 40%;">Tên
                                            người nhận:</td>
                                        <td style="padding: 6px 0; font-size: 16px; color: #1f2937;">{{ $order->name }}
                                        </td>
                                    </tr>
                                    <tr>
                                        <td style="padding: 6px 0; font-size: 16px; color: #4b5563;">Số điện thoại:</td>
                                        <td style="padding: 6px 0; font-size: 16px; color: #1f2937;">{{ $order->phone }}
                                        </td>
                                    </tr>
                                    <tr>
                                        <td style="padding: 6px 0; font-size: 16px; color: #4b5563;">Email:</td>
                                        <td style="padding: 6px 0; font-size: 16px; color: #1f2937;">{{ $order->email }}
                                        </td>
                                    </tr>
                                    <tr>
                                        <td style="padding: 6px 0; font-size: 16px; color: #4b5563;">Địa chỉ giao hàng:
                                        </td>
                                        <td style="padding: 6px 0; font-size: 16px; color: #1f2937;">
                                            {{ $order->address }}
                                        </td>
                                    </tr>
                                </table>
                            </td>
                        </tr>
                    </table>

                    <!-- Products -->
                    <table border="0" cellpadding="0" cellspacing="0" width="100%" style="margin: 0 0 24px;">
                        <tr>
                            <td style="padding: 0 0 16px;">
                                <h3 style="font-size: 20px; font-weight: 600; color: #1f2937; margin: 0 0 12px;">Sản
                                    Phẩm Đã Đặt</h3>
                                <table border="0" cellpadding="0" cellspacing="0" width="100%">
                                    @foreach ($order->orderDetails as $detail)
                                        <tr style="border-bottom: 1px solid #e5e7eb;">
                                            <td style="padding: 12px 0; font-size: 16px; color: #1f2937; font-weight: 600;">
                                                {{ $detail->product->title }}
                                            </td>
                                            <td
                                                style="padding: 12px 0; font-size: 16px; color: #1f2937; text-align: right;">
                                                {{ $detail->quantity }} x {{ number_format($detail->price, 0, ',', '.') }}₫
                                            </td>
                                        </tr>
                                    @endforeach
                                </table>
                            </td>
                        </tr>
                    </table>

                    <!-- Action Button -->
                    <table border="0" cellpadding="0" cellspacing="0" width="100%">
                        <tr>
                            <td align="center" style="padding: 20px 0;">
                                <a href="{{ route('order.show', $order->id) }}" target="_blank" class="btn"
                                    style="display: inline-block; padding: 15px 30px; font-size: 18px; color: #fff; background-color: #f97316; border-radius: 8px; text-decoration: none; font-weight: 600;">
                                    Xem Chi Tiết Đơn Hàng
                                </a>
                            </td>
                        </tr>
                    </table>

                    <p class="mobile-content"
                        style="font-size: 16px; line-height: 1.5; color: #4b5563; margin: 0 0 16px;">
                        Bạn có thể theo dõi trạng thái đơn hàng bằng cách truy cập trang <strong>Đơn Hàng</strong> trong
                        tài khoản của bạn.
                    </p>
                    <p class="mobile-content"
                        style="font-size: 16px; line-height: 1.5; color: #4b5563; margin: 0 0 16px;">
                        Nếu bạn có bất kỳ câu hỏi nào, vui lòng liên hệ với chúng tôi qua hotline: <strong>1900
                            1234</strong> hoặc email: <strong>support@haisanngon.com</strong>.
                    </p>
                    <p class="mobile-content" style="font-size: 16px; line-height: 1.5; color: #4b5563; margin: 0;">
                        Cảm ơn bạn đã tin tưởng và mua sắm tại <strong>HoangHaMobile</strong>!
                    </p>
                </td>
            </tr>
        </table>

        <!-- Footer -->
        <table border="0" cellpadding="0" cellspacing="0" width="100%" style="padding: 20px 0;">
            <tr>
                <td align="center" style="font-size: 12px; line-height: 1.5; color: #6b7280;">
                    © <span id="current-year"></span> HoangHaMobile. Tất cả quyền được bảo lưu.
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
