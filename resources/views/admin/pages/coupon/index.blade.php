@extends('admin.layouts.dashboard')
@section('title', 'Quản lý mã giảm giá')
@section('content')
<div class="row">
  <div class="col-12">
    <div class="card">
      <div class="card-body">
        <a href="{{ route('admin.coupon.create') }}" class="btn btn-gradient-primary px-4 btn-rounded float-right mt-0 mb-3">
          + Tạo mã giảm giá
        </a>
        <h4 class="header-title mt-0">Danh sách mã giảm giá</h4>

        <div class="table-responsive mt-3">
          <table class="table table-hover">
            <thead>
              <tr>
                <th>#</th>
                <th>Mã</th>
                <th>Loại</th>
                <th>Giá trị</th>
                <th>Đã dùng</th>
                <th>Phạm vi</th>
                <th>Hết hạn</th>
                <th>Trạng thái</th>
                <th>Thao tác</th>
              </tr>
            </thead>
            <tbody>
              @forelse($coupons as $coupon)
              <tr>
                <td>{{ $coupon->id }}</td>
                <td><strong>{{ $coupon->code }}</strong></td>
                <td>
                  @if($coupon->type?->value === 'percent') <span class="badge badge-info">%</span>
                  @elseif($coupon->type?->value === 'fixed') <span class="badge badge-primary">₫</span>
                  @else <span class="badge badge-success">🚚 Free ship</span> @endif
                </td>
                <td>
                  @if($coupon->type?->value === 'percent') {{ $coupon->value }}%
                  @elseif($coupon->type?->value === 'fixed') {{ number_format($coupon->value, 0, ',', '.') }}₫
                  @else Miễn phí ship @endif
                </td>
                <td>{{ $coupon->used_count }} / {{ $coupon->usage_limit ?? '∞' }}</td>
                <td>
                  @if(!empty($coupon->product_ids))
                    <span class="badge badge-warning" title="Áp dụng cho {{ count($coupon->product_ids) }} sản phẩm">
                      {{ count($coupon->product_ids) }} SP
                    </span>
                  @endif
                  @if(!empty($coupon->category_ids))
                    <span class="badge badge-secondary" title="Áp dụng cho {{ count($coupon->category_ids) }} danh mục">
                      {{ count($coupon->category_ids) }} DM
                    </span>
                  @endif
                  @if(!empty($coupon->user_ids))
                    <span class="badge badge-dark" title="Áp dụng cho {{ count($coupon->user_ids) }} user">
                      {{ count($coupon->user_ids) }} User
                    </span>
                  @endif
                  @if($coupon->user_role)
                    <span class="badge badge-info">Role: {{ $coupon->user_role }}</span>
                  @endif
                  @if(empty($coupon->product_ids) && empty($coupon->category_ids) && empty($coupon->user_ids) && !$coupon->user_role)
                    <span class="text-muted">Tất cả</span>
                  @endif
                </td>
                <td>{{ $coupon->expires_at ? $coupon->expires_at->format('d/m/Y') : 'Không giới hạn' }}</td>
                <td>
                  <span class="badge badge-{{ $coupon->isValid() ? 'success' : 'danger' }}">
                    {{ $coupon->isValid() ? 'Hoạt động' : 'Hết hạn' }}
                  </span>
                </td>
                <td>
                  <a href="{{ route('admin.coupon.edit', $coupon->id) }}" class="btn btn-sm btn-info">Sửa</a>
                  <form action="{{ route('admin.coupon.destroy', $coupon->id) }}" method="POST" class="d-inline"
                    onsubmit="return confirm('Xóa mã này?')">
                    @csrf @method('DELETE')
                    <button class="btn btn-sm btn-danger">Xóa</button>
                  </form>
                </td>
              </tr>
              @empty
              <tr><td colspan="9" class="text-center">Chưa có mã giảm giá nào.</td></tr>
              @endforelse
            </tbody>
          </table>
        </div>
        {{ $coupons->links() }}
      </div>
    </div>
  </div>
</div>
@endsection
