@extends('admin.layouts.auth')

@section('auth')
<div class="container-scroller">
    <div class="container-fluid page-body-wrapper full-page-wrapper">
        <div class="row w-100 m-0">
            <div class="content-wrapper full-page-wrapper d-flex align-items-center auth login-bg">
                <div class="card col-lg-4 mx-auto">
                    <div class="card-body px-5 py-5">
                        <h3 class="card-title text-center mb-3">{{__('admin.forgot_password')}}</h3>
                        <form action="{{ route('admin.forgot.store') }}" method="POST">
                            @csrf
                            <div class="form-group">
                                <x-input-label for="email" :value="__('Email')" />
                                <x-text-input id="email" class="form-control p_input text-white" type="email"
                                    name="email" :value="old('email')" autofocus autocomplete="username"
                                    placeholder="Email" />
                                <x-input-error :messages="$errors->get('email')" />
                            </div>
                            <div class="text-center">
                                <x-primary-button class="btn btn-primary btn-block enter-btn">
                                    {{ __('admin.button.submit') }}
                                </x-primary-button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
            <!-- content-wrapper ends -->
        </div>
        <!-- row ends -->
    </div>
    <!-- page-body-wrapper ends -->
</div>
@endsection