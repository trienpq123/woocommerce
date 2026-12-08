@extends('users.index')
@push('styles')
  <link rel="stylesheet" href="{{ asset('users/assets/css/cart.css') }}">
@endpush
@section('content')
  <main class="storefront-main container mx-auto px-4 py-8">
    <nav class="text-sm text-gray-500 mb-4" aria-label="Breadcrumb">
      <ol class="list-none p-0 inline-flex">
        <li class="flex items-center">
          <a href="{{ route('index') }}" class="text-red-600 hover:text-red-800">Trang chủ</a>
          <svg class="fill-current w-3 h-3 mx-2" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 320 512">
            <path
              d="M285.476 272.971L91.132 467.314c-9.373 9.373-24.569 9.373-33.941 0l-22.667-22.667c-9.357-9.357-9.375-24.522-.04-33.901L188.505 256 34.484 101.255c-9.335-9.379-9.317-24.544.04-33.901l22.667-22.667c9.373-9.373 24.569-9.373 33.941 0L285.476 239.029c9.373 9.372 9.373 24.568 0 33.942z" />
          </svg>
        </li>
        <li>
          <span class="text-gray-700">Giỏ hàng</span>
        </li>
      </ol>
    </nav>

    <h1 class="text-3xl font-extrabold text-gray-900 mb-6">Giỏ hàng của bạn</h1>
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
      <section class="lg:col-span-2 bg-white p-6 rounded-xl shadow-lg">
        <h2 class="text-2xl font-bold text-gray-800 mb-6 flex items-center">
          <i class="fas fa-shopping-cart text-red-600 mr-3"></i> Sản phẩm trong giỏ
        </h2>

        <form action="{{ route('cart.update') }}" method="POST">
          @csrf
          <div id="cart-items-container" class="space-y-6">
            <!-- <div class="flex flex-col sm:flex-row items-center bg-gray-50 p-4 rounded-lg shadow-sm cart-item-card">
                                                                                                                                  <img src="https://placehold.co/100x100/E0E0E0/333333?text=SP+1" alt="Điện thoại XYZ Pro"
                                                                                                                                    class="w-24 h-24 object-cover rounded-md flex-shrink-0 mb-4 sm:mb-0 sm:mr-4">
                                                                                                                                  <div class="flex-grow text-center sm:text-left">
                                                                                                                                    <h3 class="text-lg font-semibold text-gray-800 mb-1">Điện thoại XYZ Pro Max 256GB</h3>
                                                                                                                                    <p class="text-gray-600 text-sm mb-2">Màu: Xanh lá | Phiên bản: 3GB/64GB</p>
                                                                                                                                    <p class="text-red-600 font-bold text-xl">10.990.000₫</p>
                                                                                                                                  </div>
                                                                                                                                  <div class="flex items-center mt-4 sm:mt-0 sm:ml-4">
                                                                                                                                    <button
                                                                                                                                      class="quantity-button bg-gray-200 text-gray-700 w-8 h-8 rounded-full flex items-center justify-center text-lg font-bold"
                                                                                                                                      onclick="updateQuantity(this, -1)">-</button>
                                                                                                                                    <input type="text" value="1"
                                                                                                                                      class="w-12 text-center border border-gray-300 rounded-md mx-2 py-1 font-medium" readonly
                                                                                                                                      data-price="10990000">
                                                                                                                                    <button
                                                                                                                                      class="quantity-button bg-gray-200 text-gray-700 w-8 h-8 rounded-full flex items-center justify-center text-lg font-bold"
                                                                                                                                      onclick="updateQuantity(this, 1)">+</button>
                                                                                                                                    <button
                                                                                                                                      class="text-gray-500 hover:text-red-600 ml-4 p-2 rounded-full hover:bg-gray-100 transition-colors duration-200"
                                                                                                                                      onclick="removeItem(this)">
                                                                                                                                      <i class="fas fa-trash-alt text-lg"></i>
                                                                                                                                    </button>
                                                                                                                                  </div>
                                                                                                                                </div>

                                                                                                                                <div class="flex flex-col sm:flex-row items-center bg-gray-50 p-4 rounded-lg shadow-sm cart-item-card">
                                                                                                                                  <img src="https://placehold.co/100x100/E0E0E0/333333?text=SP+2" alt="Tai nghe DEF Pro"
                                                                                                                                    class="w-24 h-24 object-cover rounded-md flex-shrink-0 mb-4 sm:mb-0 sm:mr-4">
                                                                                                                                  <div class="flex-grow text-center sm:text-left">
                                                                                                                                    <h3 class="text-lg font-semibold text-gray-800 mb-1">Tai nghe DEF Pro</h3>
                                                                                                                                    <p class="text-gray-600 text-sm mb-2">Màu: Đen</p>
                                                                                                                                    <p class="text-red-600 font-bold text-xl">1.500.000₫</p>
                                                                                                                                  </div>
                                                                                                                                  <div class="flex items-center mt-4 sm:mt-0 sm:ml-4">
                                                                                                                                    <button
                                                                                                                                      class="quantity-button bg-gray-200 text-gray-700 w-8 h-8 rounded-full flex items-center justify-center text-lg font-bold"
                                                                                                                                      onclick="updateQuantity(this, -1)">-</button>
                                                                                                                                    <input type="text" value="2"
                                                                                                                                      class="w-12 text-center border border-gray-300 rounded-md mx-2 py-1 font-medium" readonly
                                                                                                                                      data-price="1500000">
                                                                                                                                    <button
                                                                                                                                      class="quantity-button bg-gray-200 text-gray-700 w-8 h-8 rounded-full flex items-center justify-center text-lg font-bold"
                                                                                                                                      onclick="updateQuantity(this, 1)">+</button>
                                                                                                                                    <button
                                                                                                                                      class="text-gray-500 hover:text-red-600 ml-4 p-2 rounded-full hover:bg-gray-100 transition-colors duration-200"
                                                                                                                                      onclick="removeItem(this)">
                                                                                                                                      <i class="fas fa-trash-alt text-lg"></i>
                                                                                                                                    </button>
                                                                                                                                  </div>
                                                                                                                                </div> -->
            @foreach ($carts as $key => $item)
              <div class="flex flex-col sm:flex-row items-center bg-gray-50 p-4 rounded-lg shadow-sm cart-item-card">
                <a href="{{ route('product.detail', $item['slug']) }}">
                  <img src="{{ $item['image'] }}" alt="{{ $item['title'] }}"
                    class="w-24 h-24 object-cover rounded-md flex-shrink-0 mb-4 sm:mb-0 sm:mr-4">
                </a>
                <div class="flex-grow text-center sm:text-left">
                  <h3 class="text-lg font-semibold text-gray-800 mb-1"><a
                      href="{{ route('product.detail', $item['slug']) }}">{{ $item['title'] }}</a></h3>
                  @if (isset($item['variants']) && ! empty($item['variants']))
                    <p class="text-gray-600 text-sm mb-2">{{ $item['variants']['attributes'] }}</p>
                  @endif
                  <p class="text-red-600 font-bold text-xl">{{ number_format($item['price'], 0, ',', '.') }}₫</p>
                  <input type="hidden" name="carts[{{ $key }}][product_id]" value="{{ $item['product_id'] }}">
                </div>
                <div class="flex items-center mt-4 sm:mt-0 sm:ml-4">
                  <button type="button"
                    class="quantity-button bg-gray-200 text-gray-700 w-8 h-8 rounded-full flex items-center justify-center text-lg font-bold"
                    onclick="updateQuantity(this, -1)">-</button>
                  <input type="text" value="{{ $item['quantity'] }}"
                    class="w-12 text-center border border-gray-300 rounded-md mx-2 py-1 font-medium" readonly
                    name="carts[{{ $key }}][quantity]" data-price="{{ $item['price'] }}">
                  <button type="button"
                    class="quantity-button bg-gray-200 text-gray-700 w-8 h-8 rounded-full flex items-center justify-center text-lg font-bold"
                    onclick="updateQuantity(this, 1)">+</button>
                  <button type="button"
                    class="text-gray-500 hover:text-red-600 ml-4 p-2 rounded-full hover:bg-gray-100 transition-colors duration-200"
                    onclick="removeItem(this)" data-key="{{ $key }}">
                    <i class="fas fa-trash-alt text-lg"></i>
                  </button>
                </div>
              </div>

            @endforeach

            <div id="empty-cart-message" class="{{ count($carts) === 0 ? '' : 'hidden' }} text-center py-10 text-gray-600 text-lg">
              <i class="fas fa-box-open text-6xl text-gray-300 mb-4 block"></i>
              <p>Giỏ hàng của bạn đang trống.</p>
              <a href="{{ route('index') }}" class="text-red-600 hover:underline mt-2 inline-block">Tiếp tục mua sắm</a>
            </div>
          </div>
          <button type="submit"
            class="bg-red-600 text-white px-6 py-3 rounded-lg font-semibold hover:bg-red-700 transition-colors duration-200 mt-6">
            Cập nhật đơn hàng
          </button>
        </form>
      </section>

      <section class="lg:col-span-1 bg-white p-6 rounded-xl shadow-lg h-fit sticky top-4">
        <h2 class="text-2xl font-bold text-gray-800 mb-6 flex items-center">
          <i class="fas fa-file-invoice-dollar text-red-600 mr-3"></i> Tóm tắt đơn hàng
        </h2>
        <div class="space-y-4 text-gray-700 text-lg">
          <div class="flex justify-between">
            <span>Tổng tiền sản phẩm:</span>
            <span id="subtotal" class="font-semibold">0₫</span>
          </div>
          <div class="flex justify-between">
            <span>Phí vận chuyển:</span>
            <span id="shipping-fee" class="font-semibold">Miễn phí</span>
          </div>
          <div class="flex justify-between">
            <span>Mã giảm giá:</span>
            <span class="font-semibold text-green-600">- 0₫</span>
          </div>
          <div class="border-t border-gray-200 pt-4 flex justify-between items-center text-2xl font-bold text-gray-900">
            <span>Tổng cộng:</span>
            <span id="total-amount" class="text-red-600">0₫</span>
          </div>
        </div>

        <div class="mt-8">
          <a href="{{ route('checkout') }}"
            class="block text-center w-full bg-red-600 text-white py-3 rounded-lg font-bold text-lg hover:bg-red-700 checkout-button">
            <i class="fas fa-credit-card mr-2"></i> Thanh toán
          </a>
          <a href="{{ route('index') }}"
            class="block text-center text-red-600 hover:underline mt-4 text-base font-medium">Tiếp tục mua
            sắm</a>
        </div>
      </section>
    </div>
  </main>
@endsection
@push('scripts')
  <script>const token = "{{ csrf_token() }}";</script>
  <script src="{{ asset('users/assets/js/cart.js') }}"></script>
@endpush
