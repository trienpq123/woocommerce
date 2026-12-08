@extends('users.index')
@push('styles')
    <link rel="stylesheet" href="{{ asset('users/assets/css/order.css') }}">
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
                    <span class="text-gray-700">Đơn hàng của tôi</span>
                </li>
            </ol>
        </nav>

        <h1 class="text-3xl font-extrabold text-gray-900 mb-6">Đơn hàng của tôi</h1>

        <!-- Order Filter -->
        <div class="bg-white p-6 rounded-xl shadow-lg mb-8">
            <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
                <div class="flex items-center gap-2">
                    <input type="text" placeholder="Tìm kiếm theo mã đơn hàng..."
                        class="px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-red-500">
                    <button class="bg-red-600 text-white px-6 py-2 rounded-lg hover:bg-red-700 transition-colors">
                        <i class="fas fa-search mr-2"></i> Tìm kiếm
                    </button>
                </div>
                <div class="flex items-center gap-2">
                    <select
                        class="px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-red-500">
                        <option value="">Tất cả trạng thái</option>
                        <option value="pending">Chờ xác nhận</option>
                        <option value="processing">Đang xử lý</option>
                        <option value="shipping">Đang vận chuyển</option>
                        <option value="completed">Hoàn thành</option>
                        <option value="cancelled">Đã hủy</option>
                    </select>
                    <select
                        class="px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-red-500">
                        <option value="">Tất cả phương thức thanh toán</option>
                        <option value="cod">Thanh toán khi nhận hàng</option>
                        <option value="bank">Chuyển khoản ngân hàng</option>
                        <option value="vnpay">VNPay</option>
                    </select>
                </div>
            </div>
        </div>

        <!-- Orders List -->
        @if($orders->isEmpty())
            <div class="bg-white p-12 rounded-xl shadow-lg text-center">
                <div class="text-gray-400 text-8xl mb-4">
                    <i class="fas fa-shopping-bag"></i>
                </div>
                <h3 class="text-xl font-semibold text-gray-700 mb-2">Bạn chưa có đơn hàng nào</h3>
                <p class="text-gray-500 mb-6">Hãy khám phá các sản phẩm hải sản ngon tại cửa hàng của chúng tôi</p>
                <a href="{{ route('index') }}"
                    class="bg-red-600 text-white px-8 py-3 rounded-lg font-semibold hover:bg-red-700 transition-colors">
                    <i class="fas fa-shopping-basket mr-2"></i> Tiếp tục mua sắm
                </a>
            </div>
        @else
            <div class="bg-white rounded-xl shadow-lg overflow-hidden">
                <div class="divide-y divide-gray-200">
                    @foreach ($orders as $order)
                        <div class="p-6 hover:bg-gray-50 transition-colors">
                            <div class="flex flex-col md:flex-row md:justify-between md:items-start gap-4">
                                <!-- Order Header -->
                                <div>
                                    <div class="flex items-center gap-2 mb-2">
                                        <span class="text-sm text-gray-500">Đơn hàng #</span>
                                        <span
                                            class="text-lg font-bold text-red-600">HHM-{{ date('Ymd', strtotime($order->created_at)) }}-{{ str_pad($order->id, 4, '0', STR_PAD_LEFT) }}</span>
                                        <span
                                            class="inline-block bg-gray-100 text-gray-600 px-2 py-1 rounded text-sm">{{ $order->status->label() }}</span>
                                    </div>
                                    <p class="text-sm text-gray-500">
                                        Đặt hàng ngày {{ date('d/m/Y H:i', strtotime($order->created_at)) }}
                                    </p>
                                </div>

                                <!-- Order Actions -->
                                <div class="flex flex-col sm:flex-row gap-2">
                                    <a href="{{ route('order.show', $order->id) }}"
                                        class="bg-red-600 text-white px-4 py-2 rounded-lg text-sm font-semibold hover:bg-red-700 transition-colors">
                                        <i class="fas fa-eye mr-2"></i> Xem chi tiết
                                    </a>
                                    
                                    @if($order->status->value === 'pending')
                                        <button type="button"
                                            class="bg-gray-100 text-gray-700 px-4 py-2 rounded-lg text-sm font-semibold hover:bg-gray-200 transition-colors">
                                            <i class="fas fa-times mr-2"></i> Hủy đơn hàng
                                        </button>
                                    @endif
                                </div>
                            </div>

                            <!-- Order Products -->
                            <div class="mt-4 grid grid-cols-1 md:grid-cols-3 gap-4">
                                <!-- Products -->
                                <div class="md:col-span-2">
                                    <h4 class="font-semibold text-gray-700 mb-2">Sản phẩm:</h4>
                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                        @foreach ($order->orderDetails as $detail)
                                            <div class="flex items-center gap-3">
                                                <img src="{{ $detail->product->get_image_url() }}" alt="{{ $detail->product->title }}"
                                                    class="w-16 h-16 rounded-md object-cover">
                                                <div class="flex-1 min-w-0">
                                                    <p class="text-sm font-medium text-gray-900 truncate">{{ $detail->product->title }}
                                                    </p>
                                                    @if ($detail->productVariant)
                                                        <p class="text-xs text-gray-500">Phiên bản:
                                                            {{ $detail->productVariant->name }}</p>
                                                    @endif
                                                    <p class="text-xs text-gray-500">{{ $detail->quantity }} x
                                                        {{ number_format($detail->price, 0, ',', '.') }}₫</p>
                                                </div>
                                            </div>
                                        @endforeach
                                        @if($order->orderDetails->count() > 2)
                                            <div class="flex items-center gap-3">
                                                <div class="w-16 h-16 rounded-md bg-gray-100 flex items-center justify-center">
                                                    <span class="text-xs text-gray-500">+{{ $order->orderDetails->count() - 2 }} sản
                                                        phẩm</span>
                                                </div>
                                            </div>
                                        @endif
                                    </div>
                                </div>

                                <!-- Order Summary -->
                                <div class="md:col-span-1">
                                    <h4 class="font-semibold text-gray-700 mb-2">Tóm tắt:</h4>
                                    <div class="bg-gray-50 p-3 rounded-lg">
                                        <p class="flex justify-between py-1 text-sm">
                                            <span class="text-gray-600">Số sản phẩm:</span>
                                            <span class="font-semibold">{{ $order->orderDetails->sum('quantity') }}</span>
                                        </p>
                                        <p class="flex justify-between py-1 text-sm">
                                            <span class="text-gray-600">Tổng tiền:</span>
                                            <span
                                                class="font-bold text-red-600">{{ number_format($order->total_amount, 0, ',', '.') }}₫</span>
                                        </p>
                                        <p class="flex justify-between py-1 text-sm">
                                            <span class="text-gray-600">Phương thức thanh toán:</span>
                                            <span class="font-medium">{{ $order?->payment_method?->label() }}</span>
                                        </p>
                                        <p class="flex justify-between py-1 text-sm">
                                            <span class="text-gray-600">Trạng thái thanh toán:</span>
                                            <span class="font-medium">{{ $order?->payment_status?->label() }}</span>
                                        </p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>

                      <!-- Pagination -->
      <div class="p-6 border-t border-gray-200">
        <div class="flex justify-between items-center">
          <div class="text-sm text-gray-700">
            Hiển thị <span class="font-medium">{{ $orders->firstItem() }}</span> đến <span class="font-medium">{{ $orders->lastItem() }}</span> của <span class="font-medium">{{ $orders->total() }}</span> đơn hàng
          </div>
          <div class="flex items-center gap-2">
            {{ $orders->links() }}
          </div>
        </div>
      </div>
            </div>
        @endif
    </main>
@endsection
@push('scripts')
    <script>
        // Filter functionality
        document.querySelector('input[type="text"]').addEventListener('keypress', function (e) {
            if (e.key === 'Enter') {
                document.querySelector('button.bg-red-600').click();
            }
        });

        // Cancel order functionality
        document.querySelectorAll('button:contains("Hủy đơn hàng")').forEach(function (button) {
            button.addEventListener('click', function () {
                if (confirm('Bạn có chắc chắn muốn hủy đơn hàng này?')) {
                    // Implement cancel order API call here
                    button.closest('.hover:bg-gray-50').classList.add('opacity-50');
                    button.disabled = true;
                    button.innerHTML = '<i class="fas fa-check mr-2"></i> Đã hủy';
                }
            });
        });
    </script>
@endpush
