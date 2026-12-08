<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: DejaVu Sans, sans-serif;
            /* Quan trọng cho tiếng Việt */
            font-size: 12px;
            color: #333;
            padding: 20px;
        }

        .header {
            text-align: center;
            margin-bottom: 20px;
            border-bottom: 2px solid #333;
            padding-bottom: 15px;
        }

        .header h1 {
            font-size: 24px;
            color: #e74c3c;
        }

        .header p {
            font-size: 11px;
            color: #666;
        }

        .invoice-info {
            display: flex;
            justify-content: space-between;
            margin-bottom: 20px;
        }

        .invoice-info div {
            width: 48%;
        }

        .invoice-info h3 {
            font-size: 13px;
            margin-bottom: 8px;
            border-bottom: 1px solid #ddd;
            padding-bottom: 4px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }

        th {
            background: #f5f5f5;
            padding: 8px;
            text-align: left;
            border: 1px solid #ddd;
            font-size: 11px;
        }

        td {
            padding: 8px;
            border: 1px solid #ddd;
            font-size: 11px;
        }

        .text-right {
            text-align: right;
        }

        .totals {
            width: 300px;
            margin-left: auto;
        }

        .totals tr td {
            border: none;
            padding: 4px 8px;
        }

        .totals .total-row {
            font-weight: bold;
            font-size: 14px;
            border-top: 2px solid #333;
        }

        .footer {
            margin-top: 30px;
            text-align: center;
            font-size: 10px;
            color: #999;
        }

        .status-badge {
            display: inline-block;
            padding: 3px 8px;
            border-radius: 3px;
            font-size: 10px;
            font-weight: bold;
        }

        .status-paid {
            background: #d4edda;
            color: #155724;
        }

        .status-pending {
            background: #fff3cd;
            color: #856404;
        }
    </style>
</head>

<body>

    <div class="header">
        <h1>HI-TECH STORE</h1>
        <p>123 Đường ABC, Quận 1, TP.HCM | ĐT: 0123 456 789 | Email: support@hitech.vn</p>
        <h2 style="margin-top:10px; font-size:16px;">HÓA ĐƠN BÁN HÀNG</h2>
    </div>

    <div class="invoice-info">
        <div>
            <h3>Thông tin đơn hàng</h3>
            <p><strong>Mã đơn:</strong> #{{ $order->id }}</p>
            <p><strong>Ngày đặt:</strong> {{ $order?->created_at }}</p>
            <p><strong>Trạng thái:</strong>
                <span class="status-badge {{ $order->payment_status->color() }}">
                    {{ $order->payment_status->label() }}
                </span>
            </p>
            <p><strong>Phương thức:</strong> {{ strtoupper($order->payment_method->label()) }}</p>
        </div>
        <div>
            <h3>Thông tin khách hàng</h3>
            <p><strong>Họ tên:</strong> {{ $order->user?->name ?? 'Khách vãng lai' }}</p>
            <p><strong>Email:</strong> {{ $order->user?->email ?? '' }}</p>
            <p><strong>Điện thoại:</strong> {{ $order->user?->phone ?? '' }}</p>
            <p><strong>Địa chỉ:</strong> {{ $order->shipping_address ?? '' }}</p>
        </div>
    </div>

    <table>
        <thead>
            <tr>
                <th>#</th>
                <th>Sản phẩm</th>
                <th class="text-right">Đơn giá</th>
                <th class="text-right">Số lượng</th>
                <th class="text-right">Thành tiền</th>
            </tr>
        </thead>
        <tbody>
            @foreach($order->orderDetails as $index => $item)
                <tr>
                    <td>{{ $index + 1 }}</td>
                    <td>{{ $item->product?->name ?? 'Sản phẩm đã xóa' }}</td>
                    <td class="text-right">{{ number_format($item->price) }}đ</td>
                    <td class="text-right">{{ $item->quantity }}</td>
                    <td class="text-right">{{ number_format($item->price * $item->quantity) }}đ</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <table class="totals">
        <tr>
            <td>Tạm tính:</td>
            <td class="text-right">{{ number_format($order->subtotal ?? $order->total_amount) }}đ</td>
        </tr>
        @if($order->discount_amount > 0)
            <tr>
                <td>Giảm giá ({{ $order->coupon_code }}):</td>
                <td class="text-right" style="color:#e74c3c">-{{ number_format($order->discount_amount) }}đ</td>
            </tr>
        @endif
        @if($order->shipping_fee > 0)
            <tr>
                <td>Phí vận chuyển:</td>
                <td class="text-right">{{ number_format($order->shipping_fee) }}đ</td>
            </tr>
        @endif
        <tr class="total-row">
            <td>TỔNG CỘNG:</td>
            <td class="text-right" style="color:#e74c3c">{{ number_format($order->total_amount) }}đ</td>
        </tr>
    </table>

    <div class="footer">
        <p>Cảm ơn bạn đã mua hàng tại Hi-Tech Store!</p>
        <p>Mọi thắc mắc vui lòng liên hệ: support@hitech.vn | 0123 456 789</p>
        <p style="margin-top:5px; font-size:9px;">
            Hóa đơn được tạo tự động lúc {{ now()->format('d/m/Y H:i:s') }}
        </p>
    </div>

</body>

</html>