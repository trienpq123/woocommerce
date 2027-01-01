@extends('users.index')
@push('styles')
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
  <link rel="stylesheet" href="{{ asset('users/assets/css/blog.css') }}">
@endpush
@section('content')
@if (config('app.portfolio_demo'))
  <main class="storefront-main container mx-auto px-4 py-8">
    <article class="surface-card max-w-4xl mx-auto p-8">
      <a href="{{ route('blog') }}" class="brand-button-secondary">Engineering notes</a>
      <h1 class="text-3xl font-bold mt-6 mb-4">{{ $article->title }}</h1>
      <p class="text-gray-500 mb-6">Portfolio engineering note · {{ $article->created_at?->format('d/m/Y') }}</p>
      <div class="prose max-w-none">{!! $article->content !!}</div>
    </article>
  </main>
@else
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
      <li class="flex items-center">
      <a href="#" class="text-red-600 hover:text-red-800">Tin tức</a>
      <svg class="fill-current w-3 h-3 mx-2" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 320 512">
        <path
        d="M285.476 272.971L91.132 467.314c-9.373 9.373-24.569 9.373-33.941 0l-22.667-22.667c-9.357-9.357-9.375-24.522-.04-33.901L188.505 256 34.484 101.255c-9.335-9.379-9.317-24.544.04-33.901l22.667-22.667c9.373-9.373 24.569-9.373 33.941 0L285.476 239.029c9.373 9.372 9.373 24.568 0 33.942z" />
      </svg>
      </li>
      <li>
      <span class="text-gray-700 line-clamp-1">Đánh giá chi tiết iPhone 16 Pro Max...</span>
      </li>
    </ol>
    </nav>

    <div class="grid grid-cols-1 lg:grid-cols-4 gap-8">
    <section class="lg:col-span-3 bg-white p-8 rounded-xl shadow-lg">
      <h1 class="text-4xl font-extrabold text-gray-900 mb-4 leading-tight" id="article-title">{{ $article->title }}</h1>
      <div class="flex items-center text-gray-500 text-sm mb-6 space-x-4">
      <span><i class="fas fa-user-edit mr-1"></i> Bởi: {{ $article->user?->name ?? 'Editorial team' }}</span>
      <span><i class="far fa-calendar-alt mr-1"></i> {{ $article->created_at->format('d/m/Y') }}</span>
      <span><i class="far fa-eye mr-1"></i> chưa làm lượt xem</span>
      <span><i class="far fa-comment-dots mr-1"></i> chưa làm bình luận</span>
      </div>

      {{-- <img src="https://placehold.co/800x450/C0C0C0/333333?text=iPhone+16+Pro+Max+Review"
      alt="Hình ảnh iPhone 16 Pro Max" class="w-full h-auto object-cover rounded-xl mb-8 shadow-md">

      <div class="article-content prose max-w-none text-gray-800 text-lg leading-relaxed" id="article-full-content">
      <p>
        iPhone 16 Pro Max vừa ra mắt đã gây bão cộng đồng công nghệ với hàng loạt cải tiến đáng kể. Liệu những nâng
        cấp này có đủ sức thuyết phục người dùng bỏ tiền nâng cấp từ các thế hệ trước? Hãy cùng HoangHaMobile đi sâu
        vào đánh giá chi tiết siêu phẩm này.
      </p>

      <h2>1. Thiết kế và Màn hình: Tinh tế và rực rỡ hơn</h2>
      <p>
        Về thiết kế, iPhone 16 Pro Max vẫn giữ ngôn ngữ thiết kế vuông vắn quen thuộc nhưng được tinh chỉnh nhẹ ở các
        cạnh viền, mang lại cảm giác cầm nắm thoải mái hơn. Điểm nhấn lớn nhất nằm ở màn hình: <span
        class="font-semibold text-red-600">màn hình Super Retina XDR với công nghệ ProMotion 120Hz</span> nay còn
        rực rỡ hơn với độ sáng tối đa vượt trội và khả năng hiển thị màu sắc chính xác tuyệt đối.
      </p>
      <img src="https://placehold.co/700x400/D0D0D0/333333?text=iPhone+16+Pro+Max+Display"
        alt="Màn hình iPhone 16 Pro Max">
      <blockquote>
        "Màn hình của iPhone 16 Pro Max thực sự là một kiệt tác. Trải nghiệm xem phim, chơi game hay chỉnh sửa ảnh đều
        được nâng lên một tầm cao mới."
      </blockquote>

      <h2>2. Hiệu năng: Sức mạnh không đối thủ với chip A18 Bionic</h2>
      <p>
        Trái tim của iPhone 16 Pro Max là con chip <span class="font-semibold text-red-600">A18 Bionic</span> mới
        nhất, được sản xuất trên tiến trình tiên tiến. Với hiệu năng CPU và GPU vượt trội, mọi tác vụ từ chơi game đồ
        họa nặng, chỉnh sửa video 8K đến các ứng dụng AI đều diễn ra mượt mà, không hề có độ trễ.
      </p>
      <ul class="list-disc list-inside ml-4 space-y-1">
        <li>Hiệu suất CPU tăng 20% so với thế hệ trước.</li>
        <li>Hiệu suất GPU tăng 30%, tối ưu cho gaming và đồ họa.</li>
        <li>Neural Engine cải tiến mạnh mẽ cho các tác vụ AI.</li>
      </ul>

      <h2>3. Camera: Chụp ảnh chuyên nghiệp trong mọi điều kiện</h2>
      <p>
        Hệ thống camera Pro trên iPhone 16 Pro Max tiếp tục là điểm sáng. Camera chính được nâng cấp lên <span
        class="font-semibold text-red-600">50MP</span> với cảm biến lớn hơn, thu sáng tốt hơn trong điều kiện thiếu
        sáng. Camera Ultra Wide và Telephoto cũng được cải tiến, mang lại những bức ảnh và video chất lượng điện ảnh.
      </p>
      <img src="https://placehold.co/700x400/E0E0E0/333333?text=iPhone+16+Pro+Max+Camera"
        alt="Camera iPhone 16 Pro Max">
      <p>
        Tính năng Cinematic Mode và ProRAW được tối ưu hóa, cho phép người dùng thỏa sức sáng tạo.
      </p>

      <h2>4. Thời lượng pin và sạc: Bền bỉ suốt ngày dài</h2>
      <p>
        Với viên pin dung lượng lớn hơn và tối ưu hóa phần mềm, iPhone 16 Pro Max mang đến thời lượng sử dụng pin ấn
        tượng, dễ dàng đáp ứng nhu cầu cả ngày dài. Công nghệ sạc nhanh cũng được cải thiện, giúp bạn nhanh chóng nạp
        đầy năng lượng.
      </p>

      <h2>Kết luận: Đáng giá từng đồng?</h2>
      <p>
        iPhone 16 Pro Max là một bản nâng cấp toàn diện, đặc biệt ở hiệu năng, camera và màn hình. Nếu bạn đang tìm
        kiếm một chiếc smartphone mạnh mẽ, cao cấp và sẵn sàng chi trả, đây chắc chắn là một lựa chọn không thể bỏ
        qua. Đối với những người dùng các thế hệ iPhone gần đây, việc nâng cấp sẽ phụ thuộc vào nhu cầu cá nhân và mức
        độ ưu tiên các tính năng mới.
      </p>
      </div> --}}
      <div class="article-content prose max-w-none text-gray-800 text-lg leading-relaxed" id="article-full-content">
        {!! $article->content !!}
      </div>

      <div class="mt-12 pt-8 border-t border-gray-200">
      <h2 class="text-2xl font-bold text-gray-800 mb-6 flex items-center">
        <i class="fas fa-comments text-red-600 mr-3"></i> Bình luận (15)
      </h2>
      <div class="space-y-6">
        <div class="flex space-x-4 bg-gray-50 p-4 rounded-lg shadow-sm">
        <img src="https://placehold.co/50x50/B0B0B0/333333?text=AVT" alt="Avatar" class="w-12 h-12 rounded-full">
        <div>
          <p class="font-semibold text-gray-800">Nguyễn Thị B <span
            class="text-gray-500 text-sm font-normal ml-2">28/05/2025 lúc 10:30 AM</span></p>
          <p class="text-gray-700 mt-1">Bài viết rất chi tiết và hữu ích! Đang phân vân có nên nâng cấp không thì
          đọc xong thấy rõ ràng hơn nhiều.</p>
          <a href="#" class="text-blue-600 text-sm hover:underline mt-2 inline-block">Trả lời</a>
        </div>
        </div>
        <div class="flex space-x-4 bg-gray-50 p-4 rounded-lg shadow-sm">
        <img src="https://placehold.co/50x50/B0B0B0/333333?text=AVT" alt="Avatar" class="w-12 h-12 rounded-full">
        <div>
          <p class="font-semibold text-gray-800">Trần Văn C <span
            class="text-gray-500 text-sm font-normal ml-2">28/05/2025 lúc 11:00 AM</span></p>
          <p class="text-gray-700 mt-1">Camera 50MP nghe hấp dẫn quá, chắc phải trải nghiệm thử mới được. Cảm ơn
          HoangHaMobile!</p>
          <a href="#" class="text-blue-600 text-sm hover:underline mt-2 inline-block">Trả lời</a>
        </div>
        </div>
      </div>

      <h3 class="text-xl font-bold text-gray-800 mt-10 mb-4">Để lại bình luận của bạn</h3>
      <form class="space-y-4">
        <div>
        <label for="comment_name" class="block text-gray-700 text-base font-semibold mb-2">Tên của bạn:</label>
        <input type="text" id="comment_name" name="comment_name"
          class="w-full p-3 border border-gray-300 rounded-lg comment-input-field" required>
        </div>
        <div>
        <label for="comment_email" class="block text-gray-700 text-base font-semibold mb-2">Email:</label>
        <input type="email" id="comment_email" name="comment_email"
          class="w-full p-3 border border-gray-300 rounded-lg comment-input-field" required>
        </div>
        <div>
        <label for="comment_content" class="block text-gray-700 text-base font-semibold mb-2">Nội dung bình
          luận:</label>
        <textarea id="comment_content" name="comment_content" rows="5"
          class="w-full p-3 border border-gray-300 rounded-lg comment-input-field resize-y" required></textarea>
        </div>
        <button type="submit"
        class="bg-red-600 text-white py-2.5 px-6 rounded-lg font-bold hover:bg-red-700 transition-colors duration-200">
        Gửi bình luận
        </button>
      </form>
      </div>
    </section>

    <aside class="lg:col-span-1 bg-white p-6 rounded-xl shadow-lg h-fit sticky top-4">
      <h2 class="text-xl font-bold text-gray-800 mb-5 flex items-center">
      <i class="fas fa-newspaper text-red-500 mr-2"></i> Bài viết liên quan
      </h2>
      <div class="space-y-4">
      <a href="#" class="flex items-center space-x-3 related-article-card p-2 rounded-lg">
        <img src="https://placehold.co/80x80/E0E0E0/333333?text=LQ1" alt="Bài viết liên quan 1"
        class="w-20 h-20 object-cover rounded-md flex-shrink-0">
        <div>
        <h3 class="text-md font-semibold text-gray-800 leading-snug">So sánh iPhone 16 Pro Max và Galaxy S24 Ultra
        </h3>
        <p class="text-gray-500 text-xs mt-1"><i class="far fa-calendar-alt mr-1"></i> 26/05/2025</p>
        </div>
      </a>
      <a href="#" class="flex items-center space-x-3 related-article-card p-2 rounded-lg">
        <img src="https://placehold.co/80x80/E0E0E0/333333?text=LQ2" alt="Bài viết liên quan 2"
        class="w-20 h-20 object-cover rounded-md flex-shrink-0">
        <div>
        <h3 class="text-md font-semibold text-gray-800 leading-snug">Công nghệ sạc nhanh trên iPhone 16 series</h3>
        <p class="text-gray-500 text-xs mt-1"><i class="far fa-calendar-alt mr-1"></i> 25/05/2025</p>
        </div>
      </a>
      <a href="#" class="flex items-center space-x-3 related-article-card p-2 rounded-lg">
        <img src="https://placehold.co/80x80/E0E0E0/333333?text=LQ3" alt="Bài viết liên quan 3"
        class="w-20 h-20 object-cover rounded-md flex-shrink-0">
        <div>
        <h3 class="text-md font-semibold text-gray-800 leading-snug">Thủ thuật tối ưu pin iPhone hiệu quả</h3>
        <p class="text-gray-500 text-xs mt-1"><i class="far fa-calendar-alt mr-1"></i> 23/05/2025</p>
        </div>
      </a>
      </div>
    </aside>
    </div>
  </main>
@endif
@endsection
@push('scripts')
  @unless (config('app.portfolio_demo'))
    <script src="{{ asset('users/assets/js/blog.js') }}"></script>
  @endunless
@endpush
