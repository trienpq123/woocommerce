@extends('admin.layouts.dashboard')
@section('title', 'Tạo mã giảm giá')
@section('content')
<div class="row justify-content-center">
  <div class="col-lg-8">
    <div class="card">
      <div class="card-body">
        <h4 class="header-title mt-0 mb-4">Tạo mã giảm giá mới</h4>

        <form action="{{ route('admin.coupon.store') }}" method="POST">
          @csrf
          @include('admin.pages.coupon._form')
          <div class="mt-4">
            <button type="submit" class="btn btn-gradient-primary px-5">Lưu</button>
            <a href="{{ route('admin.coupon.index') }}" class="btn btn-secondary ml-2">Hủy</a>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>
@endsection
