@extends('users.index')
@push('styles')
    <link rel="stylesheet" href="{{ asset('users/assets/css/payment.css') }}">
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
                    <a href="{{ route('checkout') }}" class="text-red-600 hover:text-red-800">Thanh toán</a>
                    <svg class="fill-current w-3 h-3 mx-2" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 320 512">
                        <path
                            d="M285.476 272.971L91.132 467.314c-9.373 9.373-24.569 9.373-33.941 0l-22.667-22.667c-9.357-9.357-9.375-24.522-.04-33.901L188.505 256 34.484 101.255c-9.335-9.379-9.317-24.544.04-33.901l22.667-22.667c9.373-9.373 24.569-9.373 33.941 0L285.476 239.029c9.373 9.372 9.373 24.568 0 33.942z" />
                    </svg>
                </li>
                <li>
                    <span class="text-gray-700">Chuyển khoản ngân hàng</span>
                </li>
            </ol>
        </nav>

        <h1 class="text-3xl font-extrabold text-gray-900 mb-6">Thanh toán bằng chuyển khoản ngân hàng</h1>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
            <!-- Payment Instructions -->
            <div class="lg:col-span-2 bg-white p-8 rounded-xl shadow-lg">
                <h2 class="text-2xl font-bold text-gray-800 mb-6 flex items-center">
                    <i class="fas fa-university text-red-600 mr-3"></i> Thông tin chuyển khoản
                </h2>

                <div class="bg-gray-50 p-6 rounded-lg mb-6">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <h3 class="text-lg font-semibold text-gray-800 mb-3">Ngân hàng Vietcombank</h3>
                            <p class="text-gray-700 mb-2"><strong>Số tài khoản:</strong> 1234 5678 9010</p>
                            <p class="text-gray-700 mb-2"><strong>Chủ tài khoản:</strong> CÔNG TY TNHH HẢI SẢN NGON</p>
                            <p class="text-gray-700 mb-2"><strong>Chi nhánh:</strong> TP. Hồ Chí Minh</p>
                        </div>
                        <div>
                            <h3 class="text-lg font-semibold text-gray-800 mb-3">Ngân hàng Techcombank</h3>
                            <p class="text-gray-700 mb-2"><strong>Số tài khoản:</strong> 0987 6543 2100</p>
                            <p class="text-gray-700 mb-2"><strong>Chủ tài khoản:</strong> CÔNG TY TNHH HẢI SẢN NGON</p>
                            <p class="text-gray-700 mb-2"><strong>Chi nhánh:</strong> Quận 1, TP. Hồ Chí Minh</p>
                        </div>
                    </div>
                </div>

                <div class="bg-blue-50 p-6 rounded-lg mb-6 border-l-4 border-blue-500">
                    <h3 class="text-lg font-semibold text-blue-800 mb-3 flex items-center">
                        <i class="fas fa-info-circle text-blue-600 mr-2"></i> Lưu ý khi chuyển khoản
                    </h3>
                    <ul class="text-blue-700 space-y-2">
                        <li class="flex items-start">
                            <i class="fas fa-check-circle text-blue-600 mt-1 mr-2"></i>
                            <span>Chuyển khoản chính xác số tiền:
                                <strong>{{ number_format($order->total_amount, 0, ',', '.') }}₫</strong></span>
                        </li>
                        <li class="flex items-start">
                            <i class="fas fa-check-circle text-blue-600 mt-1 mr-2"></i>
                            <span>Nội dung chuyển khoản:
                                <strong>HHM-{{ date('Ymd', strtotime($order->created_at)) }}-{{ str_pad($order->id, 4, '0', STR_PAD_LEFT) }}</strong>
                                - {{ $order->name }}</span>
                        </li>
                        <li class="flex items-start">
                            <i class="fas fa-check-circle text-blue-600 mt-1 mr-2"></i>
                            <span>Chụp ảnh hoặc sao kê giao dịch để xác nhận thanh toán</span>
                        </li>
                        <li class="flex items-start">
                            <i class="fas fa-check-circle text-blue-600 mt-1 mr-2"></i>
                            <span>Liên hệ hotline <strong>1900 1234</strong> để xác nhận thanh toán trong vòng 24h</span>
                        </li>
                    </ul>
                </div>

                <div class="text-center">
                    <a href="{{ route('order.success', $order->id) }}"
                        class="bg-red-600 text-white py-3 px-6 rounded-lg font-semibold hover:bg-red-700 transition-colors">
                        <i class="fas fa-check-circle mr-2"></i> Tôi đã chuyển khoản, tiếp tục
                    </a>
                </div>
            </div>

            <!-- Order Summary -->
            <div class="lg:col-span-1 bg-white p-6 rounded-xl shadow-lg h-fit sticky top-4">
                <h2 class="text-2xl font-bold text-gray-800 mb-6 flex items-center">
                    <i class="fas fa-clipboard-list text-red-600 mr-3"></i> Tóm tắt đơn hàng
                </h2>
                <div class="space-y-4 text-gray-700 text-lg mb-6">
                    @foreach ($order->orderDetails as $detail)
                        @php
                            // dd($detail->product->image);
                        @endphp
                        <div class="flex items-center pb-2 border-b border-gray-100">
                            <img src="{{ $detail?->product?->image }}" alt="{{ $detail?->product?->title }}"
                                class="w-16 h-16 object-cover rounded-md mr-3">
                            <div class="flex-grow">
                                <p class="font-semibold text-gray-800">{{ $detail?->product?->title }}</p>
                                @if ($detail->productVariant)
                                    <p class="text-sm text-gray-500">{{ $detail->productVariant->name }}</p>
                                @endif
                                <p class="text-sm text-gray-500">x{{ $detail->quantity }}</p>
                            </div>
                            <span
                                class="font-semibold text-red-600">{{ number_format($detail->price * $detail->quantity, 0, ',', '.') }}₫</span>
                        </div>
                    @endforeach
                </div>
                <div class="flex justify-between pt-2">
                    <span>Tổng tiền sản phẩm:</span>
                    <span
                        class="font-semibold text-red-600 text-2xl">{{ number_format($order->sub_total, 0, ',', '.') }}₫</span>
                </div>
                <div class="flex justify-between">
                    <span>Phí vận chuyển:</span>
                    <span
                        class="font-semibold text-green-600">{{ number_format($order->total_amount - $order->sub_total, 0, ',', '.') }}₫</span>
                </div>
                <div class="flex justify-between">
                    <span>Mã giảm giá:</span>
                    <span class="font-semibold text-green-600">0₫</span>
                </div>
                <div
                    class="border-t border-gray-200 pt-4 flex justify-between items-center text-2xl font-bold text-gray-900">
                    <span>Tổng cộng:</span>
                    <span class="text-red-600">{{ number_format($order->total_amount, 0, ',', '.') }}₫</span>
                </div>
            </div>
        </div>
    </main>
@endsection
