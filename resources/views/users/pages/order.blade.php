@extends('users.index')
@push('styles')
  <link rel="stylesheet" href="{{ asset('users/assets/css/order.css') }}">
@endpush
@section('content')
  <main class="storefront-main container mx-auto px-4 py-8 flex justify-center items-center min-h-[calc(100vh-200px)]">
    <div class="bg-white p-8 rounded-xl shadow-2xl w-full max-w-2xl text-center success-card">
      <div class="text-green-500 text-6xl mb-6 success-icon">
        <i class="fas fa-check-circle"></i>
      </div>
      <h1 class="text-4xl font-extrabold text-gray-900 mb-4">Đặt hàng thành công!</h1>
      <p class="text-lg text-gray-700 mb-8">
        Cảm ơn bạn đã mua sắm tại HoangHaMobile. Đơn hàng của bạn đã được đặt thành công và đang chờ xử lý.
      </p>

      <div class="bg-gray-50 p-6 rounded-lg mb-8 text-left">
        <h2 class="text-xl font-bold text-gray-800 mb-4 flex items-center">
          <i class="fas fa-clipboard-list text-red-600 mr-2"></i> Thông tin đơn hàng
        </h2>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-gray-700">
          <div>
            <p><span class="font-semibold">Mã đơn hàng:</span> <span
                class="text-red-600 font-bold">#HHM-{{ date('Ymd', strtotime($order->created_at)) }}-{{ str_pad($order->id, 4, '0', STR_PAD_LEFT) }}</span>
            </p>
            <p><span class="font-semibold">Ngày đặt hàng:</span> {{ date('d/m/Y', strtotime($order->created_at)) }}</p>
            <p><span class="font-semibold">Tổng tiền:</span> <span
                class="text-red-600 font-bold">{{ number_format($order->total, 0, ',', '.') }}₫</span></p>
            <p><span class="font-semibold">Phương thức thanh toán:</span> {{ $order->payment_method->label() }}</p>
          </div>
          <div>
            <p><span class="font-semibold">Tên người nhận:</span> {{ $order->name }}</p>
            <p><span class="font-semibold">Số điện thoại:</span> {{ $order->phone }}</p>
            <p><span class="font-semibold">Địa chỉ giao hàng:</span> {{ $order->address }}</p>
            <p><span class="font-semibold">Thời gian dự kiến giao hàng:</span> 2-3 ngày làm việc</p>
          </div>
        </div>

        <div class="mt-6 border-t border-gray-200 pt-4">
          <h3 class="text-lg font-bold text-gray-800 mb-3">Sản phẩm đã đặt:</h3>
          <ul class="space-y-3">
            @foreach ($order->orderDetails as $detail)
              <li class="flex items-center product-item-summary p-2 rounded-md">
                <img src="{{ $detail->product->get_image_url() }}" alt="{{ $detail->product->title }}"
                  class="w-16 h-16 object-cover rounded-md mr-3">
                <div class="flex-grow">
                  <p class="font-semibold text-gray-800">{{ $detail->product->title }}</p>
                  @if ($detail->productVariant)
                    <p class="text-sm text-gray-500">Phiên bản: {{ $detail->productVariant->name }}</p>
                  @endif
                </div>
                <span class="font-semibold text-red-600">{{ number_format($detail->price, 0, ',', '.') }}₫ x
                  {{ $detail->quantity }}</span>
              </li>
            @endforeach
          </ul>
        </div>
      </div>

      <div class="flex flex-col sm:flex-row justify-center space-y-4 sm:space-y-0 sm:space-x-4">
        <a href="{{ route('order.show', $order->id) }}"
          class="bg-red-600 text-white py-3 px-6 rounded-lg font-bold text-lg hover:bg-red-700 action-button">
          <i class="fas fa-eye mr-2"></i> Xem chi tiết đơn hàng
        </a>
        <a href="{{ route('index') }}"
          class="bg-blue-600 text-white py-3 px-6 rounded-lg font-bold text-lg hover:bg-blue-700 action-button">
          <i class="fas fa-shopping-bag mr-2"></i> Tiếp tục mua sắm
        </a>
      </div>
    </div>
  </main>
@endsection
