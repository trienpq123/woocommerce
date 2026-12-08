@extends('users.index')
@push('styles')
  <link rel="stylesheet" href="{{ asset('users/assets/css/category.css') }}">
@endpush
@section('content')
  <main class="storefront-main container mx-auto px-4 py-8"
    x-data="categoryFilter('{{ route('category', ['slug' => $category->slug]) }}')" x-init="init()">

    <nav class="text-sm text-gray-500 mb-4" aria-label="Breadcrumb">
      <ol class="list-none p-0 inline-flex">
        <li class="flex items-center">
          <a href="{{ route('index') }}" class="text-red-600 hover:text-red-800">Trang chủ</a>
          <svg class="fill-current w-3 h-3 mx-2" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 320 512">
            <path
              d="M285.476 272.971L91.132 467.314c-9.373 9.373-24.569 9.373-33.941 0l-22.667-22.667c-9.357-9.357-9.375-24.522-.04-33.901L188.505 256 34.484 101.255c-9.335-9.379-9.317-24.544.04-33.901l22.667-22.667c9.373-9.373 24.569-9.373 33.941 0L285.476 239.029c9.373 9.372 9.373 24.568 0 33.942z" />
          </svg>
        </li>
        <li><span class="text-gray-700">{{ $category->name }}</span></li>
      </ol>
    </nav>

    <h1 class="text-3xl font-extrabold text-gray-900 mb-6">{{ $category->name }}</h1>

    <div class="grid grid-cols-1 lg:grid-cols-4 gap-8">
      {{-- Filter Sidebar --}}
      <aside class="lg:col-span-1 bg-white p-6 rounded-xl shadow-lg h-fit lg:sticky lg:top-4"
        :class="showFilter ? 'fixed inset-0 z-50 overflow-y-auto lg:relative lg:inset-auto' : 'hidden lg:block'">

        <div class="flex items-center justify-between mb-5">
          <h2 class="text-xl font-bold text-gray-800">Bộ lọc sản phẩm</h2>
          <button @click="showFilter = false" class="lg:hidden text-gray-500 hover:text-gray-700">
            <i class="fas fa-times text-xl"></i>
          </button>
        </div>

        {{-- Price Range --}}
        @if(isset($filters['price']))
          <div class="mb-6">
            <h3 class="font-semibold text-gray-700 mb-3">{{ $filters['price']['title'] }}</h3>
            <div class="space-y-2">
              @foreach($filters['price']['ranges'] as $range)
                <label class="flex items-center cursor-pointer group">
                  <input type="radio" name="price" value="{{ $range['value'] }}" x-model="activeFilters.price"
                    @change="applyFilters()" class="w-4 h-4 text-red-600 border-gray-300 focus:ring-red-500">
                  <span class="ml-2 text-sm text-gray-600 group-hover:text-red-600 transition-colors">
                    {{ $range['label'] }}
                  </span>
                </label>
              @endforeach
            </div>
          </div>
        @endif

        {{-- Checkbox Filters --}}
        @foreach($filters as $key => $filter)
          @if($filter['type'] === 'checkbox')
            <div class="mb-6">
              <h3 class="font-semibold text-gray-700 mb-3">{{ $filter['title'] }}</h3>
              <div class="space-y-2">
                @foreach($filter['data'] as $option)
                  <label class="flex items-center cursor-pointer group">
                    <input type="checkbox" name="{{ $filter['name'] }}" value="{{ $option->value }}"
                      x-model="activeFilters.{{ $filter['name'] }}" @change="applyFilters()"
                      class="w-4 h-4 text-red-600 border-gray-300 rounded focus:ring-red-500">
                    <span class="ml-2 text-sm text-gray-600 group-hover:text-red-600 transition-colors">
                      {{ $option->label() ?? $option->name }}
                    </span>
                  </label>
                @endforeach
              </div>
            </div>
          @endif
        @endforeach

        {{-- Reset --}}
        <button @click="resetFilters()"
          class="w-full border border-gray-300 text-gray-600 py-2.5 rounded-lg font-semibold hover:bg-gray-50 transition-colors text-sm">
          <i class="fas fa-undo mr-1"></i> Xóa bộ lọc
        </button>
      </aside>

      {{-- Product Section --}}
      <section class="lg:col-span-3">
        {{-- Toolbar --}}
        <div class="flex flex-col sm:flex-row justify-between items-center bg-white p-4 rounded-xl shadow-md mb-6 gap-3">
          <div class="flex items-center gap-3">
            <button @click="showFilter = true"
              class="lg:hidden text-gray-700 bg-gray-100 border border-gray-300 text-sm font-semibold rounded-lg px-4 py-2">
              <i class="fa-solid fa-filter mr-1"></i> Bộ lọc
            </button>
            <span class="text-gray-600 text-sm" x-text="totalProducts + ' sản phẩm'">{{ $products->total() }} sản
              phẩm</span>
          </div>

          <div class="flex items-center gap-2">
            <span class="text-gray-600 text-sm hidden sm:block">Sắp xếp:</span>
            <select x-model="activeFilters.sort" @change="applyFilters()"
              class="border border-gray-300 rounded-lg px-3 py-2 text-sm text-gray-700 focus:ring-2 focus:ring-red-500 focus:outline-none">
              <option value="">Mặc định</option>
              <option value="price_asc">Giá: Thấp → Cao</option>
              <option value="price_desc">Giá: Cao → Thấp</option>
              <option value="newest">Mới nhất</option>
              <option value="bestseller">Bán chạy</option>
            </select>
          </div>
        </div>

        {{-- Loading --}}
        <div x-show="loading" class="flex justify-center items-center py-16">
          <div class="animate-spin rounded-full h-10 w-10 border-b-2 border-red-600"></div>
        </div>

        {{-- Product Grid --}}
        <div x-show="!loading" id="product-results">
          @include('users.partials.product-grid', ['products' => $products])
        </div>
      </section>
    </div>
  </main>
@endsection

@push('scripts')
  <script>
    function categoryFilter(baseUrl) {
      return {
        baseUrl: baseUrl,
        loading: false,
        showFilter: false,
        totalProducts: {{ $products->total() }},
        activeFilters: {
          price: '{{ request('price', '') }}',
          stock_status: @json(request()->has('stock_status') ? (array) request('stock_status') : []),
          condition: @json(request()->has('condition') ? (array) request('condition') : []),
          sort: '{{ request('sort', '') }}',
        },

        init() {
          // Handle pagination clicks via event delegation
          document.addEventListener('click', (e) => {
            const link = e.target.closest('#product-results a[href]');
            if (link && link.href.includes(this.baseUrl.split('?')[0])) {
              e.preventDefault();
              this.fetchPage(link.href);
            }
          });
        },

        buildParams(extraParams = {}) {
          const params = new URLSearchParams();
          if (this.activeFilters.price) params.set('price', this.activeFilters.price);
          if (this.activeFilters.sort) params.set('sort', this.activeFilters.sort);
          this.activeFilters.stock_status.forEach(v => params.append('stock_status[]', v));
          this.activeFilters.condition.forEach(v => params.append('condition[]', v));
          Object.entries(extraParams).forEach(([k, v]) => params.set(k, v));
          return params;
        },

        applyFilters() {
          const url = this.baseUrl + '?' + this.buildParams().toString();
          this.fetchPage(url);
        },

        fetchPage(url) {
          this.loading = true;
          fetch(url, {
            headers: {
              'X-Requested-With': 'XMLHttpRequest',
              'Accept': 'application/json',
            }
          })
            .then(r => r.json())
            .then(data => {
              document.getElementById('product-results').innerHTML = data.html;
              this.totalProducts = data.total;
              this.loading = false;
              window.scrollTo({ top: 0, behavior: 'smooth' });
            })
            .catch(() => { this.loading = false; });
        },

        resetFilters() {
          this.activeFilters = { price: '', stock_status: [], condition: [], sort: '' };
          this.applyFilters();
        },
      };
    }
  </script>
@endpush
