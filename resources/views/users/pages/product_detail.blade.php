@extends('users.index')

@push('styles')
  <link rel="stylesheet" href="{{ asset('users/assets/css/product_detail.css') }}">
@endpush

@section('head')
  @if (config('app.portfolio_demo'))
  <script type="application/ld+json">
  {
    "@@context": "https://schema.org",
    "@type": "WebPage",
    "name": "{{ $product->title }}",
    "description": "Synthetic portfolio demonstration, not offered for sale."
  }
  </script>
  @else
  <script type="application/ld+json">
  {
    "@@context": "https://schema.org",
    "@type": "Product",
    "name": "{{ $product->title }}",
    "description": "{{ \Illuminate\Support\Str::limit(strip_tags($product->description ?? ''), 200) }}",
    "image": "{{ $product->get_image_url() }}",
    "url": "{{ route('product.detail', $product->slug) }}",
    "sku": "{{ $product->uuid }}",
    "brand": {
      "@type": "Brand",
      "name": "{{ config('app.name') }}"
    },
    "offers": {
      "@type": "Offer",
      "priceCurrency": "VND",
      "price": "{{ $product->sale_price ?: $product->price }}",
      "availability": "{{ $product->isOutOfStock() ? 'https://schema.org/OutOfStock' : 'https://schema.org/InStock' }}",
      "url": "{{ route('product.detail', $product->slug) }}"
    }
    @if($reviews->total() > 0)
    ,"aggregateRating": {
      "@type": "AggregateRating",
      "ratingValue": "{{ $product->average_rating }}",
      "reviewCount": "{{ $reviews->total() }}"
    }
    @endif
  }
  </script>
  @endif
@endsection

@section('content')
  @php
    $productImageUrls = collect($product->image ?? [])
      ->filter()
      ->map(fn ($imagePath) => getImageUrl($imagePath))
      ->values();

    if ($productImageUrls->isEmpty()) {
      $productImageUrls = collect([
        'data:image/svg+xml;utf8,<svg xmlns=%22http://www.w3.org/2000/svg%22 viewBox=%220 0 960 960%22><rect width=%22960%22 height=%22960%22 rx=%2260%22 fill=%22%23e2e8f0%22/><text x=%22480%22 y=%22520%22 text-anchor=%22middle%22 font-size=%2272%22 font-family=%22Arial%22 fill=%22%230f172a%22>PRODUCT</text></svg>',
      ]);
    }

    $galleryCards = $productImageUrls->take(3);
    $highlightSpecs = $product->specs->take(4);
    $categoryName = $product->category?->name ?? 'Danh mục công nghệ';
    $reviewCount = $reviews->total();
    $averageRating = number_format($product->average_rating, 1);
    $hasVariants = count($productVariants) > 0;

    $attributeGroups = [];
    foreach ($productAttributes as $attribute) {
      $attributeGroups[$attribute->id] = [
        'name' => $attribute->name,
        'slug' => $attribute->slug,
        'values' => $attribute->attributeValues->pluck('name', 'id')->toArray(),
      ];
    }
  @endphp

  <main class="storefront-main container mx-auto px-4 py-8 product-detail-page">
    <nav class="product-breadcrumb" aria-label="Breadcrumb">
      <ol>
        <li><a href="{{ route('index') }}">Trang chủ</a></li>
        <li><span>{{ $categoryName }}</span></li>
        <li><strong>{{ $product->title }}</strong></li>
      </ol>
    </nav>

    <section class="product-detail-hero">
      <div class="product-gallery-card">
        <div class="product-gallery-stage">
          <span class="product-gallery-badge">{{ config('app.portfolio_demo') ? 'Sản phẩm mẫu' : 'Sản phẩm nổi bật' }}</span>
          <img
            id="mainProductImage"
            src="{{ $productImageUrls->first() }}"
            alt="{{ $product->title }}"
            class="product-main-image">
        </div>

        <div class="product-thumbnail-row">
          @foreach ($productImageUrls as $imageIndex => $imageUrl)
            <button
              type="button"
              class="product-thumbnail-button"
              aria-label="Xem hình {{ $imageIndex + 1 }}">
              <img
                src="{{ $imageUrl }}"
                alt="{{ $product->title }}"
                class="thumbnail-image {{ $imageIndex === 0 ? 'active' : '' }}"
                data-image="{{ $imageUrl }}">
            </button>
          @endforeach
        </div>
      </div>

      <div class="product-detail-stack">
        <section class="product-purchase-card">
          <div class="product-heading-row">
            <div>
              <span class="product-category-chip">{{ $categoryName }}</span>
              <h1 class="product-title">{{ $product->title }}</h1>
            </div>
            <div class="product-rating-summary">
              <div class="product-rating-stars">
                @for ($star = 1; $star <= 5; $star++)
                  @if ($star <= floor($product->average_rating))
                    <i class="fas fa-star"></i>
                  @elseif ($star - 0.5 <= $product->average_rating)
                    <i class="fas fa-star-half-alt"></i>
                  @else
                    <i class="far fa-star"></i>
                  @endif
                @endfor
              </div>
              <span>{{ $averageRating }}/5</span>
              <small>{{ $reviewCount }} đánh giá</small>
            </div>
          </div>

          @if (config('app.portfolio_demo'))
          <div class="product-micro-meta">
            <span><i class="fas fa-circle-info"></i> Dữ liệu minh họa</span>
            <span>Không mở bán hoặc giao hàng</span>
          </div>
          @else
          <div class="product-micro-meta">
            <span><i class="fas fa-shield-heart"></i> Chính hãng 100%</span>
            <span><i class="fas fa-truck-fast"></i> Giao nhanh toàn quốc</span>
            <span><i class="fas fa-box-open"></i> Kiểm tra hàng trước khi nhận</span>
          </div>

          @endif
          <div class="product-price-card p-price-detail">
            @if ($product->price > 0)
              @if (! config('app.portfolio_demo') && $product->get_discount_percent() > 0)
                <span class="product-price-card__discount">{{ $product->get_discount_percent() }}</span>
                <span class="product-price-card__sale">{{ number_format($product->sale_price ?? $product->price, 0, '.', ',') }}₫</span>
                <span class="product-price-card__regular">{{ number_format($product->price, 0, '.', ',') }}₫</span>
              @else
                <span class="product-price-card__sale">{{ number_format($product->price, 0, '.', ',') }}₫</span>
              @endif
            @else
              <span class="product-price-card__sale">Liên hệ</span>
            @endif
          </div>

          @if ($hasVariants)
            @foreach ($attributeGroups as $attributeId => $attributeGroup)
              <div class="product-option-group">
                <div class="product-option-group__heading">
                  <h3>{{ $attributeGroup['name'] }}</h3>
                  <span>Chọn 1 tuỳ chọn</span>
                </div>
                <div class="product-option-grid">
                  @foreach ($attributeGroup['values'] as $valueId => $valueName)
                    <button
                      type="button"
                      class="variant-option"
                      data-attribute="{{ $attributeId }}"
                      data-value="{{ $valueId }}">
                      <span class="variant-option__title">{{ $valueName }}</span>
                      <span class="variant-option__hint">Khả dụng theo tồn kho</span>
                    </button>
                  @endforeach
                </div>
              </div>
            @endforeach

            <input type="hidden" id="selectedVariantId" value="">
          @endif

          <div
            id="stockStatusMessage"
            class="product-stock-pill {{ $product->isOutOfStock() ? 'is-out' : 'is-in' }}">
            {{ $product->isOutOfStock() ? 'Sản phẩm đang hết hàng' : 'Sản phẩm còn hàng và sẵn sàng giao nhanh' }}
          </div>

          @if (config('app.portfolio_demo'))
          <div class="product-benefits-card">
            <h3>Về bản demo</h3>
            <ul>
              <li>Giá, thông số và tồn kho đều là dữ liệu giả lập.</li>
              <li>Bạn có thể xem danh mục và tìm kiếm sản phẩm; thanh toán đã được tắt.</li>
            </ul>
          </div>
          @else
          <div class="product-benefits-card">
            <h3>Ưu đãi và quyền lợi khi mua</h3>
            <ul>
              <li>Bảo hành chính hãng và hỗ trợ kỹ thuật nhanh chóng sau mua hàng.</li>
              <li>Hỗ trợ trả góp linh hoạt, thủ tục gọn cho đơn giá trị cao.</li>
              <li>Miễn phí giao hàng toàn quốc cho nhiều khu vực đủ điều kiện.</li>
              <li>Kiểm tra hàng trước khi nhận để an tâm hơn khi mua online.</li>
            </ul>
          </div>

          @endif
          <div class="product-action-panel">
            <div class="product-quantity-box">
              <span>Số lượng</span>
              <div class="product-quantity-control">
                <button id="btn-decrease" type="button" aria-label="Giảm số lượng">−</button>
                <input type="number" id="quantity" value="1" min="1">
                <button id="btn-increase" type="button" aria-label="Tăng số lượng">+</button>
              </div>
            </div>

            @if (config('app.portfolio_demo'))
              <p class="product-empty-state">Sản phẩm dùng để minh họa, không thể đặt mua.</p>
            @else
            <div class="product-cta-row">
              <button
                data-btn-type="add-cart"
                class="cta-button cta-button--secondary">
                <i class="fas fa-cart-plus"></i>
                Thêm vào giỏ
              </button>
              <button
                data-btn-type="buy-now"
                class="cta-button cta-button--primary">
                <i class="fas fa-bag-shopping"></i>
                Mua ngay
              </button>
            </div>
            @endif
          </div>
        </section>

        <aside class="product-tech-card">
          <div class="product-tech-card__header">
            <h2>Thông số kỹ thuật</h2>
            <span>Tóm tắt nhanh</span>
          </div>

          <div class="product-tech-list">
            @forelse($highlightSpecs as $specification)
              <div class="product-tech-item">
                <span>{{ $specification->spec_label }}</span>
                <strong>{{ $specification->spec_value }}</strong>
              </div>
            @empty
              <div class="product-tech-item">
                <span>Trạng thái</span>
                <strong>Chưa cập nhật thông số</strong>
              </div>
            @endforelse
          </div>

          <a href="#productTabs" class="product-tech-card__link">Xem toàn bộ thông số <i class="fas fa-arrow-down"></i></a>
        </aside>
      </div>
    </section>

    <section class="product-story-section">
      <div class="product-story-copy surface-card">
        <span class="section-chip"><i class="fas fa-sparkles"></i> Điểm nổi bật</span>
        <h2>Thông tin sản phẩm</h2>
        <div class="product-story-body">
          {!! $product->description
            ? $product->description
            : '<p>Sản phẩm được trưng bày theo hướng hiện đại hơn: ảnh lớn, thông tin quan trọng tập trung, biến thể rõ ràng và hành động mua hàng luôn nằm trong vùng nhìn chính.</p>' !!}
        </div>

        @if ($highlightSpecs->isNotEmpty())
          <div class="product-story-highlights">
            @foreach ($highlightSpecs as $specification)
              <div class="product-story-highlight">
                <strong>{{ $specification->spec_label }}</strong>
                <span>{{ $specification->spec_value }}</span>
              </div>
            @endforeach
          </div>
        @endif
      </div>

      <div class="product-story-gallery">
        @foreach ($galleryCards as $galleryIndex => $galleryImage)
          <div class="product-story-gallery__card {{ $galleryIndex === 0 ? 'is-large' : '' }}">
            <img src="{{ $galleryImage }}" alt="{{ $product->title }}">
          </div>
        @endforeach
      </div>
    </section>

    <section id="productTabs" class="product-detail-tabs surface-card">
      <div class="product-tab-buttons">
        <button
          id="descriptionTab"
          class="product-tab-button is-active">
          Mô tả chi tiết
        </button>
        <button
          id="specsTab"
          class="product-tab-button">
          Thông số kỹ thuật
        </button>
        <button
          id="reviewsTab"
          class="product-tab-button">
          Đánh giá ({{ $reviewCount }})
        </button>
      </div>

      <div id="descriptionContent" class="product-tab-panel">
        <div class="product-richtext">
          {!! $product->description
            ? $product->description
            : '<p>Hiện chưa có mô tả chi tiết cho sản phẩm này. Hệ thống sẽ cập nhật sớm hơn để bạn có thêm thông tin trước khi đặt hàng.</p>' !!}
        </div>
      </div>

      <div id="specsContent" class="product-tab-panel hidden">
        <div class="overflow-x-auto">
          <table class="spec-table">
            <thead>
              <tr>
                <th>Đặc điểm</th>
                <th>Chi tiết</th>
              </tr>
            </thead>
            <tbody>
              @forelse($product->specs as $specification)
                <tr>
                  <td>{{ $specification->spec_label }}</td>
                  <td>{{ $specification->spec_value }}</td>
                </tr>
              @empty
                <tr>
                  <td colspan="2" class="text-center text-slate-500">Chưa có thông số kỹ thuật.</td>
                </tr>
              @endforelse
            </tbody>
          </table>
        </div>
      </div>

      <div id="reviewsContent" class="product-tab-panel hidden">
        <div class="review-summary-card">
          <div class="review-summary-card__score">
            <strong>{{ $averageRating }}</strong>
            <span>Điểm trung bình</span>
          </div>
          <div class="review-summary-card__meta">
            <div class="product-rating-stars">
              @for ($star = 1; $star <= 5; $star++)
                @if ($star <= floor($product->average_rating))
                  <i class="fas fa-star"></i>
                @elseif ($star - 0.5 <= $product->average_rating)
                  <i class="fas fa-star-half-alt"></i>
                @else
                  <i class="far fa-star"></i>
                @endif
              @endfor
            </div>
            <p>{{ $reviewCount }} khách hàng đã để lại đánh giá cho sản phẩm này.</p>
          </div>
        </div>

        <div class="review-list">
          @forelse($reviews as $review)
            <article class="review-card">
              <div class="review-card__header">
                <div>
                  <strong>{{ $review->user?->name ?? 'Ẩn danh' }}</strong>
                  @if($review->is_verified_purchase)
                    <span class="review-card__verified">Đã mua hàng</span>
                  @endif
                </div>
                <div class="product-rating-stars">
                  @for($star = 1; $star <= 5; $star++)
                    <i class="fas fa-star{{ $star <= $review->rating ? '' : ' text-slate-300' }}"></i>
                  @endfor
                </div>
              </div>

              @if($review->title)
                <h3>{{ $review->title }}</h3>
              @endif

              <p>{{ $review->body }}</p>

              @if($review->images)
                <div class="review-card__images">
                  @foreach($review->images as $reviewImage)
                    <img src="{{ asset('storage/' . $reviewImage) }}" alt="Review image">
                  @endforeach
                </div>
              @endif

              <time>{{ $review->created_at->diffForHumans() }}</time>
            </article>
          @empty
            <div class="product-empty-state">
              <i class="fas fa-comments"></i>
              <h3>Chưa có đánh giá nào</h3>
              <p>Hãy là người đầu tiên chia sẻ trải nghiệm để những khách hàng sau dễ quyết định hơn.</p>
            </div>
          @endforelse
        </div>

        <div class="mt-6">
          {{ $reviews->links() }}
        </div>

        @auth
          <div class="review-form-card">
            <h3>Viết đánh giá của bạn</h3>
            <form action="{{ route('review.store', $product->id) }}" method="POST" enctype="multipart/form-data" class="space-y-4">
              @csrf
              <div>
                <label class="review-form-label">Đánh giá <span class="text-red-500">*</span></label>
                <div class="review-star-input" id="star-rating">
                  @for($star = 1; $star <= 5; $star++)
                    <i class="fas fa-star text-gray-300 cursor-pointer hover:text-yellow-400 transition-colors" data-value="{{ $star }}"></i>
                  @endfor
                </div>
                <input type="hidden" name="rating" id="rating-input" value="5">
              </div>

              <div>
                <label class="review-form-label">Tiêu đề</label>
                <input type="text" name="title" class="review-form-field" placeholder="Tóm tắt nhanh đánh giá của bạn">
              </div>

              <div>
                <label class="review-form-label">Nội dung <span class="text-red-500">*</span></label>
                <textarea name="body" rows="4" class="review-form-field" placeholder="Chia sẻ trải nghiệm của bạn..." required minlength="10"></textarea>
                @error('body')
                  <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                @enderror
              </div>

              <div>
                <label class="review-form-label">Ảnh đính kèm</label>
                <input type="file" name="images[]" multiple accept="image/*" class="review-form-file">
              </div>

              <button type="submit" class="review-form-submit">Gửi đánh giá</button>
            </form>
          </div>
        @else
          <div class="product-empty-state">
            <i class="fas fa-user-lock"></i>
            @if (config('app.portfolio_demo'))
              <h3>Reviews disabled in the public demo</h3>
            @else
              <h3>Cần đăng nhập để viết đánh giá</h3>
              <p><a href="{{ route('login') }}">Đăng nhập</a> để chia sẻ nhận xét sau khi trải nghiệm sản phẩm.</p>
            @endif
          </div>
        @endauth
      </div>
    </section>

    @if (config('ai.enabled') && config('ai.product_qa.enabled'))
      @include('users.partials.ai-product-qa')
    @endif

    @if ($relatedProducts->isNotEmpty())
      <section class="product-related-section surface-card">
        <div class="section-heading">
          <div class="section-heading__copy">
            <span class="section-chip"><i class="fas fa-bolt"></i> Gợi ý thêm</span>
            <h2 class="mt-3">Sản phẩm tương tự</h2>
            <p>Khám phá các sản phẩm khác trong cùng danh mục.</p>
          </div>
        </div>

        <div class="home-products-grid">
          @foreach ($relatedProducts as $relatedProduct)
            <x-users.product-item :product="$relatedProduct" />
          @endforeach
        </div>
      </section>
    @endif
  </main>
@endsection

@push('scripts')
  @php
    $productScriptData = [
      'portfolio_demo'   => config('app.portfolio_demo'),
    'id'               => $product->id,
    'title'            => $product->title,
    'slug'             => $product->slug,
    'image'            => $product->image,
    'price'            => $product->price,
    'sale_price'       => $product->sale_price,
    'discount_percent' => $product->get_discount_percent(),
    'stock_quantity'   => $product->stock_quantity,
    'stock_status'     => $product->stock_status?->value ?? null,
    'is_out_of_stock'  => $product->isOutOfStock(),
      ];
  @endphp
  <script>
    const token = "{{ csrf_token() }}";
    const productVariants = @json($variantData);
    const product = @json($productScriptData);

    const tabs = {
      description: { button: 'descriptionTab', content: 'descriptionContent' },
      specs: { button: 'specsTab', content: 'specsContent' },
      reviews: { button: 'reviewsTab', content: 'reviewsContent' },
    };

    Object.keys(tabs).forEach((tabKey) => {
      document.getElementById(tabs[tabKey].button)?.addEventListener('click', () => {
        Object.keys(tabs).forEach((key) => {
          document.getElementById(tabs[key].button)?.classList.remove('is-active');
          document.getElementById(tabs[key].content)?.classList.add('hidden');
        });

        document.getElementById(tabs[tabKey].button)?.classList.add('is-active');
        document.getElementById(tabs[tabKey].content)?.classList.remove('hidden');
      });
    });

    const stars = document.querySelectorAll('#star-rating .fa-star');
    const ratingInput = document.getElementById('rating-input');

    if (stars.length && ratingInput) {
      stars.forEach((star, index) => {
        star.addEventListener('click', () => {
          ratingInput.value = index + 1;
          stars.forEach((item, itemIndex) => {
            item.classList.toggle('text-yellow-400', itemIndex <= index);
            item.classList.toggle('text-gray-300', itemIndex > index);
          });
        });
      });

      stars.forEach((star) => {
        star.classList.add('text-yellow-400');
        star.classList.remove('text-gray-300');
      });
    }
  </script>
  <script src="{{ asset('users/assets/js/products/product_detail.js') }}?v={{ time() }}"></script>
@endpush
