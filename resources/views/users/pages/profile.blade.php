@extends('users.index')
@push('styles')
  <link rel="stylesheet" href="{{ asset('users/assets/css/profile.css') }}">
@endpush
@section('content')
  <main class="storefront-main container mx-auto px-4 py-8" x-data="{ section: 'profile-info' }">
    <nav class="text-sm text-gray-500 mb-4" aria-label="Breadcrumb">
      <ol class="list-none p-0 inline-flex">
        <li class="flex items-center">
          <a href="{{ route('index') }}" class="text-red-600 hover:text-red-800">Trang chủ</a>
          <svg class="fill-current w-3 h-3 mx-2" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 320 512">
            <path d="M285.476 272.971L91.132 467.314c-9.373 9.373-24.569 9.373-33.941 0l-22.667-22.667c-9.357-9.357-9.375-24.522-.04-33.901L188.505 256 34.484 101.255c-9.335-9.379-9.317-24.544.04-33.901l22.667-22.667c9.373-9.373 24.569-9.373 33.941 0L285.476 239.029c9.373 9.372 9.373 24.568 0 33.942z" />
          </svg>
        </li>
        <li><span class="text-gray-700">Hồ sơ của tôi</span></li>
      </ol>
    </nav>

    @if(session('success'))
      <div class="mb-4 p-3 bg-green-100 text-green-700 rounded-lg">{{ session('success') }}</div>
    @endif
    @if(session('error'))
      <div class="mb-4 p-3 bg-red-100 text-red-700 rounded-lg">{{ session('error') }}</div>
    @endif

    <h1 class="text-3xl font-extrabold text-gray-900 mb-6">Hồ sơ của tôi</h1>

    <div class="grid grid-cols-1 lg:grid-cols-4 gap-8">
      {{-- Sidebar --}}
      <aside class="lg:col-span-1 bg-white p-6 rounded-xl shadow-lg h-fit sticky top-4">
        <div class="text-center mb-6">
          @if($user->avatar)
            <img src="{{ asset('storage/' . $user->avatar) }}" alt="Ảnh đại diện"
              class="w-24 h-24 rounded-full mx-auto mb-3 border-4 border-red-200 shadow-md object-cover">
          @else
            <div class="w-24 h-24 rounded-full mx-auto mb-3 border-4 border-red-200 shadow-md bg-red-100 flex items-center justify-center">
              <span class="text-3xl font-bold text-red-600">{{ strtoupper(substr($user->first_name, 0, 1)) }}</span>
            </div>
          @endif
          <p class="text-xl font-bold text-gray-800">{{ $user->name }}</p>
          <p class="text-sm text-gray-500">{{ $user->email }}</p>
        </div>

        <nav class="space-y-2">
          <button @click="section = 'profile-info'"
            :class="section === 'profile-info' ? 'bg-red-50 text-red-600' : 'text-gray-700 hover:bg-gray-50'"
            class="w-full flex items-center p-3 rounded-lg transition-colors">
            <i class="fas fa-user-circle text-xl mr-3"></i> Thông tin cá nhân
          </button>
          <button @click="section = 'order-history'"
            :class="section === 'order-history' ? 'bg-red-50 text-red-600' : 'text-gray-700 hover:bg-gray-50'"
            class="w-full flex items-center p-3 rounded-lg transition-colors">
            <i class="fas fa-box-open text-xl mr-3"></i> Lịch sử đơn hàng
          </button>
          <button @click="section = 'shipping-addresses'"
            :class="section === 'shipping-addresses' ? 'bg-red-50 text-red-600' : 'text-gray-700 hover:bg-gray-50'"
            class="w-full flex items-center p-3 rounded-lg transition-colors">
            <i class="fas fa-map-marker-alt text-xl mr-3"></i> Địa chỉ giao hàng
          </button>
          <button @click="section = 'change-password'"
            :class="section === 'change-password' ? 'bg-red-50 text-red-600' : 'text-gray-700 hover:bg-gray-50'"
            class="w-full flex items-center p-3 rounded-lg transition-colors">
            <i class="fas fa-key text-xl mr-3"></i> Đổi mật khẩu
          </button>
          <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit"
              class="w-full flex items-center p-3 rounded-lg text-gray-700 hover:text-red-600 hover:bg-red-50 transition-colors">
              <i class="fas fa-sign-out-alt text-xl mr-3"></i> Đăng xuất
            </button>
          </form>
        </nav>
      </aside>

      {{-- Content --}}
      <section class="lg:col-span-3 space-y-6">

        {{-- Thông tin cá nhân --}}
        <div x-show="section === 'profile-info'" class="bg-white p-8 rounded-xl shadow-lg">
          <h2 class="text-2xl font-bold text-gray-800 mb-6 flex items-center">
            <i class="fas fa-user-edit text-red-600 mr-3"></i> Chỉnh sửa thông tin cá nhân
          </h2>
          <form action="{{ route('profile.update') }}" method="POST" class="space-y-6">
            @csrf
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
              <div>
                <label class="block text-gray-700 text-base font-semibold mb-2">Họ:</label>
                <input type="text" name="first_name" value="{{ old('first_name', $user->first_name) }}"
                  class="w-full p-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500 focus:outline-none @error('first_name') border-red-500 @enderror">
                @error('first_name')<p class="text-red-500 text-sm mt-1">{{ $message }}</p>@enderror
              </div>
              <div>
                <label class="block text-gray-700 text-base font-semibold mb-2">Tên:</label>
                <input type="text" name="last_name" value="{{ old('last_name', $user->last_name) }}"
                  class="w-full p-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500 focus:outline-none @error('last_name') border-red-500 @enderror">
                @error('last_name')<p class="text-red-500 text-sm mt-1">{{ $message }}</p>@enderror
              </div>
            </div>
            <div>
              <label class="block text-gray-700 text-base font-semibold mb-2">Số điện thoại:</label>
              <input type="tel" name="phone" value="{{ old('phone', $user->phone) }}"
                class="w-full p-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500 focus:outline-none">
            </div>
            <div>
              <label class="block text-gray-700 text-base font-semibold mb-2">Email:</label>
              <input type="email" value="{{ $user->email }}"
                class="w-full p-3 border border-gray-200 rounded-lg bg-gray-50 text-gray-500 cursor-not-allowed" readonly>
            </div>
            <button type="submit"
              class="bg-red-600 text-white py-3 px-6 rounded-lg font-bold text-lg hover:bg-red-700 transition-colors">
              <i class="fas fa-save mr-2"></i> Lưu thay đổi
            </button>
          </form>
        </div>

        {{-- Lịch sử đơn hàng --}}
        <div x-show="section === 'order-history'" class="bg-white p-8 rounded-xl shadow-lg">
          <h2 class="text-2xl font-bold text-gray-800 mb-6 flex items-center">
            <i class="fas fa-history text-red-600 mr-3"></i> Lịch sử đơn hàng
          </h2>
          @if($orders->isEmpty())
            <p class="text-gray-500 text-center py-8">Bạn chưa có đơn hàng nào.</p>
          @else
            <div class="overflow-x-auto">
              <table class="min-w-full bg-white rounded-lg border border-gray-200">
                <thead>
                  <tr class="bg-gray-100 text-left text-sm font-semibold text-gray-700">
                    <th class="py-3 px-4 border-b">Mã đơn hàng</th>
                    <th class="py-3 px-4 border-b">Ngày đặt</th>
                    <th class="py-3 px-4 border-b">Tổng tiền</th>
                    <th class="py-3 px-4 border-b">Trạng thái</th>
                    <th class="py-3 px-4 border-b">Chi tiết</th>
                  </tr>
                </thead>
                <tbody>
                  @foreach($orders as $order)
                    <tr class="border-b border-gray-200 hover:bg-gray-50">
                      <td class="py-3 px-4 text-gray-800">#{{ $order->id }}</td>
                      <td class="py-3 px-4 text-gray-600">{{ $order->created_at->format('d/m/Y') }}</td>
                      <td class="py-3 px-4 text-red-600 font-semibold">{{ number_format($order->total_amount) }}₫</td>
                      <td class="py-3 px-4">
                        <span class="px-2 py-1 rounded-full text-xs font-medium
                          @if($order->status === \App\Enums\OrderStatus::DELIVERED) bg-green-100 text-green-700
                          @elseif($order->status === \App\Enums\OrderStatus::CANCEL) bg-gray-100 text-gray-600
                          @elseif($order->status === \App\Enums\OrderStatus::PROCESS) bg-yellow-100 text-yellow-700
                          @else bg-blue-100 text-blue-700 @endif">
                          {{ $order->status?->label() }}
                        </span>
                      </td>
                      <td class="py-3 px-4">
                        <a href="{{ route('order.show', $order->id) }}" class="text-blue-600 hover:underline text-sm">Xem</a>
                      </td>
                    </tr>
                  @endforeach
                </tbody>
              </table>
            </div>
          @endif
        </div>

        {{-- Địa chỉ giao hàng --}}
        <div x-show="section === 'shipping-addresses'" class="bg-white p-8 rounded-xl shadow-lg">
          <h2 class="text-2xl font-bold text-gray-800 mb-6 flex items-center">
            <i class="fas fa-map-marked-alt text-red-600 mr-3"></i> Địa chỉ giao hàng của tôi
          </h2>
          @if($addresses->isEmpty())
            <p class="text-gray-500 text-center py-4">Bạn chưa có địa chỉ nào.</p>
          @else
            <div class="space-y-4">
              @foreach($addresses as $address)
                <div class="border border-gray-200 p-4 rounded-lg shadow-sm">
                  @if($address->is_default)
                    <span class="text-xs bg-red-100 text-red-600 px-2 py-0.5 rounded-full font-medium mb-2 inline-block">Mặc định</span>
                  @endif
                  <p class="text-gray-700 font-medium">{{ $address->full_name }} - {{ $address->phone }}</p>
                  <p class="text-gray-600 text-sm">{{ $address->address }}, {{ $address->ward }}, {{ $address->district }}, {{ $address->province }}</p>
                  <div class="mt-3 space-x-2">
                    <a href="{{ route('address.index') }}" class="text-blue-600 hover:underline text-sm font-medium">Quản lý địa chỉ</a>
                  </div>
                </div>
              @endforeach
            </div>
          @endif
          <a href="{{ route('address.index') }}"
            class="mt-4 inline-flex items-center bg-blue-600 text-white py-2.5 px-5 rounded-lg font-bold hover:bg-blue-700 transition-colors">
            <i class="fas fa-plus-circle mr-2"></i> Quản lý địa chỉ
          </a>
        </div>

        {{-- Đổi mật khẩu --}}
        <div x-show="section === 'change-password'" class="bg-white p-8 rounded-xl shadow-lg">
          <h2 class="text-2xl font-bold text-gray-800 mb-6 flex items-center">
            <i class="fas fa-lock text-red-600 mr-3"></i> Đổi mật khẩu
          </h2>
          <form action="{{ route('profile.password') }}" method="POST" class="space-y-6">
            @csrf
            <div>
              <label class="block text-gray-700 text-base font-semibold mb-2">Mật khẩu hiện tại:</label>
              <input type="password" name="current_password"
                class="w-full p-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500 focus:outline-none @error('current_password') border-red-500 @enderror" required>
              @error('current_password')<p class="text-red-500 text-sm mt-1">{{ $message }}</p>@enderror
            </div>
            <div>
              <label class="block text-gray-700 text-base font-semibold mb-2">Mật khẩu mới:</label>
              <input type="password" name="new_password"
                class="w-full p-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500 focus:outline-none" required>
            </div>
            <div>
              <label class="block text-gray-700 text-base font-semibold mb-2">Xác nhận mật khẩu mới:</label>
              <input type="password" name="new_password_confirmation"
                class="w-full p-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500 focus:outline-none" required>
            </div>
            <button type="submit"
              class="bg-red-600 text-white py-3 px-6 rounded-lg font-bold text-lg hover:bg-red-700 transition-colors">
              <i class="fas fa-sync-alt mr-2"></i> Cập nhật mật khẩu
            </button>
          </form>
        </div>

      </section>
    </div>
  </main>
@endsection
@push('scripts')
  <script src="{{ asset('users/assets/js/profile.js') }}"></script>
@endpush
