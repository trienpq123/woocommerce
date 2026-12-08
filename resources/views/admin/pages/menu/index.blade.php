@extends('admin.layouts.dashboard')
@section('title', __('admin.menu.title'))
@section('content')
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-body">
                    <x-link
                        href="{{ route('admin.menu-widget.create') }}"
                        class="btn btn-gradient-primary px-4 btn-rounded float-right mt-0 mb-3"
                        value="{{__('admin.button.create')}}"
                    />
                    <h4 class="header-title mt-0">{{ __('admin.menu.index.title') }}</h4>
                    <x-table
                        :rows="$menus"
                        :columns="$columns"
                    />
                </div>
            </div>
        </div>
    </div>
@endsection

@push('styles')

@endpush
