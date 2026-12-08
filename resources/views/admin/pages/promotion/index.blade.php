@extends('admin.layouts.dashboard')
@section('title', 'Quản lý khuyến mãi')
@section('content')
<div class="row">
  <div class="col-12">
    <div class="card">
      <div class="card-body">
        <a href="{{ route('admin.promotion.create') }}" class="btn btn-gradient-primary px-4 btn-rounded float-right mt-0 mb-3">
          + Tạo khuyến mãi
        </a>
        <h4 class="header-title mt-0">Danh sách chương trình khuyến mãi</h4>

        <div class="table-responsive mt-3">
          <table class="table table-hover">
            <thead>
              <tr>
                <th>#</th>
                <th>Tên</th>
                <th>Loại</th>
                <th>Giảm</th>
                <th>Bắt đầu</th>
                <th>Kết thúc</th>
                <th>Trạng thái</th>
                <th>Thao tác</th>
              </tr>
            </thead>
            <tbody>
              @forelse($promotions as $promo)
              <tr>
                <td>{{ $promo->id }}</td>
                <td>{{ $promo->name }}</td>
                <td>
                  @if($promo->type === 'flash_sale') <span class="badge badge-warning">Flash Sale</span>
                  @elseif($promo->type === 'percent') Phần trăm
                  @else Cố định @endif
                </td>
                <td>
                  @if($promo->type === 'percent') {{ $promo->discount_value }}%
                  @else {{ number_format($promo->discount_value, 0, ',', '.') }}₫ @endif
                </td>
                <td>{{ $promo->starts_at->format('d/m/Y H:i') }}</td>
                <td>{{ $promo->ends_at->format('d/m/Y H:i') }}</td>
                <td>
                  <span class="badge badge-{{ $promo->isActive() ? 'success' : 'secondary' }}">
                    {{ $promo->isActive() ? 'Đang chạy' : 'Không hoạt động' }}
                  </span>
                </td>
                <td>
                  <a href="{{ route('admin.promotion.edit', $promo->id) }}" class="btn btn-sm btn-info">Sửa</a>
                  <form action="{{ route('admin.promotion.destroy', $promo->id) }}" method="POST" class="d-inline"
                    onsubmit="return confirm('Xóa khuyến mãi này?')">
                    @csrf @method('DELETE')
                    <button class="btn btn-sm btn-danger">Xóa</button>
                  </form>
                </td>
              </tr>
              @empty
              <tr><td colspan="8" class="text-center">Chưa có chương trình khuyến mãi nào.</td></tr>
              @endforelse
            </tbody>
          </table>
        </div>
        {{ $promotions->links() }}
      </div>
    </div>
  </div>
</div>
@endsection
