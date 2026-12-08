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
                <li class="flex items-center">
                    <a href="{{ route('order') }}" class="text-red-600 hover:text-red-800">Đơn hàng của tôi</a>
                    <svg class="fill-current w-3 h-3 mx-2" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 320 512">
                        <path
                            d="M285.476 272.971L91.132 467.314c-9.373 9.373-24.569 9.373-33.941 0l-22.667-22.667c-9.357-9.357-9.375-24.522-.04-33.901L188.505 256 34.484 101.255c-9.335-9.379-9.317-24.544.04-33.901l22.667-22.667c9.373-9.373 24.569-9.373 33.941 0L285.476 239.029c9.373 9.372 9.373 24.568 0 33.942z" />
                    </svg>
                </li>
                <li>
                    <span class="text-gray-700">Chi tiết đơn hàng</span>
                </li>
            </ol>
        </nav>

        <h1 class="text-3xl font-extrabold text-gray-900 mb-6">Chi tiết đơn hàng</h1>

        <div class="bg-white rounded-xl shadow-lg overflow-hidden">
            <!-- Order Header -->
            <div class="bg-gradient-to-r from-red-600 to-red-700 text-white p-6">
                <div class="flex flex-col md:flex-row md:justify-between md:items-center">
                    <div>
                        <h2 class="text-2xl font-bold">Đơn hàng
                            #HHM-{{ date('Ymd', strtotime($order->created_at)) }}-{{ str_pad($order->id, 4, '0', STR_PAD_LEFT) }}
                        </h2>
                        <p class="text-red-100 mt-1">Đặt hàng ngày {{ date('d/m/Y H:i', strtotime($order->created_at)) }}
                        </p>
                    </div>
                    <div class="mt-4 md:mt-0">
                        <span class="inline-block bg-white text-red-600 px-4 py-2 rounded-full font-semibold">
                            {{ $order->status->label() }}
                        </span>
                    </div>
                </div>
            </div>

            <div class="p-6">
                <!-- Order Information -->
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-8 mb-8">
                    <!-- Customer Information -->
                    <div>
                        <h3 class="text-xl font-bold text-gray-800 mb-4 flex items-center">
                            <i class="fas fa-user text-red-600 mr-2"></i> Thông tin khách hàng
                        </h3>
                        <div class="bg-gray-50 p-4 rounded-lg">
                            <p class="flex justify-between py-2 border-b border-gray-200">
                                <span class="font-semibold">Họ và tên:</span>
                                <span>{{ $order->name }}</span>
                            </p>
                            <p class="flex justify-between py-2 border-b border-gray-200">
                                <span class="font-semibold">Số điện thoại:</span>
                                <span>{{ $order->phone }}</span>
                            </p>
                            <p class="flex justify-between py-2 border-b border-gray-200">
                                <span class="font-semibold">Email:</span>
                                <span>{{ $order->email }}</span>
                            </p>
                            <p class="flex justify-between py-2">
                                <span class="font-semibold">Địa chỉ:</span>
                                <span>{{ $order->address }}</span>
                            </p>
                        </div>
                    </div>

                    <!-- Order Summary -->
                    <div>
                        <h3 class="text-xl font-bold text-gray-800 mb-4 flex items-center">
                            <i class="fas fa-clipboard-list text-red-600 mr-2"></i> Tóm tắt đơn hàng
                        </h3>
                        <div class="bg-gray-50 p-4 rounded-lg">
                            <p class="flex justify-between py-2 border-b border-gray-200">
                                <span class="font-semibold">Tổng tiền sản phẩm:</span>
                                <span>{{ number_format($order->sub_total, 0, ',', '.') }}₫</span>
                            </p>
                            <p class="flex justify-between py-2 border-b border-gray-200">
                                <span class="font-semibold">Phí vận chuyển:</span>
                                <span>{{ number_format($order->total_amount - $order->sub_total, 0, ',', '.') }}₫</span>
                            </p>
                            <p class="flex justify-between py-2 text-xl font-bold text-red-600">
                                <span>Tổng cộng:</span>
                                <span>{{ number_format($order->total_amount, 0, ',', '.') }}₫</span>
                            </p>
                            <p class="flex justify-between py-2 mt-4">
                                <span class="font-semibold">Phương thức thanh toán:</span>
                                <span>{{ $order->payment_method->label() }}</span>
                            </p>
                            <p class="flex justify-between py-2">
                                <span class="font-semibold">Trạng thái thanh toán:</span>
                                <span>{{ $order->payment_status->label() }}</span>
                            </p>
                        </div>
                    </div>
                </div>

                <!-- Products List -->
                <div class="mb-8">
                    <h3 class="text-xl font-bold text-gray-800 mb-4 flex items-center">
                        <i class="fas fa-shopping-cart text-red-600 mr-2"></i> Sản phẩm đã đặt
                    </h3>
                    <div class="border border-gray-200 rounded-lg overflow-hidden">
                        <table class="w-full">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th
                                        class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                        Sản phẩm</th>
                                    <th
                                        class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                        Đơn giá</th>
                                    <th
                                        class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                        Số lượng</th>
                                    <th
                                        class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                        Thành tiền</th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-gray-200">
                                @foreach ($order->orderDetails as $detail)
                                    <tr>
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            <div class="flex items-center">
                                                <div class="flex-shrink-0 h-16 w-16">
                                                    <img src="{{ $detail->product->get_image_url() }}" alt="{{ $detail->product->title }}"
                                                        class="h-16 w-16 rounded-md object-cover">
                                                </div>
                                                <div class="ml-4">
                                                    <div class="text-sm font-medium text-gray-900">{{ $detail->product->title }}
                                                    </div>
                                                    @if ($detail->productVariant)
                                                        <div class="text-sm text-gray-500">Phiên bản:
                                                            {{ $detail->productVariant->name }}</div>
                                                    @endif
                                                </div>
                                            </div>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            <div class="text-sm text-gray-900">{{ number_format($detail->price, 0, ',', '.') }}₫
                                            </div>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            <div class="text-sm text-gray-900">{{ $detail->quantity }}</div>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-red-600">
                                            {{ number_format($detail->sub_total, 0, ',', '.') }}₫
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Notes -->
                @if ($order->note)
                    <div class="mb-8">
                        <h3 class="text-xl font-bold text-gray-800 mb-4 flex items-center">
                            <i class="fas fa-sticky-note text-red-600 mr-2"></i> Ghi chú
                        </h3>
                        <div class="bg-gray-50 p-4 rounded-lg">
                            <p class="text-gray-700">{{ $order->note }}</p>
                        </div>
                    </div>
                @endif

                <!-- Action Buttons -->
                <div class="flex flex-col sm:flex-row justify-between gap-4">
                    <a href="{{ route('order') }}"
                        class="bg-gray-100 text-gray-700 py-3 px-6 rounded-lg font-semibold hover:bg-gray-200 transition-colors ">
                        <i class="fas fa-arrow-left mr-2"></i> Quay lại danh sách đơn hàng
                    </a>
                    <div class="flex gap-4">
                        <a href="{{ route('mypage.invoice.preview', $order->id) }}"
                            target="_blank" class="bg-gray-100 text-gray-700 px-4 py-2 rounded-lg font-semibold hover:bg-gray-200 transition-colors flex items-center gap-2">
                            👁 Xem hóa đơn
                        </a>
                        <a href="{{ route('mypage.invoice.download', $order->id) }}"
                            class="bg-blue-600 text-white px-4 py-2 rounded-lg font-semibold hover:bg-blue-700 transition-colors flex items-center gap-2">
                            📥 Tải hóa đơn PDF
                        </a>
                        <button type="button"
                            class="bg-green-600 text-white px-4 py-2 rounded-lg font-semibold hover:bg-green-700 transition-colors flex items-center gap-2">
                            <i class="fas fa-repeat mr-2"></i> Đặt lại đơn hàng
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </main>
@endsection
@push('scripts')
    <script>
        // Print functionality
        document.querySelector('.bg-blue-600').addEventListener('click', function () {
            window.print();
        });
    </script>
@endpush
