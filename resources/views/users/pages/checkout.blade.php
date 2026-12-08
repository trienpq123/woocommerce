@extends('users.index')
@push('styles')
  <link rel="stylesheet" href="{{ asset('users/assets/css/checkout.css') }}">
  <style>
    .checkout-step {
      display: flex;
      align-items: center;
      gap: 1rem;
      margin-bottom: 2rem;
    }

    .step-item {
      display: flex;
      align-items: center;
      gap: 0.5rem;
      font-size: 0.875rem;
      color: #9ca3af;
    }

    .step-item.active {
      color: #dc2626;
      font-weight: 600;
    }

    .step-item.completed {
      color: #10b981;
    }

    .step-number {
      width: 28px;
      height: 28px;
      border-radius: 50%;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 0.75rem;
      font-weight: 700;
    }

    .step-item.active .step-number {
      background: #dc2626;
      color: #fff;
    }

    .step-item.completed .step-number {
      background: #10b981;
      color: #fff;
    }

    .step-item:not(.active):not(.completed) .step-number {
      background: #e5e7eb;
      color: #9ca3af;
    }

    .step-line {
      flex: 1;
      height: 2px;
      background: #e5e7eb;
    }

    .step-line.completed {
      background: #10b981;
    }

    .form-group {
      position: relative;
    }

    .form-group label {
      display: block;
      font-size: 0.875rem;
      font-weight: 600;
      color: #374151;
      margin-bottom: 0.375rem;
    }

    .form-group .required {
      color: #dc2626;
    }

    .form-input {
      width: 100%;
      padding: 0.75rem 1rem;
      border: 1.5px solid #e5e7eb;
      border-radius: 0.625rem;
      font-size: 0.9375rem;
      transition: all 0.2s;
      background: #fff;
    }

    .form-input:focus {
      border-color: #dc2626;
      box-shadow: 0 0 0 3px rgba(220, 38, 38, 0.1);
      outline: none;
    }

    .form-input::placeholder {
      color: #9ca3af;
    }

    .form-input.error {
      border-color: #ef4444;
    }

    .error-text {
      font-size: 0.8125rem;
      color: #ef4444;
      margin-top: 0.25rem;
    }

    .coupon-applied {
      background: #f0fdf4;
      border: 1.5px solid #86efac;
      border-radius: 0.625rem;
      padding: 0.75rem 1rem;
      display: flex;
      align-items: center;
      justify-content: space-between;
    }

    .order-item {
      display: flex;
      align-items: center;
      gap: 0.75rem;
      padding: 0.75rem 0;
      border-bottom: 1px solid #f3f4f6;
    }

    .order-item:last-child {
      border-bottom: none;
    }
  </style>
@endpush
@section('content')
  <main class="storefront-main container mx-auto px-4 py-8 max-w-5xl">
    {{-- Step indicator --}}
    <div class="checkout-step">
      <div class="step-item active">
        <div class="step-number">1</div>
        <span>Thông tin giao hàng</span>
      </div>
      <div class="step-line"></div>
      <div class="step-item">
        <div class="step-number">2</div>
        <span>Thanh toán</span>
      </div>
    </div>

    @if(session('success'))
      <div class="mb-4 p-4 bg-green-50 border border-green-200 text-green-700 rounded-xl flex items-center gap-2">
        <i class="fas fa-check-circle"></i> {{ session('success') }}
      </div>
    @endif
    @if(session('error'))
      <div class="mb-4 p-4 bg-red-50 border border-red-200 text-red-700 rounded-xl flex items-center gap-2">
        <i class="fas fa-exclamation-circle"></i> {{ session('error') }}
      </div>
    @endif

    <form action="{{ route('checkout.store') }}" method="POST" id="shipping-form">
      @csrf
      <div class="grid grid-cols-1 lg:grid-cols-5 gap-8">
        {{-- LEFT: Shipping form (3 cols) --}}
        <section class="lg:col-span-3">
          <div class="bg-white p-8 rounded-2xl shadow-sm border border-gray-100">
            <h2 class="text-xl font-bold text-gray-900 mb-6 flex items-center gap-2">
              <div class="w-10 h-10 bg-red-50 rounded-xl flex items-center justify-center">
                <i class="fas fa-map-marker-alt text-red-600"></i>
              </div>
              Địa chỉ giao hàng
            </h2>

            @if(auth()->check() && auth()->user()->addresses && auth()->user()->addresses->count())
              <div class="mb-6">
                <label class="block text-sm font-semibold text-gray-700 mb-2">Chọn từ địa chỉ đã lưu</label>
                <select id="saved-address" class="form-input">
                  <option value="">-- Địa chỉ mới --</option>
                  @foreach(auth()->user()->addresses as $addr)
                    <option value="{{ $addr->id }}" data-name="{{ $addr->full_name }}" data-phone="{{ $addr->phone }}"
                      data-address="{{ $addr->address_detail }}" data-province-code="{{ $addr->province_code }}"
                      data-province-name="{{ $addr->province_name }}" data-district-code="{{ $addr->district_code }}"
                      data-district-name="{{ $addr->district_name }}" data-ward-code="{{ $addr->ward_code }}"
                      data-ward-name="{{ $addr->ward_name }}">
                      {{ $addr->full_name }} - {{ $addr->full_address }}
                      @if($addr->is_default) (Mặc định) @endif
                    </option>
                  @endforeach
                </select>
              </div>
            @endif

            <div class="grid grid-cols-1 md:grid-cols-2 gap-5 mb-5">
              <div class="form-group">
                <label>Họ và tên <span class="required">*</span></label>
                <input type="text" id="full_name" name="full_name" class="form-input @error('full_name') error @enderror"
                  placeholder="Nguyễn Văn A" value="{{ old('full_name', auth()->user()?->name) }}">
                @error('full_name')<span class="error-text">{{ $message }}</span>@enderror
              </div>
              <div class="form-group">
                <label>Số điện thoại <span class="required">*</span></label>
                <input type="tel" id="phone_number" name="phone_number"
                  class="form-input @error('phone_number') error @enderror" placeholder="09xx xxx xxx"
                  value="{{ old('phone_number', auth()->user()?->phone) }}">
                @error('phone_number')<span class="error-text">{{ $message }}</span>@enderror
              </div>
            </div>

            <div class="form-group mb-5">
              <label>Email <span class="text-gray-400 font-normal">(tùy chọn)</span></label>
              <input type="email" id="email_address" name="email_address"
                class="form-input @error('email_address') error @enderror" placeholder="example@gmail.com"
                value="{{ old('email_address', auth()->user()?->email) }}">
              @error('email_address')<span class="error-text">{{ $message }}</span>@enderror
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-5">
              <div class="form-group">
                <label>Tỉnh/Thành phố <span class="required">*</span></label>
                <select id="province" name="province_code" class="form-input">
                  <option value="">Chọn Tỉnh/Thành</option>
                </select>
                <input type="hidden" name="province_name" id="province_name">
                @error('province_code')<span class="error-text">{{ $message }}</span>@enderror
              </div>
              <div class="form-group">
                <label>Quận/Huyện <span class="required">*</span></label>
                <select id="district" name="district_code" class="form-input" disabled>
                  <option value="">Chọn Quận/Huyện</option>
                </select>
                <input type="hidden" name="district_name" id="district_name">
                @error('district_code')<span class="error-text">{{ $message }}</span>@enderror
              </div>
              <div class="form-group">
                <label>Phường/Xã</label>
                <select id="ward" name="ward_code" class="form-input" disabled>
                  <option value="">Chọn Phường/Xã</option>
                </select>
                <input type="hidden" name="ward_name" id="ward_name">
              </div>
            </div>

            <div class="form-group mb-5">
              <label>Số nhà, tên đường <span class="required">*</span></label>
              <input type="text" id="address" name="address" class="form-input @error('address') error @enderror"
                placeholder="Số nhà, tên đường, phường/xã" value="{{ old('address') }}">
              @error('address')<span class="error-text">{{ $message }}</span>@enderror
            </div>

            <div class="form-group">
              <label>Ghi chú <span class="text-gray-400 font-normal">(tùy chọn)</span></label>
              <textarea id="notes" name="notes" rows="3" class="form-input resize-y"
                placeholder="Ghi chú thêm về đơn hàng (VD: Giao giờ hành chính...)">{{ old('notes') }}</textarea>
            </div>
          </div>
        </section>

        {{-- RIGHT: Order summary + Coupon (2 cols) --}}
        <section class="lg:col-span-2">
          <div class="bg-white p-6 rounded-2xl shadow-sm border border-gray-100 sticky top-4">
            <h2 class="text-lg font-bold text-gray-900 mb-4 flex items-center gap-2">
              <div class="w-8 h-8 bg-red-50 rounded-lg flex items-center justify-center">
                <i class="fas fa-shopping-bag text-red-600 text-sm"></i>
              </div>
              Đơn hàng ({{ count($carts) }} sản phẩm)
            </h2>

            <div class="space-y-0 mb-4 max-h-64 overflow-y-auto">
              @foreach ($carts as $cart)
                <div class="order-item">
                  <img src="{{ $cart['image'] }}" alt="{{ $cart['title'] }}"
                    class="w-14 h-14 object-cover rounded-lg border border-gray-100">
                  <div class="flex-1 min-w-0">
                    <p class="font-semibold text-gray-800 text-sm truncate">{{ $cart['title'] }}</p>
                    @if(! empty($cart['variants']))
                      <p class="text-xs text-gray-400">{{ $cart['variants']['attributes'] }}</p>
                    @endif
                    <p class="text-xs text-gray-400">SL: {{ $cart['quantity'] }}</p>
                  </div>
                  <span class="font-semibold text-gray-900 text-sm whitespace-nowrap">
                    {{ number_format($cart['price'] * $cart['quantity'], 0, ',', '.') }}₫
                  </span>
                </div>
              @endforeach
            </div>

            {{-- Coupon --}}
            <div class="mb-5 pt-4 border-t border-gray-100" id="coupon-section">
              <label class="block text-sm font-semibold text-gray-700 mb-2">
                <i class="fas fa-ticket-alt text-red-500 mr-1"></i> Mã giảm giá
              </label>
              <div class="flex gap-2" id="coupon-input-group">
                @if(session('applied_coupon'))
                  <div class="coupon-applied flex-1">
                    <span class="text-green-700 text-sm font-semibold">
                      <i class="fas fa-check-circle mr-1"></i> {{ session('applied_coupon.code') }}
                    </span>
                    <button type="button" id="remove-coupon" class="text-gray-400 hover:text-red-500 text-sm">
                      <i class="fas fa-times"></i>
                    </button>
                  </div>
                @else
                  <input type="text" id="coupon-input" placeholder="Nhập mã..." class="form-input flex-1 text-sm uppercase"
                    style="padding: 0.625rem 0.875rem;">
                  <button type="button" id="apply-coupon"
                    class="bg-gray-900 text-white px-4 py-2 rounded-xl text-sm font-semibold hover:bg-gray-800 transition-colors whitespace-nowrap">
                    Áp dụng
                  </button>
                @endif
              </div>
              <div id="coupon-message" class="mt-1.5 text-xs">
                @if(session('applied_coupon'))
                  <span class="text-green-600">Mã giảm giá đã được áp dụng</span>
                @endif
              </div>
            </div>

            {{-- Price breakdown --}}
            <div class="space-y-2.5 text-sm text-gray-600 pt-4 border-t border-gray-100">
              <div class="flex justify-between">
                <span>Tạm tính</span>
                <span class="font-semibold text-gray-900">{{ number_format($totalAmount, 0, ',', '.') }}₫</span>
              </div>
              <div class="flex justify-between">
                <span>Phí vận chuyển</span>
                <span id="shipping-fee-display" class="font-semibold text-green-600">{{ session('applied_coupon.type') === 'free_ship' ? 'Miễn phí' : number_format(\App\Models\Coupon::FLAT_SHIPPING_FEE, 0, ',', '.').'₫' }}</span>
              </div>
              <div class="flex justify-between" id="discount-row"
                style="{{ session('applied_coupon') ? '' : 'display:none' }}">
                <span>Giảm giá</span>
                <span id="discount-display" class="font-semibold text-green-600">
                  -{{ number_format(session('applied_coupon.discount', 0), 0, ',', '.') }}₫
                </span>
              </div>
            </div>

            <div class="border-t border-gray-100 pt-4 mt-4 flex justify-between items-center">
              <span class="text-gray-700 font-semibold">Tổng cộng</span>
              <span id="summary-total-amount" class="text-2xl font-extrabold text-red-600">
                {{ number_format(max(0, $totalAmount - session('applied_coupon.discount', 0) + (session('applied_coupon.type') === 'free_ship' ? 0 : \App\Models\Coupon::FLAT_SHIPPING_FEE)), 0, ',', '.') }}₫
              </span>
            </div>

            <button type="submit" form="shipping-form"
              class="w-full mt-5 bg-red-600 text-white py-3.5 rounded-xl font-bold text-base hover:bg-red-700 transition-all hover:shadow-lg active:scale-[0.98]">
              <i class="fas fa-arrow-right mr-2"></i> Tiếp tục thanh toán
            </button>

            <p class="text-xs text-gray-400 text-center mt-3">
              <i class="fas fa-lock mr-1"></i> Thông tin của bạn được bảo mật
            </p>
          </div>
        </section>
      </div>
    </form>
  </main>
@endsection

@push('scripts')
  <script>
    const SUBTOTAL = {{ $totalAmount }};
    const SHIPPING_FEE = {{ \App\Models\Coupon::FLAT_SHIPPING_FEE }};
    let currentDiscount = {{ session('applied_coupon.discount', 0) }};
    let isFreeShip = {{ session('applied_coupon.type') === 'free_ship' ? 'true' : 'false' }};

    // Display only: the authoritative amounts are computed by the server (CheckoutService).
    // Prefer `shipping_fee` / `total` from the coupon response when the server sends them.
    let serverShipping = null;
    let serverTotal = null;

    function updateTotal() {
      const shipping = serverShipping !== null ? serverShipping : (isFreeShip ? 0 : SHIPPING_FEE);
      const total = serverTotal !== null ? serverTotal : SUBTOTAL - currentDiscount + shipping;
      document.getElementById('summary-total-amount').textContent = formatMoney(Math.max(0, total)) + '₫';
      document.getElementById('shipping-fee-display').textContent = shipping === 0 ? 'Miễn phí' : formatMoney(shipping) + '₫';
    }

    function formatMoney(n) {
      return n.toLocaleString('vi-VN');
    }

    // Helper: fetch JSON an toàn (không crash khi server trả HTML)
    async function fetchJSON(url, options) {
      const res = await fetch(url, options);
      const text = await res.text();
      try {
        return JSON.parse(text);
      } catch (e) {
        if (res.status === 419) throw new Error('Phiên làm việc đã hết hạn. Vui lòng tải lại trang.');
        if (res.status === 500) throw new Error('Lỗi hệ thống. Vui lòng thử lại.');
        if (res.status === 401) throw new Error('Vui lòng đăng nhập lại.');
        throw new Error('Lỗi kết nối (' + res.status + ')');
      }
    }

    function showCouponError(msg) {
      document.getElementById('coupon-message').innerHTML =
        '<span class="text-red-500"><i class="fas fa-exclamation-circle mr-1"></i> ' + msg + '</span>';
    }

    function bindApplyCoupon(btn) {
      btn?.addEventListener('click', async function () {
        const code = document.getElementById('coupon-input').value.trim();
        if (!code) return;

        try {
          const data = await fetchJSON('{{ url('ajax/coupon/apply') }}', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
            body: JSON.stringify({ code, subtotal: SUBTOTAL })
          });

          if (data.success) {
            currentDiscount = data.discount;
            isFreeShip = data.type === 'free_ship';
            serverShipping = data.shipping_fee ?? null;
            serverTotal = data.total ?? null;
            document.getElementById('discount-row').style.display = '';
            document.getElementById('discount-display').textContent = '-' + data.discount_formatted;
            const btnGroup = document.getElementById('coupon-input-group');
            btnGroup.innerHTML = `
              <div class="coupon-applied flex-1">
                <span class="text-green-700 text-sm font-semibold">
                  <i class="fas fa-check-circle mr-1"></i> ${code.toUpperCase()}
                </span>
                <button type="button" id="remove-coupon" class="text-gray-400 hover:text-red-500 text-sm">
                  <i class="fas fa-times"></i>
                </button>
              </div>`;
            document.getElementById('coupon-message').innerHTML = '<span class="text-green-600">' + data.message + '</span>';
            bindRemoveCoupon();
            updateTotal();
          } else {
            showCouponError(data.message);
          }
        } catch (e) {
          showCouponError(e.message);
        }
      });
    }

    function bindRemoveCoupon() {
      document.getElementById('remove-coupon')?.addEventListener('click', async function () {
        try {
          await fetchJSON('{{ url('ajax/coupon/remove') }}', {
            method: 'DELETE',
            headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' }
          });
          currentDiscount = 0;
          isFreeShip = false;
          serverShipping = null;
          serverTotal = null;
          document.getElementById('discount-row').style.display = 'none';
          const btnGroup = document.getElementById('coupon-input-group');
          btnGroup.innerHTML = `
            <input type="text" id="coupon-input" placeholder="Nhập mã..."
              class="form-input flex-1 text-sm uppercase" style="padding: 0.625rem 0.875rem;">
            <button type="button" id="apply-coupon"
              class="bg-gray-900 text-white px-4 py-2 rounded-xl text-sm font-semibold hover:bg-gray-800 transition-colors whitespace-nowrap">
              Áp dụng
            </button>`;
          document.getElementById('coupon-message').innerHTML = '<span class="text-gray-400">Đã xóa mã giảm giá.</span>';
          updateTotal();
          bindApplyCoupon(document.getElementById('apply-coupon'));
        } catch (e) {
          showCouponError(e.message);
        }
      });
    }

    // Init coupon
    bindApplyCoupon(document.getElementById('apply-coupon'));
    @if(session('applied_coupon'))
      bindRemoveCoupon();
    @endif

    // Province / District / Ward cascade
    const provinceSelect = document.getElementById('province');
    const districtSelect = document.getElementById('district');
    const wardSelect = document.getElementById('ward');

    fetch('{{ route('ajax.provinces') }}')
      .then(r => r.json())
      .then(data => { data.forEach(p => provinceSelect.add(new Option(p.name, p.code))); })
      .catch(() => {});

    provinceSelect.addEventListener('change', function () {
      document.getElementById('province_name').value = this.options[this.selectedIndex].text;
      districtSelect.innerHTML = '<option value="">Chọn Quận/Huyện</option>';
      wardSelect.innerHTML = '<option value="">Chọn Phường/Xã</option>';
      districtSelect.disabled = true;
      wardSelect.disabled = true;
      if (!this.value) return;
      fetch(`{{ url('ajax/districts') }}/${this.value}`)
        .then(r => r.json())
        .then(data => { data.forEach(d => districtSelect.add(new Option(d.name, d.code))); districtSelect.disabled = false; })
        .catch(() => {});
    });

    districtSelect.addEventListener('change', function () {
      document.getElementById('district_name').value = this.options[this.selectedIndex].text;
      wardSelect.innerHTML = '<option value="">Chọn Phường/Xã</option>';
      wardSelect.disabled = true;
      if (!this.value) return;
      fetch(`{{ url('ajax/wards') }}/${this.value}`)
        .then(r => r.json())
        .then(data => { data.forEach(w => wardSelect.add(new Option(w.name, w.code))); wardSelect.disabled = false; })
        .catch(() => {});
    });

    wardSelect.addEventListener('change', function () {
      document.getElementById('ward_name').value = this.options[this.selectedIndex].text;
    });

    // Saved address autofill
    const savedAddress = document.getElementById('saved-address');
    if (savedAddress) {
      savedAddress.addEventListener('change', function () {
        const opt = this.options[this.selectedIndex];
        if (!opt.value) return;
        document.getElementById('full_name').value = opt.dataset.name || '';
        document.getElementById('phone_number').value = opt.dataset.phone || '';
        document.getElementById('address').value = opt.dataset.address || '';
      });
    }
  </script>
@endpush
