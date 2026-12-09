@extends('users.index')

@push('styles')
    <style>
        .momo-container {
            max-width: 480px;
            margin: 40px auto;
            background: #fff;
            border-radius: 16px;
            box-shadow: 0 4px 24px rgba(0, 0, 0, 0.10);
            padding: 36px 32px;
            text-align: center;
        }

        .momo-logo {
            width: 72px;
            height: 72px;
            border-radius: 50%;
            background: #ae2070;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 16px;
            font-size: 32px;
            color: #fff;
            font-weight: bold;
        }

        .momo-title {
            font-size: 22px;
            font-weight: 700;
            color: #ae2070;
            margin-bottom: 4px;
        }

        .momo-subtitle {
            font-size: 14px;
            color: #666;
            margin-bottom: 24px;
        }

        .qr-wrapper {
            background: #f9f9f9;
            border: 2px solid #e5e7eb;
            border-radius: 12px;
            padding: 20px;
            display: inline-block;
            margin-bottom: 20px;
            position: relative;
        }

        .qr-wrapper img {
            width: 220px;
            height: 220px;
            display: block;
        }

        .qr-overlay {
            position: absolute;
            inset: 0;
            background: rgba(255, 255, 255, 0.92);
            border-radius: 10px;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            display: none;
        }

        .qr-overlay.show {
            display: flex;
        }

        .order-info {
            background: #fdf2f8;
            border-radius: 10px;
            padding: 14px 20px;
            margin-bottom: 20px;
            text-align: left;
        }

        .order-info .row {
            display: flex;
            justify-content: space-between;
            font-size: 14px;
            padding: 4px 0;
        }

        .order-info .amount {
            font-size: 20px;
            font-weight: 700;
            color: #ae2070;
        }

        .countdown {
            font-size: 13px;
            color: #888;
            margin-bottom: 16px;
        }

        .countdown span {
            font-weight: 700;
            color: #ae2070;
        }

        .status-badge {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 8px 20px;
            border-radius: 20px;
            font-size: 14px;
            font-weight: 600;
            margin-bottom: 20px;
        }

        .status-pending {
            background: #fff3cd;
            color: #856404;
        }

        .status-paid {
            background: #d4edda;
            color: #155724;
        }

        .status-failed {
            background: #f8d7da;
            color: #721c24;
        }

        .spinner {
            width: 18px;
            height: 18px;
            border: 2px solid currentColor;
            border-top-color: transparent;
            border-radius: 50%;
            animation: spin 0.8s linear infinite;
            display: inline-block;
        }

        @keyframes spin {
            to {
                transform: rotate(360deg);
            }
        }

        .btn-momo {
            background: #ae2070;
            color: #fff;
            border: none;
            border-radius: 8px;
            padding: 12px 28px;
            font-size: 15px;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
            transition: background 0.2s;
        }

        .btn-momo:hover {
            background: #8e1a5c;
            color: #fff;
        }

        .btn-cancel {
            background: transparent;
            color: #888;
            border: 1px solid #ddd;
            border-radius: 8px;
            padding: 10px 24px;
            font-size: 14px;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
            margin-top: 10px;
            transition: all 0.2s;
        }

        .btn-cancel:hover {
            border-color: #ae2070;
            color: #ae2070;
        }

        .steps {
            text-align: left;
            font-size: 13px;
            color: #555;
            margin-bottom: 20px;
            background: #f5f5f5;
            border-radius: 8px;
            padding: 12px 16px;
        }

        .steps li {
            margin-bottom: 4px;
        }
    </style>
@endpush

@section('content')
    <div class="container mx-auto px-4 py-8">
        <div class="momo-container" x-data="momoQr()" x-init="init()">

            {{-- Logo --}}
            <div class="momo-logo">M</div>
            <div class="momo-title">Thanh toán MoMo</div>
            <div class="momo-subtitle">Quét mã QR bằng ứng dụng MoMo để thanh toán</div>

            {{-- Status badge --}}
            <div class="status-badge" :class="statusClass">
                <span x-show="status === 'pending'" class="spinner"></span>
                <span x-show="status === 'paid'">✓</span>
                <span x-show="status === 'failed'">✗</span>
                <span x-text="statusText"></span>
            </div>

            {{-- QR Code --}}
            @if($qrCodeUrl)
                <div class="qr-wrapper">
                    <img src="{{ $qrCodeUrl }}" alt="MoMo QR Code" id="qr-image">
                    <div class="qr-overlay" :class="{ show: status !== 'pending' }">
                        <div x-show="status === 'paid'" style="color:#155724; font-size:48px">✓</div>
                        <div x-show="status === 'failed'" style="color:#721c24; font-size:48px">✗</div>
                        <p x-text="statusText" style="font-weight:600; margin-top:8px"></p>
                    </div>
                </div>
            @else
                {{-- Fallback: không có QR → nút mở trang MoMo --}}
                <div style="margin-bottom:20px">
                    <p style="color:#666; font-size:14px; margin-bottom:12px">
                        Không thể hiển thị QR. Bấm nút bên dưới để thanh toán trên trang MoMo.
                    </p>
                    <a href="{{ $payUrl }}" class="btn-momo" target="_blank">Mở trang thanh toán MoMo</a>
                </div>
            @endif

            {{-- Countdown --}}
            <div class="countdown" x-show="status === 'pending'">
                QR hết hạn sau: <span x-text="countdownText"></span>
            </div>

            {{-- Order info --}}
            <div class="order-info">
                <div class="row">
                    <span>Mã đơn hàng:</span>
                    <span style="font-weight:600">#{{ strtoupper(substr($order->order_number, 0, 8)) }}</span>
                </div>
                <div class="row">
                    <span>Số tiền:</span>
                    <span class="amount">{{ number_format($order->total_amount ?? $order->total, 0, ',', '.') }}₫</span>
                </div>
            </div>

            {{-- Hướng dẫn --}}
            <ol class="steps" x-show="status === 'pending'">
                <li>1. Mở ứng dụng MoMo trên điện thoại</li>
                <li>2. Chọn <strong>Quét mã QR</strong> (biểu tượng QR)</li>
                <li>3. Quét mã QR bên trên</li>
                <li>4. Xác nhận thanh toán trên MoMo</li>
            </ol>

            {{-- Sandbox test card info --}}
            @if(config('app.env') !== 'production')
            <div class="steps" x-show="status === 'pending'" style="background:#fff7ed; border:1px solid #fdba74;">
                <p style="font-weight:700; color:#c2410c; margin-bottom:8px;">
                    SANDBOX MODE - Thông tin test khi MoMo yêu cầu xác thực:
                </p>
                <table style="width:100%; font-size:13px; color:#666;">
                    <tr><td style="padding:2px 0"><strong>Số CCCD:</strong></td><td>079123456789</td></tr>
                    <tr><td style="padding:2px 0"><strong>Họ tên:</strong></td><td>NGUYEN VAN A</td></tr>
                    <tr><td style="padding:2px 0"><strong>Ngày sinh:</strong></td><td>01/01/1990</td></tr>
                    <tr><td style="padding:2px 0"><strong>SĐT:</strong></td><td>0912345678</td></tr>
                </table>
            </div>
            @endif

            {{-- Deeplink cho mobile --}}
            @if($deeplink)
                <div x-show="status === 'pending'" style="margin-bottom:12px">
                    <a href="{{ $deeplink }}" class="btn-momo" style="font-size:13px; padding:10px 20px">
                        MoMo app (trên điện thoại)
                    </a>
                </div>
            @endif

            {{-- Cancel --}}
            <div x-show="status === 'pending'">
                <a href="{{ route('order.show', $order->id) }}" class="btn-cancel">Hủy thanh toán</a>
            </div>

            {{-- Test mode button (dev only) --}}
            @if(app()->environment('local') && \Illuminate\Support\Facades\Route::has('payment.test.success'))
            <div x-show="status === 'pending'" style="margin-top:12px; padding-top:12px; border-top:1px dashed #ddd;">
                <p style="font-size:12px; color:#999; margin-bottom:8px;">Chỉ dùng cho test (không qua MoMo):</p>
                <form action="{{ route('payment.test.success', $order->id) }}" method="POST">
                    @csrf
                    <button type="submit" style="background:#16a34a; color:#fff; border:none; border-radius:8px; padding:10px 24px; font-size:14px; font-weight:600; cursor:pointer;">
                        Test: Gia lap thanh toan thanh cong
                    </button>
                </form>
            </div>
            @endif

            {{-- Success action --}}
            <div x-show="status === 'paid'" style="margin-top:16px">
                <a :href="redirectUrl" class="btn-momo">Xem don hang</a>
            </div>

            {{-- Failed action --}}
            <div x-show="status === 'failed'" style="margin-top:16px">
                <a href="{{ route('order.show', $order->id) }}" class="btn-momo" style="background:#dc2626">
                    Thu lai
                </a>
            </div>

            {{-- Manual refresh button --}}
            <div x-show="status === 'pending'" style="margin-top:12px">
                <button @click="checkStatus()" style="background:none; color:#ae2070; border:none; font-size:13px; cursor:pointer; text-decoration:underline;">
                    Kiem tra trang thai thanh toan
                </button>
            </div>

            {{-- Polling error display --}}
            <div x-show="pollError" style="margin-top:8px; color:#dc2626; font-size:12px;" x-text="pollError"></div>

        </div>
    </div>
@endsection

@push('scripts')
    <script>
        function momoQr() {
            return {
                status: 'pending',
                statusText: 'Dang cho thanh toan...',
                statusClass: 'status-pending',
                redirectUrl: '',
                countdownText: '15:00',
                expireTime: {{ $expireTime }},
                pollKey: '{{ $pollKey }}',
                pollInterval: null,
                countdownInterval: null,
                pollError: '',
                pollErrorCount: 0,
                maxPollErrors: 10,

                init() {
                    this.startCountdown();
                    this.startPolling();
                },

                startPolling() {
                    this.pollInterval = setInterval(() => this.checkStatus(), 3000);
                },

                async checkStatus() {
                    if (!this.pollKey) {
                        this.pollError = 'Khong co order ID de kiem tra';
                        return;
                    }

                    try {
                        const url = '/payment/momo/status/' + this.pollKey;
                        console.log('[MoMo Poll] Checking:', url);

                        const res = await fetch(url, {
                            headers: {
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || ''
                            }
                        });

                        if (!res.ok) {
                            throw new Error('HTTP ' + res.status);
                        }

                        const contentType = res.headers.get('content-type');
                        if (!contentType || !contentType.includes('application/json')) {
                            const text = await res.text();
                            console.error('[MoMo Poll] Non-JSON response:', text.substring(0, 200));
                            throw new Error('Server returned HTML instead of JSON (may be 419/500)');
                        }

                        const data = await res.json();
                        console.log('[MoMo Poll] Response:', data);

                        // Reset error count on success
                        this.pollErrorCount = 0;
                        this.pollError = '';

                        if (data.status === 'paid') {
                            this.status = 'paid';
                            this.statusText = 'Thanh toan thanh cong!';
                            this.statusClass = 'status-paid';
                            this.redirectUrl = data.redirect_url;
                            this.stopAll();
                            setTimeout(() => window.location.href = data.redirect_url, 2000);
                        } else if (data.status === 'failed') {
                            this.status = 'failed';
                            this.statusText = 'Thanh toan that bai';
                            this.statusClass = 'status-failed';
                            this.stopAll();
                        }
                        // 'pending' → tiếp tục poll

                    } catch (e) {
                        this.pollErrorCount++;
                        console.error('[MoMo Poll] Error #' + this.pollErrorCount + ':', e.message);

                        if (this.pollErrorCount >= this.maxPollErrors) {
                            this.status = 'failed';
                            this.statusText = 'Khong the kiem tra trang thai';
                            this.statusClass = 'status-failed';
                            this.pollError = 'Da het ' + this.maxPollErrors + ' lan kiem tra. Hay nhan "Thu lai" hoac reload trang.';
                            this.stopAll();
                        } else {
                            this.pollError = 'Loi kiem tra (' + this.pollErrorCount + '/' + this.maxPollErrors + '): ' + e.message;
                        }
                    }
                },

                startCountdown() {
                    this.countdownInterval = setInterval(() => {
                        const remaining = Math.max(0, this.expireTime - Date.now());
                        const m = Math.floor(remaining / 60000);
                        const s = Math.floor((remaining % 60000) / 1000);
                        this.countdownText = `${String(m).padStart(2, '0')}:${String(s).padStart(2, '0')}`;

                        if (remaining <= 0) {
                            this.status = 'failed';
                            this.statusText = 'QR da het han';
                            this.statusClass = 'status-failed';
                            this.stopAll();
                        }
                    }, 1000);
                },

                stopAll() {
                    clearInterval(this.pollInterval);
                    clearInterval(this.countdownInterval);
                }
            };
        }
    </script>
@endpush
