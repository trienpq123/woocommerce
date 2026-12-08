@extends('admin.layouts.dashboard')
@section('title', 'Tạo khuyến mãi')
@section('content')
<div class="row justify-content-center">
  <div class="col-lg-10">
    <div class="card">
      <div class="card-body">
        <h4 class="header-title mt-0 mb-4">Tạo chương trình khuyến mãi mới</h4>
        <form action="{{ route('admin.promotion.store') }}" method="POST">
          @csrf
          @include('admin.pages.promotion._form')
          <div class="mt-4">
            <button type="submit" class="btn btn-gradient-primary px-5">Lưu</button>
            <a href="{{ route('admin.promotion.index') }}" class="btn btn-secondary ml-2">Hủy</a>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>
@endsection
