@extends('users.index')
@push('styles')
  <link rel="stylesheet" href="{{ asset('users/assets/css/search.css') }}">
@endpush
@section('content')
    <main class="storefront-main container mx-auto px-4 py-8">
        <nav class="text-sm text-gray-500 mb-4" aria-label="Breadcrumb">
            <ol class="list-none p-0 inline-flex">
                <li class="flex items-center">
                    <a href="{{ route('index') }}" class="text-red-600 hover:text-red-800">Trang chủ</a>
                    <svg class="fill-current w-3 h-3 mx-2" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 320 512"><path d="M285.476 272.971L91.132 467.314c-9.373 9.373-24.569 9.373-33.941 0l-22.667-22.667c-9.357-9.357-9.375-24.522-.04-33.901L188.505 256 34.484 101.255c-9.335-9.379-9.317-24.544.04-33.901l22.667-22.667c9.373-9.373 24.569-9.373 33.941 0L285.476 239.029c9.373 9.372 9.373 24.568 0 33.942z"/></svg>
                </li>
                <li>
                    <span class="text-gray-700">Tìm kiếm</span>
                </li>
            </ol>
        </nav>

        <h1 class="text-3xl font-bold text-gray-900 mb-6">Có <span class="text-red-600">{{ $products->total() }}</span> kết quả tìm kiếm</h1>

        <div class="grid grid-cols-1 lg:grid-cols-4 gap-8">
            <aside class="lg:col-span-1 bg-white p-6 rounded-xl shadow-lg h-fit sticky top-4">
                <h2 class="text-xl font-bold text-gray-800 mb-5">Bộ lọc kết quả</h2>

                <div class="mb-6">
                    <h3 class="font-semibold text-gray-700 mb-3 flex items-center">
                        <i class="fas fa-folder-open text-red-500 mr-2"></i> Danh mục
                    </h3>
                    <ul class="space-y-2 text-gray-600 text-sm">
                        <li><label class="flex items-center cursor-pointer"><input type="checkbox" class="form-checkbox text-red-600 rounded mr-2 filter-option-checkbox"> Điện thoại</label></li>
                        <li><label class="flex items-center cursor-pointer"><input type="checkbox" class="form-checkbox text-red-600 rounded mr-2 filter-option-checkbox"> Phụ kiện điện thoại</label></li>
                        <li><label class="flex items-center cursor-pointer"><input type="checkbox" class="form-checkbox text-red-600 rounded mr-2 filter-option-checkbox"> Tin tức</label></li>
                        <li><label class="flex items-center cursor-pointer"><input type="checkbox" class="form-checkbox text-red-600 rounded mr-2 filter-option-checkbox"> Laptop</label></li>
                    </ul>
                </div>

                <div class="mb-6">
                    <h3 class="font-semibold text-gray-700 mb-3 flex items-center">
                        <i class="fas fa-tag text-red-500 mr-2"></i> Thương hiệu
                    </h3>
                    <ul class="space-y-2 text-gray-600 text-sm">
                        <li><label class="flex items-center cursor-pointer"><input type="checkbox" class="form-checkbox text-red-600 rounded mr-2 filter-option-checkbox"> Apple</label></li>
                        <li><label class="flex items-center cursor-pointer"><input type="checkbox" class="form-checkbox text-red-600 rounded mr-2 filter-option-checkbox"> Samsung</label></li>
                        <li><label class="flex items-center cursor-pointer"><input type="checkbox" class="form-checkbox text-red-600 rounded mr-2 filter-option-checkbox"> Xiaomi</label></li>
                        <li><label class="flex items-center cursor-pointer"><input type="checkbox" class="form-checkbox text-red-600 rounded mr-2 filter-option-checkbox"> OPPO</label></li>
                    </ul>
                </div>

                <div class="mb-6">
                    <h3 class="font-semibold text-gray-700 mb-3 flex items-center">
                        <i class="fas fa-dollar-sign text-red-500 mr-2"></i> Mức giá
                    </h3>
                    <ul class="space-y-2 text-gray-600 text-sm">
                        <li><label class="flex items-center cursor-pointer"><input type="radio" name="price_range" class="form-radio text-red-600 mr-2 filter-option-radio"> Dưới 2 triệu</label></li>
                        <li><label class="flex items-center cursor-pointer"><input type="radio" name="price_range" class="form-radio text-red-600 mr-2 filter-option-radio"> 2 - 5 triệu</label></li>
                        <li><label class="flex items-center cursor-pointer"><input type="radio" name="price_range" class="form-radio text-red-600 mr-2 filter-option-radio"> 5 - 10 triệu</label></li>
                        <li><label class="flex items-center cursor-pointer"><input type="radio" name="price_range" class="form-radio text-red-600 mr-2 filter-option-radio"> Trên 10 triệu</label></li>
                    </ul>
                </div>

                <button class="w-full bg-red-600 text-white py-2.5 rounded-lg font-semibold hover:bg-red-700 transition-colors duration-200 shadow-md">
                    Áp dụng bộ lọc
                </button>
            </aside>

            <section class="lg:col-span-3">
                <div class="flex flex-col sm:flex-row justify-between items-center bg-white p-4 rounded-xl shadow-md mb-6">
                    <span class="text-gray-700 font-bold mb-2 sm:mb-0">{{ $products->total() }} tìm kiếm</span>
                    <div class="flex items-center space-x-3">
                        <span class="text-gray-700">Sắp xếp theo:</span>
                        <div class="relative inline-block text-left">
                            <button type="button" class="inline-flex justify-center w-full rounded-md border border-gray-300 shadow-sm px-4 py-2 bg-white text-sm font-medium text-gray-700 hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-red-500" id="sort-menu-button" aria-expanded="true" aria-haspopup="true">
                                Mức độ liên quan
                                <svg class="-mr-1 ml-2 h-5 w-5" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                    <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" />
                                </svg>
                            </button>
                            <div class="origin-top-right absolute right-0 mt-2 w-56 rounded-md shadow-lg bg-white ring-1 ring-black ring-opacity-5 focus:outline-none hidden" role="menu" aria-orientation="vertical" aria-labelledby="sort-menu-button" tabindex="-1" id="sort-dropdown">
                                <div class="py-1" role="none">
                                    <a href="#" class="text-gray-700 block px-4 py-2 text-sm sort-dropdown-item" role="menuitem" tabindex="-1">Mức độ liên quan</a>
                                    <a href="#" class="text-gray-700 block px-4 py-2 text-sm sort-dropdown-item" role="menuitem" tabindex="-1">Giá: Thấp đến Cao</a>
                                    <a href="#" class="text-gray-700 block px-4 py-2 text-sm sort-dropdown-item" role="menuitem" tabindex="-1">Giá: Cao đến Thấp</a>
                                    <a href="#" class="text-gray-700 block px-4 py-2 text-sm sort-dropdown-item" role="menuitem" tabindex="-1">Mới nhất</a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                @if ($products->total() > 0)
                <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-3 lg:grid-cols-4 gap-6">
                        @foreach ($products as $product)
                            <x-users.product-item :product="$product" />
                        @endforeach
                    {{-- <a href="#" class="bg-white p-4 rounded-xl shadow-md product-card flex flex-col items-center text-center">
                        <img src="https://placehold.co/200x200/F5F5F5/333333?text=iPhone+15" alt="iPhone 15" class="w-full h-auto mb-3 rounded-lg">
                        <h3 class="text-md font-semibold text-gray-800 mb-1">iPhone 15 128GB</h3>
                        <div class="text-yellow-400 text-sm mb-1">
                            <i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="far fa-star"></i>
                        </div>
                        <p class="text-red-600 font-bold text-lg mb-2">20.990.000₫</p>
                        <p class="text-gray-500 line-through text-sm">22.000.000₫</p>
                    </a>
                    <a href="#" class="bg-white p-4 rounded-xl shadow-md product-card flex flex-col items-center text-center">
                        <img src="https://placehold.co/200x200/F5F5F5/333333?text=Galaxy+S24" alt="Samsung Galaxy S24" class="w-full h-auto mb-3 rounded-lg">
                        <h3 class="text-md font-semibold text-gray-800 mb-1">Samsung Galaxy S24</h3>
                        <div class="text-yellow-400 text-sm mb-1">
                            <i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star-half-alt"></i>
                        </div>
                        <p class="text-red-600 font-bold text-lg mb-2">18.500.000₫</p>
                        <p class="text-gray-500 line-through text-sm">19.990.000₫</p>
                    </a>
                    <a href="#" class="bg-white p-4 rounded-xl shadow-md product-card flex flex-col items-center text-center">
                        <img src="https://placehold.co/200x200/F5F5F5/333333?text=Redmi+A3" alt="Xiaomi Redmi A3" class="w-full h-auto mb-3 rounded-lg">
                        <h3 class="text-md font-semibold text-gray-800 mb-1">Xiaomi Redmi A3</h3>
                        <div class="text-yellow-400 text-sm mb-1">
                            <i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i>
                        </div>
                        <p class="text-red-600 font-bold text-lg mb-2">2.490.000₫</p>
                        <p class="text-gray-500 line-through text-sm">2.990.000₫</p>
                    </a>
                    <a href="#" class="bg-white p-4 rounded-xl shadow-md product-card flex flex-col items-center text-center">
                        <img src="https://placehold.co/200x200/C0C0C0/333333?text=Tin+t%E1%BB%A9c+DT" alt="Tin tức điện thoại" class="w-full h-auto mb-3 rounded-lg">
                        <h3 class="text-md font-semibold text-gray-800 mb-1">Top điện thoại gaming 2025</h3>
                        <p class="text-gray-600 text-sm mb-2">Tin tức công nghệ</p>
                        <p class="text-blue-600 font-bold text-sm">Đọc bài viết</p>
                    </a>
                    <a href="#" class="bg-white p-4 rounded-xl shadow-md product-card flex flex-col items-center text-center">
                        <img src="https://placehold.co/200x200/F5F5F5/333333?text=Oppo+Reno" alt="Oppo Reno" class="w-full h-auto mb-3 rounded-lg">
                        <h3 class="text-md font-semibold text-gray-800 mb-1">OPPO Reno11 F 5G</h3>
                        <div class="text-yellow-400 text-sm mb-1">
                            <i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star-half-alt"></i><i class="far fa-star"></i>
                        </div>
                        <p class="text-red-600 font-bold text-lg mb-2">8.490.000₫</p>
                        <p class="text-gray-500 line-through text-sm">8.990.000₫</p>
                    </a>
                    <a href="#" class="bg-white p-4 rounded-xl shadow-md product-card flex flex-col items-center text-center">
                        <img src="https://placehold.co/200x200/F5F5F5/333333?text=Vivo+Y" alt="Vivo Y" class="w-full h-auto mb-3 rounded-lg">
                        <h3 class="text-md font-semibold text-gray-800 mb-1">Vivo Y100 5G</h3>
                        <div class="text-yellow-400 text-sm mb-1">
                            <i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i>
                        </div>
                        <p class="text-red-600 font-bold text-lg mb-2">7.990.000₫</p>
                        <p class="text-gray-500 line-through text-sm">8.500.000₫</p>
                    </a> --}}
                </div>
                @else
                <div class="text-center text-gray-600 text-lg">
                    <i class="fas fa-search-minus text-6xl text-gray-300 mb-4"></i>
                    <p class="text-2xl font-semibold mb-2">Không tìm thấy sản phẩm nào</p>
                </div>
                @endif

                {{-- @if($products->total() > 0) --}}
                    {{ $products->links() }}
                {{-- @endif --}}

            </section>
        </div>
    </main>
@endsection
@push('scripts')
  <script src="{{ asset('users/assets/js/search.js') }}"></script>
@endpush
