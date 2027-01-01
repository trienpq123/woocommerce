@if (count($banners) > 0)
    <div class="brand-banner-slider" data-banner-slider>
        <div class="brand-banner-slider__viewport">
            @foreach ($banners as $index => $banner)
                <a
                    href="{{ $banner->link }}"
                    target="_blank"
                    class="brand-banner brand-banner--hero brand-banner-slider__slide {{ $index === 0 ? 'is-active' : '' }}"
                    data-banner-slide
                    aria-hidden="{{ $index === 0 ? 'false' : 'true' }}"
                    tabindex="{{ $index === 0 ? '0' : '-1' }}">
                    <img src="{{ getImageUrl($banner->image) }}" alt="{{ $banner->alt_text }}" class="w-full h-auto object-cover">
                    <div class="brand-banner__overlay">
                        <span class="brand-banner__eyebrow">Hero Campaign</span>
                        <h2 class="brand-banner__title">{{ $banner->title ?: 'Tinh hoa cong nghe cho moi ngay' }}</h2>
                        <p class="brand-banner__description">
                            Mua smartphone, laptop va phu kien trong mot khong gian mua sam hien dai, nhanh va de ra quyet dinh hon.
                        </p>
                        <span class="brand-banner__action">Khám phá ngay <i class="fas fa-arrow-right"></i></span>
                    </div>
                </a>
            @endforeach
        </div>

        @if (count($banners) > 1)
            <div class="brand-banner-slider__controls">
                <button type="button" class="brand-banner-slider__arrow" data-banner-prev aria-label="Previous banner">
                    <i class="fas fa-chevron-left"></i>
                </button>
                <div class="brand-banner-slider__dots" role="tablist" aria-label="Banner slides">
                    @foreach ($banners as $index => $banner)
                        <button
                            type="button"
                            class="brand-banner-slider__dot {{ $index === 0 ? 'is-active' : '' }}"
                            data-banner-dot="{{ $index }}"
                            role="tab"
                            aria-selected="{{ $index === 0 ? 'true' : 'false' }}"
                            aria-label="Go to banner {{ $index + 1 }}">
                        </button>
                    @endforeach
                </div>
                <button type="button" class="brand-banner-slider__arrow" data-banner-next aria-label="Next banner">
                    <i class="fas fa-chevron-right"></i>
                </button>
            </div>
        @endif
    </div>
@elseif (config('app.portfolio_demo'))
    <section class="brand-banner brand-banner--demo" aria-label="Kiến trúc Commerce Lab">
        <div>
            <p class="demo-architecture__label">Kiến trúc hệ thống</p>
            <h2>Commerce Lab</h2>
            <p class="demo-architecture__description">Từ thao tác của người dùng đến dữ liệu và nghiệp vụ phía server.</p>
        </div>
        <ol class="demo-architecture__flow">
            <li><span>01</span><div><strong>Catalogue &amp; Search</strong><p>Blade · Danh mục · Bộ lọc</p></div></li>
            <li><span>02</span><div><strong>Laravel Backend</strong><p>Middleware · Validation · Service</p></div></li>
            <li><span>03</span><div><strong>Database &amp; Inventory</strong><p>Transaction · Row locks · SQLite demo</p></div></li>
        </ol>
        <p class="demo-architecture__note">Checkout và tích hợp thanh toán không khả dụng trong bản demo công khai.</p>
    </section>
@else
    <div class="brand-banner brand-banner--fallback">
        <div class="brand-banner__fallback-copy">
            <span class="brand-banner__eyebrow">HoangHaMobile</span>
            <h2 class="brand-banner__title">Nang cap trai nghiem mua sam cong nghe theo cach hien dai hon.</h2>
            <p class="brand-banner__description">
                Mega menu ro rang, khu vuc san pham noi bat de quet, va giao dien mobile duoc toi uu de mua hang nhanh ngay tren dien thoai.
            </p>
            <div class="brand-banner__chips">
                <span>Smartphone</span>
                <span>Laptop</span>
                <span>Phu kien</span>
                <span>Deal hot</span>
            </div>
        </div>
        <div class="brand-banner__fallback-cards">
            <div class="brand-banner__mini-card">
                <strong>Flash sale</strong>
                <span>Gia tot moi ngay</span>
            </div>
            <div class="brand-banner__mini-card">
                <strong>Giao nhanh</strong>
                <span>Noi thanh 2h</span>
            </div>
            <div class="brand-banner__mini-card">
                <strong>Tra gop 0%</strong>
                <span>Thu tuc gon</span>
            </div>
        </div>
    </div>
@endif
