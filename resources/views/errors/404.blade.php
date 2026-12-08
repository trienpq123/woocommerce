@extends('users.index')
@push('styles')
  <link rel="stylesheet" href="{{ asset('users/assets/css/404.css') }}">
@endpush
@section('content')
    <main class="container mx-auto px-4 py-8 flex justify-center items-center min-h-[calc(100vh-200px)]">
        <div class="bg-white p-8 rounded-xl shadow-2xl w-full max-w-xl text-center error-container">
            <div class="text-red-500 text-8xl mb-6 error-icon">
                <i class="fas fa-exclamation-triangle"></i>
            </div>
            <h1 class="text-5xl font-extrabold text-gray-900 mb-4">404 - Không tìm thấy trang</h1>
            <p class="text-lg text-gray-700 mb-8">
                Rất tiếc, trang bạn đang tìm kiếm không tồn tại hoặc đã bị gỡ bỏ.
                Có thể bạn đã nhập sai địa chỉ hoặc liên kết đã bị hỏng.
            </p>

            <div class="flex flex-col sm:flex-row justify-center space-y-4 sm:space-y-0 sm:space-x-4">
                <a href="#" class="bg-red-600 text-white py-3 px-6 rounded-lg font-bold text-lg hover:bg-red-700 action-button">
                    <i class="fas fa-home mr-2"></i> Về trang chủ
                </a>
                <a href="#" class="bg-blue-600 text-white py-3 px-6 rounded-lg font-bold text-lg hover:bg-blue-700 action-button">
                    <i class="fas fa-search mr-2"></i> Tìm kiếm sản phẩm
                </a>
                <a href="#" class="bg-gray-600 text-white py-3 px-6 rounded-lg font-bold text-lg hover:bg-gray-700 action-button">
                    <i class="fas fa-headset mr-2"></i> Liên hệ hỗ trợ
                </a>
            </div>

            <p class="text-sm text-gray-500 mt-8">
                Nếu bạn tin rằng đây là một lỗi, vui lòng liên hệ với chúng tôi.
            </p>
        </div>
    </main>
@endsection