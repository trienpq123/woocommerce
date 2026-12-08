@extends('users.index')
@push('styles')
  <link rel="stylesheet" href="{{ asset('users/assets/css/blog.css') }}">
@endpush
@section('content')
  <main class="storefront-main container mx-auto px-4 py-8">
    <nav class="text-sm text-gray-500 mb-4" aria-label="Breadcrumb">
    <ol class="list-none p-0 inline-flex">
      <li class="flex items-center">
      <a href="{{ route('index') }}" class="text-red-600 hover:text-red-800">Trang chủ</a>
      <svg class="fill-current w-3 h-3 mx-2" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 320 512">
        <path
        d="M285.476 272.971L91.132 467.314c-9.373 9.373-24.569 9.373-33.941 0l-22.667-22.667c-9.357-9.357-9.375-24.522-.04-33.901L188.505 256 34.484 101.255c-9.335-9.379-9.317-24.544.04-33.901l22.667-22.667c9.373-9.373 24.569-9.373 33.941 0L285.476 239.029c9.373 9.372 9.373 24.568 0 33.942z" />
      </svg>
      </li>
      <li>
      <span class="text-gray-700">{{ $topic->title }}</span>
      </li>
    </ol>
    </nav>

    <h1 class="text-3xl font-extrabold text-gray-900 mb-6">{{ $topic->title }}</h1>

    <div class="grid grid-cols-1 lg:grid-cols-4 gap-8">
    <section class="lg:col-span-3">
      <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
          <x-users.blog-item :topic="$topic" :articles="$articles" />
      </div>
      {{ $articles->links() }}

    </section>

    <aside class="lg:col-span-1 bg-white p-6 rounded-xl shadow-lg h-fit sticky top-4">
      <div class="mb-8">
      <h2 class="text-xl font-bold text-gray-800 mb-5 flex items-center">
        <i class="fas fa-folder-open text-red-500 mr-2"></i> Danh mục tin tức
      </h2>
      <ul class="space-y-2 text-gray-700">
        <li><a href="#" class="block p-2 rounded-lg sidebar-item hover:font-semibold">Đánh giá sản phẩm</a></li>
        <li><a href="#" class="block p-2 rounded-lg sidebar-item hover:font-semibold">Thủ thuật & Hướng dẫn</a></li>
        <li><a href="#" class="block p-2 rounded-lg sidebar-item hover:font-semibold">Tin tức thị trường</a></li>
        <li><a href="#" class="block p-2 rounded-lg sidebar-item hover:font-semibold">Khuyến mãi & Ưu đãi</a></li>
        <li><a href="#" class="block p-2 rounded-lg sidebar-item hover:font-semibold">So sánh sản phẩm</a></li>
      </ul>
      </div>

      <div>
      <h2 class="text-xl font-bold text-gray-800 mb-5 flex items-center">
        <i class="fas fa-fire text-red-500 mr-2"></i> Bài viết nổi bật
      </h2>
      <div class="space-y-4">
        <a href="#" class="flex items-center space-x-3 sidebar-item p-2 rounded-lg">
        <img src="https://placehold.co/80x80/E0E0E0/333333?text=N%E1%BB%95i+b%E1%BA%ADt+1" alt="Bài viết nổi bật 1"
          class="w-20 h-20 object-cover rounded-md flex-shrink-0">
        <div>
          <h3 class="text-md font-semibold text-gray-800 leading-snug">Top 10 smartphone đáng mua nhất 2025</h3>
          <p class="text-gray-500 text-xs mt-1"><i class="far fa-calendar-alt mr-1"></i> 20/05/2025</p>
        </div>
        </a>
        <a href="#" class="flex items-center space-x-3 sidebar-item p-2 rounded-lg">
        <img src="https://placehold.co/80x80/E0E0E0/333333?text=N%E1%BB%95i+b%E1%BA%ADt+2" alt="Bài viết nổi bật 2"
          class="w-20 h-20 object-cover rounded-md flex-shrink-0">
        <div>
          <h3 class="text-md font-semibold text-gray-800 leading-snug">Cách bảo vệ dữ liệu cá nhân trên điện thoại
          </h3>
          <p class="text-gray-500 text-xs mt-1"><i class="far fa-calendar-alt mr-1"></i> 18/05/2025</p>
        </div>
        </a>
        <a href="#" class="flex items-center space-x-3 sidebar-item p-2 rounded-lg">
        <img src="https://placehold.co/80x80/E0E0E0/333333?text=N%E1%BB%95i+b%E1%BA%ADt+3" alt="Bài viết nổi bật 3"
          class="w-20 h-20 object-cover rounded-md flex-shrink-0">
        <div>
          <h3 class="text-md font-semibold text-gray-800 leading-snug">Xu hướng công nghệ AI năm 2025</h3>
          <p class="text-gray-500 text-xs mt-1"><i class="far fa-calendar-alt mr-1"></i> 15/05/2025</p>
        </div>
        </a>
      </div>
      </div>
    </aside>
    </div>
  </main>
@endsection
@push('scripts')
  <script src="{{ asset('users/assets/js/blog.js') }}"></script>
@endpush
