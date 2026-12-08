@extends('users.index')
@push('styles')
  <link rel="stylesheet" href="{{ asset('users/assets/css/contact.css') }}">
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
      <span class="text-gray-700">Liên hệ</span>
      </li>
    </ol>
    </nav>

    <h1 class="text-3xl font-extrabold text-gray-900 mb-6">Liên hệ với chúng tôi</h1>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
    <section class="bg-white p-8 rounded-xl shadow-lg">
      <h2 class="text-2xl font-bold text-gray-800 mb-6 flex items-center">
      <i class="fas fa-info-circle text-red-600 mr-3"></i> Thông tin liên hệ
      </h2>
      <div class="space-y-6 text-gray-700 text-lg">
      <div class="flex items-start info-card p-4 rounded-lg bg-gray-50 shadow-sm">
        <i class="fas fa-map-marker-alt text-red-500 text-2xl mr-4 mt-1"></i>
        <div>
        <p class="font-semibold">Địa chỉ:</p>
        <p>123 Đường ABC, Phường XYZ, Quận 1, TP. Hồ Chí Minh</p>
        </div>
      </div>
      <div class="flex items-start info-card p-4 rounded-lg bg-gray-50 shadow-sm">
        <i class="fas fa-phone-alt text-red-500 text-2xl mr-4 mt-1"></i>
        <div>
        <p class="font-semibold">Điện thoại:</p>
        <p><a href="tel:19001234" class="text-blue-600 hover:underline">1900 1234</a> (Tổng đài hỗ trợ)</p>
        <p><a href="tel:02873009999" class="text-blue-600 hover:underline">028 7300 9999</a> (Hotline)</p>
        </div>
      </div>
      <div class="flex items-start info-card p-4 rounded-lg bg-gray-50 shadow-sm">
        <i class="fas fa-envelope text-red-500 text-2xl mr-4 mt-1"></i>
        <div>
        <p class="font-semibold">Email:</p>
        <p><a href="mailto:support@hoanghamobile.com"
          class="text-blue-600 hover:underline">support@hoanghamobile.com</a></p>
        </div>
      </div>
      <div class="flex items-start info-card p-4 rounded-lg bg-gray-50 shadow-sm">
        <i class="fas fa-clock text-red-500 text-2xl mr-4 mt-1"></i>
        <div>
        <p class="font-semibold">Giờ làm việc:</p>
        <p>Thứ Hai - Thứ Bảy: 8:00 AM - 9:00 PM</p>
        <p>Chủ Nhật: 9:00 AM - 6:00 PM</p>
        </div>
      </div>
      </div>
    </section>

    <section class="bg-white p-8 rounded-xl shadow-lg">
      <h2 class="text-2xl font-bold text-gray-800 mb-6 flex items-center">
      <i class="fas fa-paper-plane text-red-600 mr-3"></i> Gửi tin nhắn cho chúng tôi
      </h2>
      <form class="space-y-6">
      <div>
        <label for="name" class="block text-gray-700 text-base font-semibold mb-2">Họ và tên:</label>
        <input type="text" id="name" name="name" class="w-full p-3 border border-gray-300 rounded-lg form-input-field"
        placeholder="Nhập họ và tên của bạn" required>
      </div>
      <div>
        <label for="email" class="block text-gray-700 text-base font-semibold mb-2">Email:</label>
        <input type="email" id="email" name="email"
        class="w-full p-3 border border-gray-300 rounded-lg form-input-field"
        placeholder="Nhập địa chỉ email của bạn" required>
      </div>
      <div>
        <label for="phone" class="block text-gray-700 text-base font-semibold mb-2">Số điện thoại (tùy chọn):</label>
        <input type="tel" id="phone" name="phone"
        class="w-full p-3 border border-gray-300 rounded-lg form-input-field"
        placeholder="Nhập số điện thoại của bạn">
      </div>
      <div>
        <label for="subject" class="block text-gray-700 text-base font-semibold mb-2">Chủ đề:</label>
        <input type="text" id="subject" name="subject"
        class="w-full p-3 border border-gray-300 rounded-lg form-input-field" placeholder="Chủ đề tin nhắn của bạn"
        required>
      </div>
      <div>
        <label for="message" class="block text-gray-700 text-base font-semibold mb-2">Nội dung tin nhắn:</label>
        <textarea id="message" name="message" rows="6"
        class="w-full p-3 border border-gray-300 rounded-lg form-input-field resize-y"
        placeholder="Nhập nội dung tin nhắn của bạn" required></textarea>
      </div>
      <button type="submit"
        class="w-full bg-red-600 text-white py-3 rounded-lg font-bold text-lg hover:bg-red-700 submit-button">
        <i class="fas fa-paper-plane mr-2"></i> Gửi tin nhắn
      </button>
      </form>
    </section>
    </div>

    <section class="mt-8 bg-white p-6 rounded-xl shadow-lg">
    <h2 class="text-2xl font-bold text-gray-800 mb-6 flex items-center">
      <i class="fas fa-map-marked-alt text-red-600 mr-3"></i> Vị trí của chúng tôi
    </h2>
    <div class="relative w-full overflow-hidden rounded-lg" style="padding-top: 56.25%;"> <iframe
      src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3919.4999999999995!2d106.69999999999999!3d10.776098!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x31752f3e8b0b0b0b%3A0x31752f3e8b0b0b0b!2sHoangHaMobile!5e0!3m2!1sen!2s!4v1678888888888!5m2!1sen!2s"
      width="100%" height="100%" style="border:0;" allowfullscreen="" loading="lazy"
      referrerpolicy="no-referrer-when-downgrade" class="absolute top-0 left-0 w-full h-full rounded-lg"></iframe>
    </div>
    </section>
  </main>
@endsection
