@extends('users.index')
@push('styles')
  <link rel="stylesheet" href="{{ asset('users/assets/css/policy.css') }}">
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
      <span class="text-gray-700">Chính sách & Điều khoản</span>
      </li>
    </ol>
    </nav>

    <h1 class="text-3xl font-extrabold text-gray-900 mb-6 text-center">Chính sách & Điều khoản của HoangHaMobile</h1>

    <div class="bg-white p-8 rounded-xl shadow-2xl">
    <div class="flex flex-wrap justify-center border-b border-gray-200 mb-8">
      <button id="privacyTab" class="policy-tab-button py-3 px-6 text-lg active" data-policy="privacy">Chính sách bảo
      mật</button>
      <button id="returnTab" class="policy-tab-button py-3 px-6 text-lg" data-policy="return">Chính sách đổi
      trả</button>
      <button id="warrantyTab" class="policy-tab-button py-3 px-6 text-lg" data-policy="warranty">Chính sách bảo
      hành</button>
      <button id="termsTab" class="policy-tab-button py-3 px-6 text-lg" data-policy="terms">Điều khoản sử dụng</button>
    </div>

    <div id="policy-content-container">
      <div id="privacy"
      class="policy-content-section prose max-w-none text-gray-700 text-lg leading-relaxed mb-8 p-4 bg-gray-50 rounded-lg shadow-inner">
      <h2 class="text-2xl font-bold text-gray-800 mb-4">Chính sách bảo mật thông tin cá nhân</h2>
      <p>HoangHaMobile cam kết bảo mật tuyệt đối thông tin cá nhân của Quý khách hàng. Mọi thông tin thu thập được chỉ
        nhằm mục đích nâng cao chất lượng dịch vụ và trải nghiệm mua sắm.</p>
      <h3 class="text-xl font-semibold text-gray-800 mt-6 mb-3">1. Thu thập thông tin</h3>
      <p>Chúng tôi thu thập thông tin khi Quý khách đăng ký tài khoản, đặt hàng, đăng ký nhận bản tin hoặc tham gia
        các chương trình khuyến mãi. Thông tin bao gồm: Họ tên, địa chỉ email, số điện thoại, địa chỉ giao hàng.</p>
      <h3 class="text-xl font-semibold text-gray-800 mt-6 mb-3">2. Sử dụng thông tin</h3>
      <p>Thông tin của Quý khách được sử dụng để:</p>
      <ul class="list-disc list-inside ml-4 space-y-1">
        <li>Xử lý đơn hàng và cung cấp dịch vụ.</li>
        <li>Gửi thông báo về sản phẩm, dịch vụ và chương trình khuyến mãi.</li>
        <li>Nâng cao trải nghiệm người dùng trên website.</li>
        <li>Giải quyết các vấn đề phát sinh liên quan đến đơn hàng.</li>
      </ul>
      <h3 class="text-xl font-semibold text-gray-800 mt-6 mb-3">3. Chia sẻ thông tin</h3>
      <p>Chúng tôi cam kết không bán, trao đổi hay tiết lộ thông tin cá nhân của Quý khách cho bên thứ ba, trừ các
        trường hợp sau:</p>
      <ul class="list-disc list-inside ml-4 space-y-1">
        <li>Theo yêu cầu của cơ quan pháp luật.</li>
        <li>Để thực hiện việc giao hàng (cho đối tác vận chuyển).</li>
        <li>Với sự đồng ý rõ ràng của Quý khách.</li>
      </ul>
      <h3 class="text-xl font-semibold text-gray-800 mt-6 mb-3">4. Bảo mật thông tin</h3>
      <p>Chúng tôi áp dụng các biện pháp bảo mật kỹ thuật và tổ chức phù hợp để bảo vệ thông tin cá nhân của Quý khách
        khỏi sự truy cập, sử dụng hoặc tiết lộ trái phép.</p>
      </div>

      <div id="return"
      class="policy-content-section prose max-w-none text-gray-700 text-lg leading-relaxed mb-8 p-4 bg-gray-50 rounded-lg shadow-inner hidden">
      <h2 class="text-2xl font-bold text-gray-800 mb-4">Chính sách đổi trả sản phẩm</h2>
      <p>HoangHaMobile áp dụng chính sách đổi trả linh hoạt nhằm đảm bảo quyền lợi tối đa cho Quý khách hàng.</p>
      <h3 class="text-xl font-semibold text-gray-800 mt-6 mb-3">1. Điều kiện đổi trả</h3>
      <ul class="list-disc list-inside ml-4 space-y-1">
        <li>Sản phẩm còn nguyên vẹn tem, mác, hộp, phụ kiện đi kèm.</li>
        <li>Không có dấu hiệu va đập, trầy xước, vào nước hoặc các tác động vật lý khác.</li>
        <li>Thời gian đổi trả: Trong vòng 7 ngày kể từ ngày nhận hàng (đối với lỗi nhà sản xuất), 30 ngày (đối với sản
        phẩm có cam kết đổi trả riêng).</li>
        <li>Có hóa đơn mua hàng hoặc phiếu bảo hành hợp lệ.</li>
      </ul>
      <h3 class="text-xl font-semibold text-gray-800 mt-6 mb-3">2. Các trường hợp không áp dụng đổi trả</h3>
      <ul class="list-disc list-inside ml-4 space-y-1">
        <li>Sản phẩm đã hết thời hạn đổi trả.</li>
        <li>Sản phẩm bị lỗi do người sử dụng.</li>
        <li>Sản phẩm không phải do HoangHaMobile bán ra.</li>
      </ul>
      <h3 class="text-xl font-semibold text-gray-800 mt-6 mb-3">3. Quy trình đổi trả</h3>
      <p>Quý khách vui lòng liên hệ bộ phận chăm sóc khách hàng để được hướng dẫn chi tiết về quy trình đổi trả.</p>
      </div>

      <div id="warranty"
      class="policy-content-section prose max-w-none text-gray-700 text-lg leading-relaxed mb-8 p-4 bg-gray-50 rounded-lg shadow-inner hidden">
      <h2 class="text-2xl font-bold text-gray-800 mb-4">Chính sách bảo hành sản phẩm</h2>
      <p>Tất cả sản phẩm bán ra tại HoangHaMobile đều được bảo hành chính hãng theo quy định của nhà sản xuất.</p>
      <h3 class="text-xl font-semibold text-gray-800 mt-6 mb-3">1. Thời gian bảo hành</h3>
      <p>Thời gian bảo hành tùy thuộc vào từng loại sản phẩm và quy định của nhà sản xuất (thường từ 12 đến 24 tháng).
      </p>
      <h3 class="text-xl font-semibold text-gray-800 mt-6 mb-3">2. Điều kiện bảo hành</h3>
      <ul class="list-disc list-inside ml-4 space-y-1">
        <li>Sản phẩm còn trong thời gian bảo hành.</li>
        <li>Lỗi do nhà sản xuất.</li>
        <li>Sản phẩm không bị hư hỏng vật lý, không có dấu hiệu sửa chữa từ bên thứ ba.</li>
        <li>Có phiếu bảo hành hoặc hóa đơn mua hàng hợp lệ.</li>
      </ul>
      <h3 class="text-xl font-semibold text-gray-800 mt-6 mb-3">3. Địa điểm bảo hành</h3>
      <p>Quý khách có thể mang sản phẩm đến các trung tâm bảo hành ủy quyền của hãng hoặc liên hệ HoangHaMobile để
        được hỗ trợ.</p>
      </div>

      <div id="terms"
      class="policy-content-section prose max-w-none text-gray-700 text-lg leading-relaxed mb-8 p-4 bg-gray-50 rounded-lg shadow-inner hidden">
      <h2 class="text-2xl font-bold text-gray-800 mb-4">Điều khoản sử dụng website</h2>
      <p>Chào mừng Quý khách đến với website của HoangHaMobile. Vui lòng đọc kỹ các điều khoản sử dụng dưới đây trước
        khi truy cập và sử dụng website của chúng tôi.</p>
      <h3 class="text-xl font-semibold text-gray-800 mt-6 mb-3">1. Chấp thuận điều khoản</h3>
      <p>Bằng việc truy cập và sử dụng website này, Quý khách đồng ý với các điều khoản và điều kiện được nêu ra. Nếu
        không đồng ý, vui lòng không sử dụng website.</p>
      <h3 class="text-xl font-semibold text-gray-800 mt-6 mb-3">2. Quyền sở hữu trí tuệ</h3>
      <p>Tất cả nội dung trên website, bao gồm văn bản, hình ảnh, logo, thiết kế, đều thuộc sở hữu của HoangHaMobile
        hoặc các đối tác của chúng tôi và được bảo vệ bởi luật sở hữu trí tuệ.</p>
      <h3 class="text-xl font-semibold text-gray-800 mt-6 mb-3">3. Hành vi bị cấm</h3>
      <p>Quý khách không được thực hiện các hành vi sau:</p>
      <ul class="list-disc list-inside ml-4 space-y-1">
        <li>Sử dụng website cho mục đích bất hợp pháp.</li>
        <li>Xâm nhập, phá hoại hệ thống hoặc dữ liệu của website.</li>
        <li>Đăng tải nội dung vi phạm pháp luật, đạo đức hoặc quyền của bên thứ ba.</li>
      </ul>
      <h3 class="text-xl font-semibold text-gray-800 mt-6 mb-3">4. Miễn trừ trách nhiệm</h3>
      <p>HoangHaMobile không chịu trách nhiệm đối với bất kỳ thiệt hại nào phát sinh từ việc sử dụng hoặc không thể sử
        dụng website, trừ khi có quy định khác của pháp luật.</p>
      </div>
    </div>
    </div>
  </main>
@endsection
@push('scripts')
  <script src="{{ asset('users/assets/js/policy.js') }}"></script>
@endpush
