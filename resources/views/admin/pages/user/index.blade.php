@extends('admin.layouts.dashboard')
@section('title', __('admin.users.title'))
@section('content')
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-body">
                    <x-link href="{{ route('admin.user.create') }}"
                        class="btn btn-gradient-primary px-4 btn-rounded float-right mt-0 mb-3" value="+ Add New" />
                    <h4 class="header-title mt-0">{{ __('admin.users.index.title') }}</h4>

                    <!-- Search Filter -->
                    <x-search-filter placeholder="{{ __('admin.search_users') }}" value="{{ request()->input('s', '') }}" />

                    <x-table :rows="$users" :columns="$columns" />
                </div>
            </div>
        </div>
    </div>
@endsection

@push('styles')

@endpush