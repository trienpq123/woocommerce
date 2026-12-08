@extends('admin.layouts.dashboard')
@section('title', __('admin.topic.title'))
@section('content')
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-body">
                    <x-link href="{{ route('admin.topic.create') }}"
                        class="btn btn-gradient-primary px-4 btn-rounded float-right mt-0 mb-3"
                        value="{{__('admin.button.create')}}" />
                    <!-- import -->
                    <x-link href=""
                        class="btn btn-gradient-primary px-4 btn-rounded float-right mt-0 mb-3"
                        value="{{__('admin.button.import')}}" />
                    <h4 class="header-title mt-0">{{ __('admin.topic.index.title') }}</h4>

                    <!-- Search Filter -->
                    <x-search-filter placeholder="{{ __('admin.search_topics') }}"
                        value="{{ request()->input('s', '') }}" />

                    <x-table :rows="$topics" :columns="$columns" />
                </div>
            </div>
        </div>
    </div>
@endsection

@push('styles')

@endpush