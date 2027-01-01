@extends('users.index')
@section('title', 'HoangHaMobile | Trang chủ')

@section('content')
  <main class="storefront-main container mx-auto px-4 py-8">
    <section class="home-hero-grid mb-8">
      <div class="page-hero home-hero-grid__intro">
        <span class="page-hero__eyebrow"><i class="fas fa-sparkles"></i> {{ config('app.portfolio_demo') ? 'Dự án kỹ thuật cá nhân' : 'Cửa hàng công nghệ' }}</span>
        <h1 class="page-hero__title">{{ config('app.portfolio_demo') ? 'Thương mại điện tử, từ danh mục đến xử lý đơn hàng.' : 'Chọn đúng thiết bị cho nhu cầu của bạn.' }}</h1>
        <p class="page-hero__description">
          {{ config('app.portfolio_demo') ? 'Khám phá cách Laravel tổ chức danh mục, tìm kiếm và dữ liệu sản phẩm. Bản demo công khai chỉ sử dụng dữ liệu giả lập và không thực hiện giao dịch.' : 'Khám phá danh mục, sản phẩm nổi bật và tin tức công nghệ.' }}
        </p>
        <div class="page-hero__actions">
          <a href="{{ route('search') }}" class="brand-button"><i class="fas fa-bag-shopping"></i> {{ config('app.portfolio_demo') ? 'Xem danh mục demo' : 'Xem sản phẩm' }}</a>
          <a href="{{ route('blog') }}" class="brand-button-secondary"><i class="fas fa-newspaper"></i> Đọc bài viết</a>
        </div>

        <div class="home-hero-metrics">
          <div class="home-hero-metrics__item">
            <strong>{{ $featuredProducts->count() }}</strong>
            <span>Sản phẩm nổi bật</span>
          </div>
          <div class="home-hero-metrics__item">
            <strong>{{ $categories->count() }}</strong>
            <span>Danh mục</span>
          </div>
          <div class="home-hero-metrics__item">
            <strong>{{ $articles->count() }}</strong>
            <span>Bài viết</span>
          </div>
        </div>

        @unless (config('app.portfolio_demo'))
        <div class="home-trust-strip">
          <span><i class="fas fa-circle-check"></i> Hàng chính hãng</span>
          <span><i class="fas fa-truck-fast"></i> Giao nhanh toàn quốc</span>
          <span><i class="fas fa-credit-card"></i> Trả góp linh hoạt</span>
        </div>
        @endunless
      </div>

      <div class="home-hero-grid__visual">
        <x-users.banner-item :banners="$bannerHome" />
      </div>
    </section>

    {{-- Flash Sale Section --}}
    @if($flashSales->isNotEmpty())
      @foreach($flashSales as $flashSale)
        <section class="mb-8 surface-card p-6 border-2 border-red-500"
          x-data="flashSaleCountdown({{ $flashSale->remaining_seconds }})"
          x-init="startCountdown()">
          <div class="section-heading">
            <div class="section-heading__copy">
              <span class="section-chip"><i class="fas fa-bolt"></i> Flash sale</span>
              <h2 class="mt-3">{{ $flashSale->name }}</h2>
              <p>Nhung deal duoc quan tam nhieu nhat hom nay, cap nhat lien tuc theo ton kho thuc te.</p>
            </div>
            <div class="flex items-center gap-2 text-sm font-semibold text-gray-600">
              <span>Kết thúc sau:</span>
              <div class="flex gap-1">
                <span class="bg-gray-900 text-white px-2 py-1 rounded text-lg font-mono" x-text="hours"></span>
                <span class="text-gray-900 font-bold text-lg">:</span>
                <span class="bg-gray-900 text-white px-2 py-1 rounded text-lg font-mono" x-text="minutes"></span>
                <span class="text-gray-900 font-bold text-lg">:</span>
                <span class="bg-gray-900 text-white px-2 py-1 rounded text-lg font-mono" x-text="seconds"></span>
              </div>
            </div>
          </div>
          <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-5 gap-4">
            @foreach($flashSale->products->take(10) as $product)
              <a href="{{ route('product.detail', $product->slug) }}"
                class="border rounded-lg p-3 hover:shadow-md transition-shadow group">
                <div class="relative">
                  <img src="{{ $product->get_image_url() ?: 'https://placehold.co/300x300/e2e8f0/1e293b?text=Product' }}"
                    alt="{{ $product->title }}"
                    class="w-full aspect-square object-cover rounded mb-2">
                  @if($product->pivot->sale_price)
                    <span class="absolute top-1 right-1 bg-red-500 text-white text-xs px-1.5 py-0.5 rounded">
                      -{{ round((($product->price - $product->pivot->sale_price) / $product->price) * 100) }}%
                    </span>
                  @endif
                </div>
                <p class="text-sm font-medium text-gray-800 line-clamp-2 group-hover:text-red-600">{{ $product->title }}</p>
                <div class="mt-1">
                  @if($product->pivot->sale_price)
                    <span class="text-red-600 font-bold text-sm">{{ number_format($product->pivot->sale_price, 0, '.', ',') }}₫</span>
                    <span class="text-gray-400 text-xs line-through ml-1">{{ number_format($product->price, 0, '.', ',') }}₫</span>
                  @else
                    <span class="text-red-600 font-bold text-sm">{{ $product->get_price() }}</span>
                  @endif
                </div>
                @if($product->pivot->quantity_limit)
                  <div class="mt-2">
                    <div class="w-full bg-gray-200 rounded-full h-1.5">
                      @php $soldPercent = $product->pivot->quantity_limit > 0 ? min(100, ($product->pivot->sold_count / $product->pivot->quantity_limit) * 100) : 0; @endphp
                      <div class="bg-red-500 h-1.5 rounded-full" style="width: {{ $soldPercent }}%"></div>
                    </div>
                    <p class="text-xs text-gray-500 mt-0.5">Đã bán {{ $product->pivot->sold_count }}/{{ $product->pivot->quantity_limit }}</p>
                  </div>
                @endif
              </a>
            @endforeach
          </div>
        </section>
      @endforeach
    @endif

    <section class="mb-8 surface-card p-6">
      <div class="section-heading">
        <div class="section-heading__copy">
          <span class="section-chip"><i class="fas fa-fire"></i> {{ config('app.portfolio_demo') ? 'Danh mục mẫu' : 'Sản phẩm nổi bật' }}</span>
          <h2 class="mt-3">Sản phẩm nổi bật</h2>
          <p>Xem thông tin, hình ảnh và giá của từng sản phẩm.</p>
        </div>
        <div class="section-heading__actions">
          <a href="{{ route('search') }}" class="brand-button-secondary"><i class="fas fa-border-all"></i> Xem tất cả</a>
        </div>
      </div>
      <div class="home-products-grid">
        @foreach($featuredProducts as $product)
          <x-users.product-item :product="$product" />
        @endforeach
      </div>
    </section>

    <section class="mb-8 surface-card p-6">
      <div class="section-heading">
        <div class="section-heading__copy">
          <span class="section-chip"><i class="fas fa-layer-group"></i> Danh mục</span>
          <h2 class="mt-3">Danh mục sản phẩm</h2>
          <p>Tìm sản phẩm theo nhóm thiết bị.</p>
        </div>
      </div>
      <div class="home-categories-grid">
        @foreach ($categories as $category)
          <x-users.category-item :category="$category" />
        @endforeach
      </div>
    </section>

    <section class="mb-8 surface-card p-6">
      <div class="section-heading">
        <div class="section-heading__copy">
          <span class="section-chip"><i class="fas fa-satellite-dish"></i> Bài viết</span>
          <h2 class="mt-3">Tin tức</h2>
          <p>{{ config('app.portfolio_demo') ? 'Góc kỹ thuật: cách hệ thống xử lý nghiệp vụ thương mại điện tử.' : 'Cập nhật thông tin và kiến thức công nghệ.' }}</p>
        </div>
      </div>
      <div class="flex flex-wrap gap-4 mb-8">
        <button
          class="filter-btn px-6 py-2 rounded-full font-medium text-sm transition-colors duration-200 bg-gray-900 text-white shadow-md hover:bg-gray-700"
          data-category="all">Tất cả</button>
        @foreach ($topics as $topic)
          <button
            class="filter-btn px-6 py-2 rounded-full font-medium text-sm transition-colors duration-200 bg-white text-gray-800 border border-gray-300 shadow-sm hover:bg-gray-200"
            data-category="{{ $topic->slug }}">{{ $topic->title }}</button>
        @endforeach
      </div>
      @if($articles->isNotEmpty())
        <div class="home-news-grid">
          <x-users.blog-item :articles="$articles" />
        </div>
        <div class="text-center mt-8">
          <a href="{{ route('blog') }}" class="brand-button-secondary">Xem thêm bài viết <i class="fas fa-arrow-right"></i></a>
        </div>
      @else
        <div class="home-empty-state">
          <i class="fas fa-newspaper"></i>
          <h3>Chưa có bài viết nổi bật</h3>
          <p>Quay lại sau để xem bài viết mới.</p>
        </div>
      @endif
    </section>
  </main>
@endsection
@push('scripts')
  <script src="{{ asset('users/assets/js/home.js') }}"></script>
  <script>
    function flashSaleCountdown(totalSeconds) {
      return {
        remaining: totalSeconds,
        hours: '00',
        minutes: '00',
        seconds: '00',
        startCountdown() {
          this.update();
          setInterval(() => {
            if (this.remaining > 0) {
              this.remaining--;
              this.update();
            }
          }, 1000);
        },
        update() {
          const h = Math.floor(this.remaining / 3600);
          const m = Math.floor((this.remaining % 3600) / 60);
          const s = this.remaining % 60;
          this.hours = String(h).padStart(2, '0');
          this.minutes = String(m).padStart(2, '0');
          this.seconds = String(s).padStart(2, '0');
        }
      }
    }
  </script>
@endpush
