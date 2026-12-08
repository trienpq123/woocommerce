@extends('users.index')
@section('content')
<main class="storefront-main container mx-auto px-4 py-8">
  <h1 class="text-2xl font-bold text-gray-900 mb-6">Địa chỉ giao hàng của tôi</h1>

  @if(session('success'))
    <div class="bg-green-100 text-green-700 p-3 rounded mb-4">{{ session('success') }}</div>
  @endif
  @if(session('error'))
    <div class="bg-red-100 text-red-700 p-3 rounded mb-4">{{ session('error') }}</div>
  @endif

  <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
    {{-- Add new address --}}
    <div class="bg-white p-6 rounded-xl shadow-lg">
      <h2 class="text-lg font-bold mb-4">Thêm địa chỉ mới</h2>
      <form action="{{ route('address.store') }}" method="POST" class="space-y-4">
        @csrf
        <div class="grid grid-cols-2 gap-4">
          <div>
            <label class="block text-sm font-semibold mb-1">Họ tên <span class="text-red-500">*</span></label>
            <input type="text" name="full_name" class="w-full p-2 border rounded-lg" value="{{ old('full_name') }}" required>
            @error('full_name')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
          </div>
          <div>
            <label class="block text-sm font-semibold mb-1">Số điện thoại <span class="text-red-500">*</span></label>
            <input type="text" name="phone" class="w-full p-2 border rounded-lg" value="{{ old('phone') }}" required>
            @error('phone')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
          </div>
        </div>

        <div class="grid grid-cols-3 gap-3">
          <div>
            <label class="block text-sm font-semibold mb-1">Tỉnh/Thành <span class="text-red-500">*</span></label>
            <select id="addr-province" name="province_code" class="w-full p-2 border rounded-lg" required>
              <option value="">Chọn...</option>
            </select>
            <input type="hidden" name="province_name" id="addr-province-name">
          </div>
          <div>
            <label class="block text-sm font-semibold mb-1">Quận/Huyện <span class="text-red-500">*</span></label>
            <select id="addr-district" name="district_code" class="w-full p-2 border rounded-lg" disabled required>
              <option value="">Chọn...</option>
            </select>
            <input type="hidden" name="district_name" id="addr-district-name">
          </div>
          <div>
            <label class="block text-sm font-semibold mb-1">Phường/Xã</label>
            <select id="addr-ward" name="ward_code" class="w-full p-2 border rounded-lg" disabled>
              <option value="">Chọn...</option>
            </select>
            <input type="hidden" name="ward_name" id="addr-ward-name">
          </div>
        </div>

        <div>
          <label class="block text-sm font-semibold mb-1">Số nhà, tên đường <span class="text-red-500">*</span></label>
          <input type="text" name="address_detail" class="w-full p-2 border rounded-lg" value="{{ old('address_detail') }}" required>
          @error('address_detail')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
        </div>

        <div class="flex items-center gap-2">
          <input type="checkbox" name="is_default" id="is_default" value="1" class="rounded">
          <label for="is_default" class="text-sm">Đặt làm địa chỉ mặc định</label>
        </div>

        <button type="submit" class="w-full bg-red-600 text-white py-2 rounded-lg font-semibold hover:bg-red-700">
          Lưu địa chỉ
        </button>
      </form>
    </div>

    {{-- Saved addresses --}}
    <div class="space-y-4">
      @forelse($addresses as $address)
        <div class="bg-white p-4 rounded-xl shadow-md border {{ $address->is_default ? 'border-red-400' : 'border-gray-200' }}">
          <div class="flex justify-between items-start">
            <div>
              <p class="font-bold text-gray-800">{{ $address->full_name }}
                @if($address->is_default)
                  <span class="ml-2 text-xs bg-red-100 text-red-600 px-2 py-0.5 rounded-full">Mặc định</span>
                @endif
              </p>
              <p class="text-gray-600 text-sm">{{ $address->phone }}</p>
              <p class="text-gray-600 text-sm">{{ $address->full_address }}</p>
            </div>
            <div class="flex flex-col gap-2 ml-4 text-right">
              @if(!$address->is_default)
                <form action="{{ route('address.default', $address->id) }}" method="POST">
                  @csrf @method('PATCH')
                  <button class="text-xs text-blue-600 hover:underline">Đặt mặc định</button>
                </form>
              @endif
              <form action="{{ route('address.destroy', $address->id) }}" method="POST"
                onsubmit="return confirm('Xóa địa chỉ này?')">
                @csrf @method('DELETE')
                <button class="text-xs text-red-600 hover:underline">Xóa</button>
              </form>
            </div>
          </div>
        </div>
      @empty
        <div class="bg-white p-6 rounded-xl shadow-md text-center text-gray-500">
          Chưa có địa chỉ nào. Thêm địa chỉ đầu tiên của bạn.
        </div>
      @endforelse
    </div>
  </div>
</main>
@endsection

@push('scripts')
<script>
const pSel = document.getElementById('addr-province');
const dSel = document.getElementById('addr-district');
const wSel = document.getElementById('addr-ward');

fetch('{{ route('ajax.provinces') }}').then(r => r.json()).then(data => {
    data.forEach(p => pSel.add(new Option(p.name, p.code)));
});

pSel.addEventListener('change', function() {
    document.getElementById('addr-province-name').value = this.options[this.selectedIndex].text;
    dSel.innerHTML = '<option value="">Chọn...</option>';
    wSel.innerHTML = '<option value="">Chọn...</option>';
    dSel.disabled = true; wSel.disabled = true;
    if (!this.value) return;
    fetch(`{{ url('admin/ajax/districts') }}/${this.value}`).then(r => r.json()).then(data => {
        data.forEach(d => dSel.add(new Option(d.name, d.code)));
        dSel.disabled = false;
    });
});

dSel.addEventListener('change', function() {
    document.getElementById('addr-district-name').value = this.options[this.selectedIndex].text;
    wSel.innerHTML = '<option value="">Chọn...</option>';
    wSel.disabled = true;
    if (!this.value) return;
    fetch(`{{ url('admin/ajax/wards') }}/${this.value}`).then(r => r.json()).then(data => {
        data.forEach(w => wSel.add(new Option(w.name, w.code)));
        wSel.disabled = false;
    });
});

wSel.addEventListener('change', function() {
    document.getElementById('addr-ward-name').value = this.options[this.selectedIndex].text;
});
</script>
@endpush
