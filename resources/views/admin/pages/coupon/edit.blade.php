@extends('admin.layouts.dashboard')
@section('title', 'Sửa mã giảm giá')
@section('content')
<div class="row justify-content-center">
  <div class="col-lg-8">
    <div class="card">
      <div class="card-body">
        <h4 class="header-title mt-0 mb-4">Sửa mã giảm giá: {{ $coupon->code }}</h4>

        <form action="{{ route('admin.coupon.update', $coupon->id) }}" method="POST">
          @csrf @method('PUT')
          @include('admin.pages.coupon._form', ['coupon' => $coupon])
          <div class="mt-4">
            <button type="submit" class="btn btn-gradient-primary px-5">Cập nhật</button>
            <a href="{{ route('admin.coupon.index') }}" class="btn btn-secondary ml-2">Hủy</a>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>
@endsection
