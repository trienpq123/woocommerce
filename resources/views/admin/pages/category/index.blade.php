@extends('admin.layouts.dashboard')
@section('title', __('admin.users.title'))
@section('content')
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-body">
                    <x-link href="{{ route('admin.category.create') }}"
                        class="btn btn-gradient-primary px-4 btn-rounded float-right mt-0 mb-3"
                        value="{{__('admin.button.create')}}" />
                    <h4 class="header-title mt-0">{{ __('admin.users.index.title') }}</h4>

                    <!-- Search Filter -->
                    <x-search-filter placeholder="{{ __('admin.search_categories') }}"
                        value="{{ request()->input('s', '') }}" />

                    <x-table :rows="$categories" :columns="$columns" />
                </div>
            </div>
        </div>
    </div>
@endsection

@push('styles')

@endpush