@extends('users.index')
@push('styles')
  <link rel="stylesheet" href="{{ asset('users/assets/css/about.css') }}">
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
                    <span class="text-gray-700">Về chúng tôi</span>
                </li>
            </ol>
        </nav>

        <section class="about-hero rounded-xl shadow-2xl mb-12 overflow-hidden">
            <div class="about-overlay py-20 px-8 text-center">
                <h1 class="text-5xl font-extrabold mb-4 animate-fade-in-up">HoangHaMobile: Hơn cả một cửa hàng công nghệ</h1>
                <p class="text-xl max-w-3xl mx-auto leading-relaxed animate-fade-in-up delay-200">
                    Chúng tôi là những người đam mê công nghệ, luôn nỗ lực mang đến những sản phẩm chính hãng, dịch vụ tận tâm và trải nghiệm mua sắm tuyệt vời nhất cho bạn.
                </p>
            </div>
        </section>

        <section class="story-section max-w-4xl mx-auto mb-12">
            <h2 class="text-3xl font-bold text-gray-800 text-center mb-8 flex items-center justify-center">
                <i class="fas fa-book-open text-red-600 mr-3"></i> Câu chuyện của chúng tôi
            </h2>
            <div class="prose max-w-none text-gray-700 text-lg leading-relaxed">
                <p>
                    HoangHaMobile được thành lập vào năm 2010 với sứ mệnh ban đầu là cung cấp các thiết bị di động chất lượng cao cho người tiêu dùng Việt Nam. Từ một cửa hàng nhỏ với vài nhân viên, chúng tôi đã không ngừng phát triển, mở rộng quy mô và đa dạng hóa sản phẩm để trở thành một trong những chuỗi bán lẻ công nghệ hàng đầu cả nước.
                </p>
                <p>
                    Hành trình của chúng tôi là sự kết hợp giữa niềm đam mê công nghệ, sự tận tâm với khách hàng và khát vọng không ngừng đổi mới. Chúng tôi tự hào là cầu nối giúp hàng triệu người Việt tiếp cận với những sản phẩm công nghệ tiên tiến nhất từ các thương hiệu hàng đầu thế giới.
                </p>
                <p>
                    Mỗi cột mốc đạt được đều là nhờ sự tin tưởng và ủng hộ của Quý khách hàng, cùng với sự cống hiến không ngừng nghỉ của đội ngũ nhân viên HoangHaMobile. Chúng tôi cam kết sẽ tiếp tục mang đến những giá trị tốt nhất, vượt trên cả sự mong đợi.
                </p>
            </div>
        </section>

        <section class="bg-white p-8 rounded-xl shadow-lg mb-12">
            <h2 class="text-3xl font-bold text-gray-800 text-center mb-10">Sứ mệnh, Tầm nhìn & Giá trị cốt lõi</h2>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
                <div class="value-card text-center p-6 rounded-xl shadow-md">
                    <i class="fas fa-rocket text-5xl text-red-600 mb-4"></i>
                    <h3 class="text-xl font-bold text-gray-800 mb-2">Sứ mệnh</h3>
                    <p class="text-gray-600 text-sm">Mang công nghệ tiên tiến nhất đến gần hơn với mọi người Việt, nâng tầm cuộc sống.</p>
                </div>
                <div class="value-card text-center p-6 rounded-xl shadow-md">
                    <i class="fas fa-eye text-5xl text-blue-600 mb-4"></i>
                    <h3 class="text-xl font-bold text-gray-800 mb-2">Tầm nhìn</h3>
                    <p class="text-gray-600 text-sm">Trở thành chuỗi bán lẻ công nghệ được yêu thích và tin cậy nhất Việt Nam.</p>
                </div>
                <div class="value-card text-center p-6 rounded-xl shadow-md">
                    <i class="fas fa-gem text-5xl text-green-600 mb-4"></i>
                    <h3 class="text-xl font-bold text-gray-800 mb-2">Giá trị cốt lõi</h3>
                    <ul class="list-disc list-inside text-gray-600 text-sm mt-3 space-y-1">
                        <li>Khách hàng là trọng tâm</li>
                        <li>Chính trực & Minh bạch</li>
                        <li>Đổi mới không ngừng</li>
                        <li>Tôn trọng & Hợp tác</li>
                    </ul>
                </div>
            </div>
        </section>

        <section class="bg-white p-8 rounded-xl shadow-lg mb-12">
            <h2 class="text-3xl font-bold text-gray-800 text-center mb-10">Đội ngũ của chúng tôi</h2>
            <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-6">
                <div class="team-member-card text-center p-6 rounded-xl shadow-md bg-gray-50">
                    <img src="https://placehold.co/120x120/B0B0B0/333333?text=CEO" alt="CEO HoangHaMobile" class="w-28 h-28 object-cover rounded-full mx-auto mb-4 border-4 border-red-500">
                    <h3 class="text-xl font-bold text-gray-800">Ông Nguyễn Văn Giám Đốc</h3>
                    <p class="text-red-600 font-semibold text-sm">CEO & Founder</p>
                    <p class="text-gray-600 text-sm mt-2">Với hơn 15 năm kinh nghiệm trong ngành công nghệ.</p>
                </div>
                <div class="team-member-card text-center p-6 rounded-xl shadow-md bg-gray-50">
                    <img src="https://placehold.co/120x120/B0B0B0/333333?text=CTO" alt="CTO HoangHaMobile" class="w-28 h-28 object-cover rounded-full mx-auto mb-4 border-4 border-blue-500">
                    <h3 class="text-xl font-bold text-gray-800">Bà Lê Thị Trưởng Phòng</h3>
                    <p class="text-blue-600 font-semibold text-sm">CTO</p>
                    <p class="text-gray-600 text-sm mt-2">Dẫn dắt các dự án công nghệ và đổi mới sản phẩm.</p>
                </div>
                <div class="team-member-card text-center p-6 rounded-xl shadow-md bg-gray-50">
                    <img src="https://placehold.co/120x120/B0B0B0/333333?text=Sales" alt="Sales Manager" class="w-28 h-28 object-cover rounded-full mx-auto mb-4 border-4 border-green-500">
                    <h3 class="text-xl font-bold text-gray-800">Anh Trần Văn Quản Lý</h3>
                    <p class="text-green-600 font-semibold text-sm">Trưởng phòng Kinh doanh</p>
                    <p class="text-gray-600 text-sm mt-2">Chịu trách nhiệm phát triển thị trường và doanh số.</p>
                </div>
                <div class="team-member-card text-center p-6 rounded-xl shadow-md bg-gray-50">
                    <img src="https://placehold.co/120x120/B0B0B0/333333?text=HR" alt="HR Manager" class="w-28 h-28 object-cover rounded-full mx-auto mb-4 border-4 border-purple-500">
                    <h3 class="text-xl font-bold text-gray-800">Chị Hoàng Thị Nhân Sự</h3>
                    <p class="text-purple-600 font-semibold text-sm">Trưởng phòng Nhân sự</p>
                    <p class="text-gray-600 text-sm mt-2">Xây dựng môi trường làm việc lý tưởng cho nhân viên.</p>
                </div>
            </div>
        </section>

        <section class="text-center bg-red-600 text-white p-10 rounded-xl shadow-lg mt-12">
            <h2 class="text-3xl font-bold mb-4">Bạn đã sẵn sàng khám phá thế giới công nghệ cùng chúng tôi?</h2>
            <p class="text-lg mb-6">HoangHaMobile luôn chào đón bạn trải nghiệm những sản phẩm và dịch vụ tốt nhất.</p>
            <a href="#" class="inline-block bg-white text-red-600 py-3 px-8 rounded-full font-bold text-lg hover:bg-gray-100 transition-all duration-300 transform hover:scale-105 cta-button">
                <i class="fas fa-shopping-bag mr-2"></i> Mua sắm ngay
            </a>
            <a href="#" class="inline-block bg-transparent border-2 border-white text-white py-3 px-8 rounded-full font-bold text-lg hover:bg-white hover:text-red-600 transition-all duration-300 transform hover:scale-105 cta-button ml-4 mt-4 sm:mt-0">
                <i class="fas fa-headset mr-2"></i> Liên hệ hỗ trợ
            </a>
        </section>
    </main>
@endsection
@push('scripts')
  <script src="{{ asset('users/assets/js/about.js') }}"></script>
@endpush
