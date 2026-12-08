@extends('admin.layouts.dashboard')
@section('title', 'Sửa khuyến mãi')
@section('content')
<div class="row justify-content-center">
  <div class="col-lg-10">
    <div class="card">
      <div class="card-body">
        <h4 class="header-title mt-0 mb-4">Sửa: {{ $promotion->name }}</h4>
        <form action="{{ route('admin.promotion.update', $promotion->id) }}" method="POST">
          @csrf @method('PUT')
          @include('admin.pages.promotion._form', ['promotion' => $promotion])
          <div class="mt-4">
            <button type="submit" class="btn btn-gradient-primary px-5">Cập nhật</button>
            <a href="{{ route('admin.promotion.index') }}" class="btn btn-secondary ml-2">Hủy</a>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>
@endsection
