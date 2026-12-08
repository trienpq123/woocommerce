@extends('admin.layouts.dashboard')
@section('title', __('admin.orders.title'))
@section('content')
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-body">
                    <x-link href="{{ route('admin.orders.create') }}"
                        class="btn btn-gradient-primary px-4 btn-rounded float-right mt-0 mb-3"
                        value="{{__('admin.button.create')}}" />
                    <x-link href="{{ route('admin.exports.orders', request()->query()) }}" class="btn btn-success btn-sm"
                        value="{{ ' 📥 Export Excel' }}" />
                    <h4 class="header-title mt-0">{{ __('admin.orders.index.title') }}</h4>

                    <!-- Search Filter -->
                    <x-search-filter placeholder="{{ __('admin.search_orders') }}"
                        value="{{ request()->input('s', '') }}" />

                    <x-table :rows="$orders" :columns="$columns" />
                </div>
            </div>
        </div>
    </div>
@endsection

@push('styles')

@endpush