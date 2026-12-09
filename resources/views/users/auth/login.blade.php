@extends('users.index')
@push('styles')
  <link rel="stylesheet" href="{{ asset('users/assets/css/login.css') }}">
@endpush
@section('content')
  <main class="storefront-main container mx-auto px-4 py-8 flex justify-center items-center min-h-[calc(100vh-200px)]">
    <div class="bg-white p-8 rounded-xl shadow-2xl w-full max-w-md auth-card">
      <h1 class="text-3xl font-extrabold text-gray-900 text-center mb-6">Chào mừng trở lại!</h1>

      <div class="flex justify-center border-b border-gray-200 mb-8">
        <button id="loginTab" class="py-3 px-6 text-lg tab-button active" data-form="login-form">Đăng nhập</button>
        <button id="registerTab" class="py-3 px-6 text-lg tab-button" data-form="register-form">Đăng ký</button>
      </div>

      <form id="login-form" class="space-y-6" action="{{ route('loginPost') }}" method="POST">
        @csrf
        <div>
          <label for="login_email_phone" class="block text-gray-700 text-base font-semibold mb-2">Email hoặc Số điện
            thoại:</label>
          <input type="text" id="login_email_phone" name="email_phone"
            class="w-full p-3 border border-gray-300 rounded-lg form-input-field @error('email') border-red-500 @enderror"
            placeholder="Nhập email hoặc số điện thoại" value="{{ old('email_phone') }}">
          @error('email')
            <p class="text-red-500 text-sm">{{ $message }}</p>
          @enderror
        </div>
        <div>
          <label for="login_password" class="block text-gray-700 text-base font-semibold mb-2">Mật khẩu:</label>
          <input type="password" id="login_password" name="password"
            class="w-full p-3 border border-gray-300 rounded-lg form-input-field @error('password') border-red-500 @enderror"
            placeholder="Nhập mật khẩu">
          @error('password')
            <p class="text-red-500 text-sm">{{ $message }}</p>
          @enderror
        </div>
        <div class="flex justify-end">
          <a href="{{ Route::has('password.request') ? route('password.request') : '#' }}" class="text-sm text-blue-600 hover:underline font-medium">Quên mật khẩu?</a>
        </div>
        <button type="submit"
          class="w-full bg-red-600 text-white py-3 rounded-lg font-bold text-lg hover:bg-red-700 auth-button">
          <i class="fas fa-sign-in-alt mr-2"></i> Đăng nhập
        </button>

        <div class="relative flex items-center justify-center my-6">
          <div class="absolute inset-0 flex items-center">
            <div class="w-full border-t border-gray-300"></div>
          </div>
          <div class="relative bg-white px-4 text-sm text-gray-500">Hoặc đăng nhập với</div>
        </div>

        <div class="flex flex-col space-y-3">
          <a href="{{ route('social.redirect', 'google') }}"
            class="w-full bg-white text-gray-700 py-2.5 rounded-lg flex items-center justify-center font-semibold social-button">
            <i class="fab fa-google text-red-500 text-xl mr-3"></i> Đăng nhập với Google
          </a>
          <a href="{{ route('social.redirect', 'facebook') }}"
            class="w-full bg-white text-gray-700 py-2.5 rounded-lg flex items-center justify-center font-semibold social-button">
            <i class="fab fa-facebook-f text-blue-600 text-xl mr-3"></i> Đăng nhập với Facebook
          </a>
        </div>
      </form>

      <form id="register-form" class="space-y-6 hidden" method="POST" action="{{ route('register') }}">
        @csrf
        <div class="grid grid-cols-2 gap-4">
          <div>
            <label for="register_first_name" class="block text-gray-700 text-base font-semibold mb-2">Họ</label>
            <input type="text" id="register_first_name" name="first_name"
              class="w-full p-3 border border-gray-300 rounded-lg form-input-field {{ $errors->has('first_name') ? 'border-red-500' : '' }}"
              placeholder="Nhập họ">
            @error('first_name')
              <span class="text-red-500">{{ $message }}</span>
            @enderror
          </div>
          <div>
            <label for="register_last_name" class="block text-gray-700 text-base font-semibold mb-2">Tên</label>
            <input type="text" id="register_last_name" name="last_name"
              class="w-full p-3 border border-gray-300 rounded-lg form-input-field {{ $errors->has('last_name') ? 'border-red-500' : '' }}"
              placeholder="Nhập tên">
            @error('last_name')
              <span class="text-red-500">{{ $message }}</span>
            @enderror
          </div>
        </div>
        <div>
          <label for="register_email" class="block text-gray-700 text-base font-semibold mb-2">Email</label>
          <input type="text" id="register_email" name="email"
            class="w-full p-3 border border-gray-300 rounded-lg form-input-field {{ $errors->has('email') ? 'border-red-500' : '' }}"
            placeholder="Nhập email hoặc số điện thoại">
          @error('email')
            <span class="text-red-500">{{ $message }}</span>
          @enderror
        </div>
        <label for="register_phone" class="block text-gray-700 text-base font-semibold mb-2">Số điện thoại</label>
        <input type="text" id="register_phone" name="phone"
          class="w-full p-3 border border-gray-300 rounded-lg form-input-field {{ $errors->has('phone') ? 'border-red-500' : '' }}"
          placeholder="Nhập số điện thoại">
        @error('phone')
          <span class="text-red-500">{{ $message }}</span>
        @enderror
        <div>
          <label for="register_password" class="block text-gray-700 text-base font-semibold mb-2">Mật khẩu:</label>
          <input type="password" id="register_password" name="password"
            class="w-full p-3 border border-gray-300 rounded-lg form-input-field {{ $errors->has('password') ? 'border-red-500' : '' }}"
            placeholder="Nhập mật khẩu">
          @error('password')
            <span class="text-red-500">{{ $message }}</span>
          @enderror
        </div>
        <div>
          <label for="register_confirm_password" class="block text-gray-700 text-base font-semibold mb-2">Xác nhận mật
            khẩu:</label>
          <input type="password" id="register_confirm_password" name="password_confirmation"
            class="w-full p-3 border border-gray-300 rounded-lg form-input-field {{ $errors->has('password_confirmation') ? 'border-red-500' : '' }}"
            placeholder="Nhập lại mật khẩu">
          @error('password_confirmation')
            <span class="text-red-500">{{ $message }}</span>
          @enderror
        </div>
        <button type="submit"
          class="w-full bg-red-600 text-white py-3 rounded-lg font-bold text-lg hover:bg-red-700 auth-button">
          <i class="fas fa-user-plus mr-2"></i> Đăng ký tài khoản
        </button>

        <div class="relative flex items-center justify-center my-6">
          <div class="absolute inset-0 flex items-center">
            <div class="w-full border-t border-gray-300"></div>
          </div>
          <div class="relative bg-white px-4 text-sm text-gray-500">Hoặc đăng ký với</div>
        </div>

        <div class="flex flex-col space-y-3">
          <button type="button"
            class="w-full bg-white text-gray-700 py-2.5 rounded-lg flex items-center justify-center font-semibold social-button">
            <i class="fab fa-google text-red-500 text-xl mr-3"></i> Đăng ký với Google
          </button>
          <button type="button"
            class="w-full bg-white text-gray-700 py-2.5 rounded-lg flex items-center justify-center font-semibold social-button">
            <i class="fab fa-facebook-f text-blue-600 text-xl mr-3"></i> Đăng ký với Facebook
          </button>
        </div>
      </form>
    </div>
  </main>
@endsection
@push('scripts')
  <script src="{{ asset('users/assets/js/login.js') }}"></script>
@endpush
