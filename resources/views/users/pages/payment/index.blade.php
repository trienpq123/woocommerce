@extends('users.index')
@push('styles')
  <style>
    .checkout-step { display: flex; align-items: center; gap: 1rem; margin-bottom: 2rem; }
    .step-item { display: flex; align-items: center; gap: 0.5rem; font-size: 0.875rem; color: #9ca3af; }
    .step-item.active { color: #dc2626; font-weight: 600; }
    .step-item.completed { color: #10b981; }
    .step-number { width: 28px; height: 28px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 0.75rem; font-weight: 700; }
    .step-item.active .step-number { background: #dc2626; color: #fff; }
    .step-item.completed .step-number { background: #10b981; color: #fff; }
    .step-item:not(.active):not(.completed) .step-number { background: #e5e7eb; color: #9ca3af; }
    .step-line { flex: 1; height: 2px; background: #e5e7eb; }
    .step-line.completed { background: #10b981; }

    .payment-card { border: 2px solid #e5e7eb; border-radius: 1rem; padding: 1.25rem 1.5rem; cursor: pointer; transition: all 0.2s; background: #fff; }
    .payment-card:hover { border-color: #fca5a5; background: #fff5f5; }
    .payment-card.selected { border-color: #dc2626; background: #fef2f2; box-shadow: 0 0 0 3px rgba(220,38,38,0.1); }
    .payment-card input[type="radio"] { display: none; }
    .payment-card .radio-dot { width: 22px; height: 22px; border: 2px solid #d1d5db; border-radius: 50%; display: flex; align-items: center; justify-content: center; transition: all 0.2s; flex-shrink: 0; }
    .payment-card.selected .radio-dot { border-color: #dc2626; }
    .payment-card.selected .radio-dot::after { content: ''; width: 12px; height: 12px; background: #dc2626; border-radius: 50%; }
    .payment-card .payment-icon { width: 48px; height: 32px; object-fit: contain; border-radius: 6px; }
    .payment-card .payment-info { flex: 1; }
    .payment-card .payment-name { font-weight: 700; font-size: 1rem; color: #111827; }
    .payment-card .payment-desc { font-size: 0.8125rem; color: #6b7280; margin-top: 0.125rem; }

    .order-item-mini { display: flex; align-items: center; gap: 0.75rem; padding: 0.625rem 0; border-bottom: 1px solid #f3f4f6; }
    .order-item-mini:last-child { border-bottom: none; }

    .address-box { background: #f9fafb; border-radius: 0.75rem; padding: 1rem 1.25rem; font-size: 0.875rem; }
    .address-box .addr-name { font-weight: 700; color: #111827; }
    .address-box .addr-phone { color: #6b7280; margin-left: 0.5rem; }
    .address-box .addr-detail { color: #4b5563; margin-top: 0.25rem; }

    .btn-pay { width: 100%; padding: 1rem; border-radius: 1rem; font-weight: 800; font-size: 1.125rem; transition: all 0.2s; border: none; cursor: pointer; }
    .btn-pay:hover { transform: translateY(-1px); box-shadow: 0 8px 25px rgba(220,38,38,0.3); }
    .btn-pay:active { transform: translateY(0); }
  </style>
@endpush
@section('content')
  <main class="storefront-main container mx-auto px-4 py-8 max-w-5xl">
    {{-- Step indicator --}}
    <div class="checkout-step">
      <div class="step-item completed">
        <div class="step-number"><i class="fas fa-check text-xs"></i></div>
        <span>Thông tin giao hàng</span>
      </div>
      <div class="step-line completed"></div>
      <div class="step-item active">
        <div class="step-number">2</div>
        <span>Thanh toán</span>
      </div>
    </div>

    @if(session('error'))
      <div class="mb-4 p-4 bg-red-50 border border-red-200 text-red-700 rounded-xl flex items-center gap-2">
        <i class="fas fa-exclamation-circle"></i> {{ session('error') }}
      </div>
    @endif

    <form action="{{ route('payment.submit', $order->id) }}" method="POST" id="payment-form">
      @csrf
      <div class="grid grid-cols-1 lg:grid-cols-5 gap-8">
        {{-- LEFT: Payment methods (3 cols) --}}
        <section class="lg:col-span-3">
          {{-- Shipping address review --}}
          <div class="bg-white p-6 rounded-2xl shadow-sm border border-gray-100 mb-6">
            <div class="flex items-center justify-between mb-3">
              <h3 class="text-base font-bold text-gray-900 flex items-center gap-2">
                <i class="fas fa-map-marker-alt text-red-500"></i> Địa chỉ giao hàng
              </h3>
              <a href="{{ route('checkout') }}" class="text-sm text-red-600 hover:underline font-medium">
                <i class="fas fa-pencil-alt mr-1"></i> Thay đổi
              </a>
            </div>
            <div class="address-box">
              <div>
                <span class="addr-name">{{ $order->name }}</span>
                <span class="addr-phone">{{ $order->phone }}</span>
              </div>
              <div class="addr-detail">{{ $order->address }}</div>
              @if($order->email)
                <div class="text-xs text-gray-400 mt-1">{{ $order->email }}</div>
              @endif
            </div>
          </div>

          {{-- Payment methods --}}
          <div class="bg-white p-6 rounded-2xl shadow-sm border border-gray-100">
            <h3 class="text-base font-bold text-gray-900 flex items-center gap-2 mb-5">
              <i class="fas fa-wallet text-red-500"></i> Chọn phương thức thanh toán
            </h3>

            <div class="space-y-3">
              @foreach ($paymentMethods as $pm)
                <label class="payment-card flex items-center gap-4 {{ $loop->first ? 'selected' : '' }}"
                       onclick="selectPayment(this, {{ $pm->value }})">
                  <input type="radio" name="payment_method" value="{{ $pm->value }}"
                    {{ $loop->first ? 'checked' : '' }}>
                  <div class="radio-dot"></div>
                  <img src="{{ $pm->image() }}" alt="{{ $pm->label() }}" class="payment-icon">
                  <div class="payment-info">
                    <div class="payment-name">{{ $pm->label() }}</div>
                    <div class="payment-desc">
                      @switch($pm->value)
                        @case(1) Thanh toán khi nhận hàng @break
                        @case(2) Chuyển khoản ngân hàng @break
                        @case(3) Ví điện tử MoMo @break
                        @case(4) Cổng thanh toán VNPay @break
                      @endswitch
                    </div>
                  </div>
                </label>
              @endforeach
            </div>

            @error('payment_method')
              <span class="text-red-500 text-sm mt-2 block">{{ $message }}</span>
            @enderror
          </div>
        </section>

        {{-- RIGHT: Order summary (2 cols) --}}
        <section class="lg:col-span-2">
          <div class="bg-white p-6 rounded-2xl shadow-sm border border-gray-100 sticky top-4">
            <h3 class="text-lg font-bold text-gray-900 mb-4 flex items-center gap-2">
              <div class="w-8 h-8 bg-red-50 rounded-lg flex items-center justify-center">
                <i class="fas fa-receipt text-red-600 text-sm"></i>
              </div>
              Đơn hàng #{{ strtoupper(substr($order->uuid, 0, 8)) }}
            </h3>

            {{-- Order items --}}
            <div class="space-y-0 mb-4 max-h-56 overflow-y-auto">
              @foreach ($order->orderDetails as $item)
                <div class="order-item-mini">
                  <img src="{{ $item->product ? getImageUrl($item->product->image[0] ?? null) : asset('images/no-image.png') }}"
                    alt="{{ $item->product?->title ?? 'Sản phẩm' }}"
                    class="w-12 h-12 object-cover rounded-lg border border-gray-100">
                  <div class="flex-1 min-w-0">
                    <p class="font-semibold text-gray-800 text-sm truncate">{{ $item->product?->title ?? 'Sản phẩm' }}</p>
                    <p class="text-xs text-gray-400">SL: {{ $item->quantity }} x {{ number_format($item->price, 0, ',', '.') }}₫</p>
                  </div>
                  <span class="font-semibold text-gray-900 text-sm whitespace-nowrap">
                    {{ number_format($item->sub_total, 0, ',', '.') }}₫
                  </span>
                </div>
              @endforeach
            </div>

            {{-- Price breakdown --}}
            <div class="space-y-2.5 text-sm text-gray-600 pt-4 border-t border-gray-100">
              <div class="flex justify-between">
                <span>Tạm tính</span>
                <span class="font-semibold text-gray-900">{{ number_format($order->sub_total, 0, ',', '.') }}₫</span>
              </div>
              <div class="flex justify-between">
                <span>Phí vận chuyển</span>
                <span class="font-semibold {{ $order->shipping_fee > 0 ? 'text-gray-900' : 'text-green-600' }}">
                  {{ $order->shipping_fee > 0 ? number_format($order->shipping_fee, 0, ',', '.') . '₫' : 'Miễn phí' }}
                </span>
              </div>
              @if($order->discount_amount > 0)
                <div class="flex justify-between">
                  <span>Giảm giá
                    @if($order->coupon_code)
                      <span class="text-xs text-gray-400">({{ $order->coupon_code }})</span>
                    @endif
                  </span>
                  <span class="font-semibold text-green-600">-{{ number_format($order->discount_amount, 0, ',', '.') }}₫</span>
                </div>
              @endif
            </div>

            <div class="border-t border-gray-100 pt-4 mt-4 flex justify-between items-center">
              <span class="text-gray-700 font-semibold">Tổng cộng</span>
              <span class="text-2xl font-extrabold text-red-600">{{ number_format($order->total, 0, ',', '.') }}₫</span>
            </div>

            <button type="submit" id="btn-pay"
              class="btn-pay bg-gradient-to-r from-red-600 to-red-500 text-white mt-5">
              <i class="fas fa-lock mr-2"></i> Thanh toán {{ number_format($order->total, 0, ',', '.') }}₫
            </button>

            {{-- Test mode button (dev only) --}}
            @if(config('app.env') !== 'production')
            <div class="mt-4 pt-4 border-t border-dashed border-gray-200 text-center">
              <p class="text-xs text-gray-400 mb-2">Chế độ test — bỏ qua cổng thanh toán:</p>
              <form action="" method="POST" class="inline">
                @csrf
                <button type="submit" class="bg-green-600 text-white px-5 py-2.5 rounded-xl text-sm font-semibold hover:bg-green-700 transition-colors">
                  <i class="fas fa-check mr-1"></i> Test: Thanh toán thành công
                </button>
              </form>
            </div>
            @endif

            <p class="text-xs text-gray-400 text-center mt-3">
              <i class="fas fa-shield-alt mr-1"></i> Giao dịch được bảo mật & mã hóa
            </p>
          </div>
        </section>
      </div>
    </form>
  </main>
@endsection

@push('scripts')
<script>
function selectPayment(card, value) {
    document.querySelectorAll('.payment-card').forEach(c => c.classList.remove('selected'));
    card.classList.add('selected');
    card.querySelector('input[type="radio"]').checked = true;
}
</script>
@endpush
