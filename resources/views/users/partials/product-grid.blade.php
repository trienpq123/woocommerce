@if ($products->count() > 0)
  <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-3 lg:grid-cols-4 gap-6" id="product-grid">
    @foreach ($products as $product)
      <div class="bg-white p-4 rounded-xl shadow-md hover:shadow-lg transition-shadow group">
        <a href="{{ route('product.detail', $product->slug) }}" class="block">
          <div class="relative overflow-hidden rounded-lg mb-3">
            <img src="{{ getImageUrl($product->image[0] ?? null) }}"
              alt="{{ $product->title }}"
              class="w-full h-40 object-cover group-hover:scale-105 transition-transform duration-300">
            @if(! config('app.portfolio_demo') && $product->sale_price)
              <span class="absolute top-2 left-2 bg-red-600 text-white text-xs font-bold px-2 py-0.5 rounded">
                -{{ $product->get_discount_percent() }}
              </span>
            @endif
          </div>
          <h3 class="text-sm font-semibold text-gray-800 mb-1 line-clamp-2">{{ $product->title }}</h3>
          <div class="flex items-center gap-2">
            <span class="text-red-600 font-bold">
              {{ number_format(config('app.portfolio_demo') ? $product->price : ($product->sale_price ?? $product->price), 0, '.', '.') }}₫
            </span>
            @if(! config('app.portfolio_demo') && $product->sale_price)
              <span class="text-gray-400 text-xs line-through">
                {{ number_format($product->price, 0, '.', '.') }}₫
              </span>
            @endif
          </div>
        </a>
      </div>
    @endforeach
  </div>
  <div class="mt-6" id="pagination-links">
    {{ $products->links() }}
  </div>
@else
  <div class="text-center py-16 text-gray-500">
    <i class="fas fa-search text-4xl mb-4 text-gray-300"></i>
    <p class="text-lg">Không tìm thấy sản phẩm phù hợp</p>
    <p class="text-sm mt-1">Thử thay đổi bộ lọc hoặc từ khóa tìm kiếm</p>
  </div>
@endif
