@php $cartCount = count(app(\App\Services\Users\CartService::class)->getCart()); @endphp

@unless (config('app.portfolio_demo') || config('app.portfolio_learning'))
<div class="brand-topbar">
  <div class="brand-frame brand-topbar__inner">
    <div class="brand-topbar__list">
      <span><i class="fas fa-shield-heart mr-2"></i>Chinh hang 100% va bao hanh ro rang</span>
      <span><i class="fas fa-bolt mr-2"></i>Giao nhanh toan quoc trong 2h tai noi thanh</span>
    </div>
    <div class="brand-topbar__list">
      <span><i class="fas fa-headset mr-2"></i>Hotline 1900 1234</span>
      <span><i class="fas fa-badge-check mr-2"></i>Tra gop 0% linh hoat</span>
    </div>
  </div>
</div>
@endunless

<header class="brand-header">
  <div class="brand-frame">
    <div class="brand-header__panel">
      <a href="{{ route('index') }}" class="brand-logo">
        <span class="brand-logo__badge"><i class="fas fa-mobile-screen-button"></i></span>
        <span>
          <strong class="brand-logo__title">{{ (config('app.portfolio_demo') || config('app.portfolio_learning')) ? 'Commerce Lab' : 'HoangHaMobile' }}</strong>
          <span class="brand-logo__subtitle">{{ (config('app.portfolio_demo') || config('app.portfolio_learning')) ? 'Engineering Portfolio' : 'Modern Tech Lifestyle Store' }}</span>
        </span>
      </a>

      <div class="brand-search">
        <form action="{{ route('search') }}" method="get" class="brand-search__form head-search">
          <input type="search" placeholder="Tìm kiếm sản phẩm, phụ kiện..." name="query" value="{{ request('query') }}">
          <button type="submit" class="brand-search__submit" aria-label="Search">
            <i class="fas fa-magnifying-glass"></i>
          </button>
        </form>
        <div class="brand-search__dropdown absolute left-0 right-0 z-50 hidden" id="search-results">
          <div class="surface-card p-4">
            <h3 class="text-base font-bold text-slate-900 mb-3">Kết quả tìm kiếm nhanh</h3>
            <ul class="space-y-2 products"></ul>
          </div>
        </div>
      </div>

      @unless (config('app.portfolio_demo'))
      <div class="brand-actions">
        @auth
          <div class="relative" x-data="{ open: false }" @click.outside="open = false">
            <button @click="open = !open" class="brand-action">
              <span class="brand-action__icon">
                @if(auth()->user()->avatar)
                  <img src="{{ asset('storage/' . auth()->user()->avatar) }}" alt="avatar" class="w-10 h-10 rounded-xl object-cover">
                @else
                  <i class="fas fa-user"></i>
                @endif
              </span>
              <span class="brand-action__meta">
                <span class="brand-action__eyebrow">Tai khoan</span>
                <span class="brand-action__label">{{ auth()->user()->name }}</span>
              </span>
              <i class="fas fa-chevron-down text-xs"></i>
            </button>

            <div x-show="open" x-transition class="absolute right-0 mt-3 w-60 surface-card z-50 p-2">
              <a href="{{ route('profile') }}" class="flex items-center gap-3 px-4 py-3 rounded-2xl text-sm text-slate-700 hover:bg-slate-50">
                <i class="fas fa-user-circle text-slate-400"></i> Hồ sơ của tôi
              </a>
              <a href="{{ route('order.history') }}" class="flex items-center gap-3 px-4 py-3 rounded-2xl text-sm text-slate-700 hover:bg-slate-50">
                <i class="fas fa-receipt text-slate-400"></i> Đơn hàng của tôi
              </a>
              <a href="{{ route('address.index') }}" class="flex items-center gap-3 px-4 py-3 rounded-2xl text-sm text-slate-700 hover:bg-slate-50">
                <i class="fas fa-location-dot text-slate-400"></i> Địa chỉ giao hàng
              </a>
              <div class="h-px bg-slate-100 my-2"></div>
              <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="w-full flex items-center gap-3 px-4 py-3 rounded-2xl text-sm text-red-600 hover:bg-red-50">
                  <i class="fas fa-right-from-bracket"></i> Đăng xuất
                </button>
              </form>
            </div>
          </div>
        @else
          <a href="{{ route('login') }}" class="brand-action">
            <span class="brand-action__icon"><i class="fas fa-user"></i></span>
            <span class="brand-action__meta">
              <span class="brand-action__eyebrow">Welcome</span>
              <span class="brand-action__label">Đăng nhập</span>
            </span>
          </a>
        @endauth

        <a href="{{ route('cart') }}" class="brand-action">
          <span class="brand-action__icon">
            <i class="fas fa-cart-shopping"></i>
            @if($cartCount > 0)
              <span class="brand-cart-count">{{ $cartCount }}</span>
            @endif
          </span>
          <span class="brand-action__meta">
            <span class="brand-action__eyebrow">Cart</span>
            <span class="brand-action__label">Giỏ hàng</span>
          </span>
        </a>
      </div>
      @endunless
    </div>
  </div>
</header>
