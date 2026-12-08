@extends('admin.layouts.error')

@section('title', '404 - Không tìm thấy trang')

@section('content')
<div class="flex items-center justify-center min-h-screen bg-white py-12">
    <div class="flex flex-col">
        <div class="flex flex-col items-center">
            <div class="text-indigo-500 font-bold text-7xl">
                404
            </div>

            <div class="font-bold text-3xl xl:text-7xl lg:text-6xl md:text-5xl mt-10">
                Trang này không tồn tại
            </div>

            <div class="text-gray-400 font-medium text-sm md:text-xl lg:text-2xl mt-8">
                Trang bạn đang tìm kiếm không tồn tại hoặc đã bị di chuyển.
            </div>
        </div>

        <div class="flex flex-col mt-16">
            <div class="text-gray-400 font-bold uppercase">
                Quay về
            </div>

            <a href="{{ route('admin.dashboard') }}"
               class="bg-indigo-500 text-white font-bold text-lg hover:bg-indigo-600 p-4 text-center mt-4">
                Trang chủ
            </a>
        </div>
    </div>
</div>
@endsection