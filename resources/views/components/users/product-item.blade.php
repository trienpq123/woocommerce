<a href="{{ route('product.detail', $product->slug) }}" class="brand-product-card product-card">
    <div class="brand-product-card__media">
        <img src="{{ getImageUrl($product?->image[0] ?? null) }}" alt="{{ $product->title }}" height="200"
            onerror="this.onerror=null;this.src='data:image/svg+xml;utf8,<svg xmlns=%22http://www.w3.org/2000/svg%22 viewBox=%220 0 400 400%22><rect width=%22400%22 height=%22400%22 rx=%2240%22 fill=%22%23f8fafc%22/><text x=%22200%22 y=%22220%22 text-anchor=%22middle%22 font-size=%2272%22 font-family=%22Arial%22 fill=%22%230f172a%22>HHM</text></svg>';">
        @if (! config('app.portfolio_demo') && $product->get_discount_percent() > 0)
            <span class="brand-product-card__badge">-{{ $product->get_discount_percent() }}</span>
        @endif
        <span class="brand-product-card__quick-view">Xem chi tiết</span>
    </div>
    <div class="brand-product-card__content">
        <div class="brand-product-card__meta">
            <span>{{ $product->category?->name ?? 'Danh mục công nghệ' }}</span>
        </div>
        <h3 class="brand-product-card__title">{{ $product->title }}</h3>
        @if (config('app.portfolio_demo'))
            <p class="text-slate-500 text-xs">Sản phẩm minh họa</p>
        @else
        <div class="brand-product-card__rating">
            @for ($i = 0; $i < 5; $i++)
                <i class="fas fa-star"></i>
            @endfor
            <span class="text-slate-400">Hot pick</span>
        </div>
        @endif
        <p class="brand-product-card__price">{{ $product->get_price() }}</p>
        @unless (config('app.portfolio_demo'))
            <p class="brand-product-card__regular">{{ $product->get_regular_price() }}</p>
        @endunless
        <div class="brand-product-card__footer">
            <span class="brand-product-card__cta">{{ config('app.portfolio_demo') ? 'Xem chi tiết' : 'Mua nhanh' }} <i class="fas fa-arrow-right"></i></span>
        </div>
    </div>
</a>
