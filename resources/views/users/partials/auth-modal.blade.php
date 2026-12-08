{{--
  Auth Modal — hiện khi guest thêm giỏ hàng hoặc vào checkout
  Dùng Alpine.js, dispatch event 'open-auth-modal' để mở
--}}
<div
    x-data="authModal()"
    x-show="open"
    x-cloak
    @open-auth-modal.window="openModal($event.detail)"
    @keydown.escape.window="open = false"
    class="fixed inset-0 z-[9999] flex items-center justify-center"
    style="display:none"
>
    {{-- Backdrop --}}
    <div class="absolute inset-0 bg-black bg-opacity-50" @click="open = false"></div>

    {{-- Modal --}}
    <div class="relative bg-white rounded-2xl shadow-2xl w-full max-w-md mx-4 p-8 z-10"
         @click.stop>

        <button @click="open = false"
                class="absolute top-4 right-4 text-gray-400 hover:text-gray-600 text-2xl leading-none"
                aria-label="Đóng">&times;</button>

        <h2 class="text-2xl font-extrabold text-gray-900 text-center mb-2">
            Đăng nhập để tiếp tục
        </h2>
        <p class="text-center text-gray-500 text-sm mb-6" x-text="subtitle"></p>

        {{-- Error message --}}
        <div x-show="errorMessage" x-cloak
             class="mb-4 p-3 bg-red-50 border border-red-200 rounded-lg text-red-600 text-sm text-center"
             x-text="errorMessage">
        </div>

        {{-- Tabs --}}
        <div class="flex border-b border-gray-200 mb-6">
            <button @click="tab = 'login'"
                    :class="tab === 'login' ? 'border-b-2 border-red-600 text-red-600 font-bold' : 'text-gray-500'"
                    class="flex-1 py-2 text-sm transition-colors">Đăng nhập</button>
            <button @click="tab = 'register'"
                    :class="tab === 'register' ? 'border-b-2 border-red-600 text-red-600 font-bold' : 'text-gray-500'"
                    class="flex-1 py-2 text-sm transition-colors">Đăng ký</button>
        </div>

        {{-- Login form --}}
        <form x-show="tab === 'login'" method="POST" :action="loginAction" class="space-y-4">
            @csrf
            <input type="hidden" name="redirect_to" :value="redirectTo">
            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-1">Email hoặc Số điện thoại</label>
                <input type="text" name="email_phone" required
                       class="w-full p-3 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-red-500 focus:border-transparent"
                       placeholder="Nhập email hoặc SĐT">
            </div>
            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-1">Mật khẩu</label>
                <input type="password" name="password" required
                       class="w-full p-3 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-red-500 focus:border-transparent"
                       placeholder="Nhập mật khẩu">
            </div>
            <button type="submit"
                    class="w-full bg-red-600 text-white py-3 rounded-lg font-bold text-sm hover:bg-red-700 transition-colors">
                <i class="fas fa-sign-in-alt mr-2"></i> Đăng nhập
            </button>
            <p class="text-center text-sm text-gray-500">
                Chưa có tài khoản?
                <button type="button" @click="tab = 'register'" class="text-red-600 font-semibold hover:underline">Đăng ký ngay</button>
            </p>
        </form>

        {{-- Register form --}}
        <form x-show="tab === 'register'" method="POST" :action="registerAction" class="space-y-4">
            @csrf
            <input type="hidden" name="redirect_to" :value="redirectTo">
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-1">Họ</label>
                    <input type="text" name="first_name" required
                           class="w-full p-3 border border-gray-300 rounded-lg text-sm"
                           placeholder="Họ">
                </div>
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-1">Tên</label>
                    <input type="text" name="last_name" required
                           class="w-full p-3 border border-gray-300 rounded-lg text-sm"
                           placeholder="Tên">
                </div>
            </div>
            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-1">Email</label>
                <input type="email" name="email" required
                       class="w-full p-3 border border-gray-300 rounded-lg text-sm"
                       placeholder="Email">
            </div>
            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-1">Số điện thoại</label>
                <input type="text" name="phone" required
                       class="w-full p-3 border border-gray-300 rounded-lg text-sm"
                       placeholder="SĐT">
            </div>
            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-1">Mật khẩu</label>
                <input type="password" name="password" required minlength="8"
                       class="w-full p-3 border border-gray-300 rounded-lg text-sm"
                       placeholder="Mật khẩu (tối thiểu 8 ký tự)">
            </div>
            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-1">Xác nhận mật khẩu</label>
                <input type="password" name="password_confirmation" required
                       class="w-full p-3 border border-gray-300 rounded-lg text-sm"
                       placeholder="Nhập lại mật khẩu">
            </div>
            <button type="submit"
                    class="w-full bg-red-600 text-white py-3 rounded-lg font-bold text-sm hover:bg-red-700 transition-colors">
                <i class="fas fa-user-plus mr-2"></i> Đăng ký
            </button>
            <p class="text-center text-sm text-gray-500">
                Đã có tài khoản?
                <button type="button" @click="tab = 'login'" class="text-red-600 font-semibold hover:underline">Đăng nhập</button>
            </p>
        </form>

    </div>
</div>

<script>
function authModal() {
    return {
        open: false,
        tab: 'login',
        subtitle: 'Đăng nhập để thêm sản phẩm vào giỏ hàng',
        redirectTo: window.location.href,
        errorMessage: '',
        loginAction: '{{ route("loginPost") }}',
        registerAction: '{{ route("register") }}',

        openModal(detail = {}) {
            this.tab = detail.tab || 'login';
            this.subtitle = detail.subtitle || 'Đăng nhập để tiếp tục';
            this.redirectTo = detail.redirectTo || window.location.href;
            this.errorMessage = detail.error || '';
            this.open = true;
        }
    };
}
</script>
