@extends('admin.layouts.dashboard')
@section('title', 'Quản lý đánh giá')
@section('content')
<div class="row">
  <div class="col-12">
    <div class="card">
      <div class="card-body">
        <h4 class="header-title mt-0">Danh sách đánh giá sản phẩm</h4>

        <div class="mb-3">
          <a href="{{ request()->fullUrlWithQuery(['status' => '']) }}" class="btn btn-sm {{ !request('status') ? 'btn-primary' : 'btn-outline-secondary' }}">Tất cả</a>
          <a href="{{ request()->fullUrlWithQuery(['status' => 'pending']) }}" class="btn btn-sm {{ request('status') === 'pending' ? 'btn-warning' : 'btn-outline-secondary' }}">Chờ duyệt</a>
          <a href="{{ request()->fullUrlWithQuery(['status' => 'approved']) }}" class="btn btn-sm {{ request('status') === 'approved' ? 'btn-success' : 'btn-outline-secondary' }}">Đã duyệt</a>
        </div>

        <div class="table-responsive">
          <table class="table table-hover">
            <thead>
              <tr>
                <th>#</th>
                <th>Sản phẩm</th>
                <th>Người dùng</th>
                <th>Đánh giá</th>
                <th>Nội dung</th>
                <th>Xác nhận mua</th>
                <th>Trạng thái</th>
                <th>Thao tác</th>
              </tr>
            </thead>
            <tbody>
              @forelse($reviews as $review)
              <tr>
                <td>{{ $review->id }}</td>
                <td>{{ $review->product?->title }}</td>
                <td>{{ $review->user?->name }}</td>
                <td>
                  @for($i = 1; $i <= 5; $i++)
                    <i class="fas fa-star {{ $i <= $review->rating ? 'text-warning' : 'text-muted' }}"></i>
                  @endfor
                </td>
                <td>{{ Str::limit($review->body, 60) }}</td>
                <td>
                  <span class="badge badge-{{ $review->is_verified_purchase ? 'success' : 'secondary' }}">
                    {{ $review->is_verified_purchase ? 'Đã mua' : 'Chưa xác nhận' }}
                  </span>
                </td>
                <td>
                  <form action="{{ route('admin.review.update', $review->id) }}" method="POST" class="d-inline">
                    @csrf @method('PUT')
                    <input type="hidden" name="is_approved" value="{{ $review->is_approved ? 0 : 1 }}">
                    <button class="btn btn-sm btn-{{ $review->is_approved ? 'warning' : 'success' }}">
                      {{ $review->is_approved ? 'Ẩn' : 'Duyệt' }}
                    </button>
                  </form>
                </td>
                <td>
                  <form action="{{ route('admin.review.destroy', $review->id) }}" method="POST" class="d-inline"
                    onsubmit="return confirm('Xóa đánh giá này?')">
                    @csrf @method('DELETE')
                    <button class="btn btn-sm btn-danger">Xóa</button>
                  </form>
                </td>
              </tr>
              @empty
              <tr><td colspan="8" class="text-center">Chưa có đánh giá nào.</td></tr>
              @endforelse
            </tbody>
          </table>
        </div>
        {{ $reviews->links() }}
      </div>
    </div>
  </div>
</div>
@endsection
