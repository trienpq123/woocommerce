@extends('admin.layouts.auth')

@section('title', __('admin.2fa.recovery_title'))

@section('content')
<div class="auth-page-wrapper pt-5">
    <div class="auth-one-bg-position auth-one-bg" id="auth-particles">
        <div class="bg-overlay"></div>
        <div class="shape">
            <svg xmlns="http://www.w3.org/2000/svg" version="1.1" xmlns:xlink="http://www.w3.org/1999/xlink" viewBox="0 0 1440 120">
                <path d="M 0,36 C 144,53.6 432,123.2 720,124 C 1008,124.8 1296,56.8 1440,40L1440 140L0 140z"></path>
            </svg>
        </div>
    </div>

    <div class="auth-page-content">
        <div class="container">
            <div class="row">
                <div class="col-lg-12">
                    <div class="text-center mt-sm-5 mb-4 text-white-50">
                        <div>
                            <a href="{{ route('admin.dashboard') }}" class="d-inline-block auth-logo">
                                <img src="{{ asset('admin/assets/images/logo-light.png') }}" alt="" height="20">
                            </a>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row justify-content-center">
                <div class="col-md-8 col-lg-6 col-xl-5">
                    <div class="card mt-4">
                        <div class="card-body p-4">
                            <div class="text-center mt-2">
                                <h5 class="text-primary">{{ __('admin.2fa.recovery_title') }}</h5>
                                <p class="text-muted">{{ __('admin.2fa.recovery_description') }}</p>
                            </div>

                            @if ($errors->any())
                                <div class="alert alert-danger">
                                    <ul class="mb-0">
                                        @foreach ($errors->all() as $error)
                                            <li>{{ $error }}</li>
                                        @endforeach
                                    </ul>
                                </div>
                            @endif

                            <div class="p-2 mt-4">
                                <form action="{{ route('admin.2fa.verify-recovery') }}" method="POST">
                                    @csrf

                                    <div class="mb-3">
                                        <label for="recovery_code" class="form-label">{{ __('admin.2fa.recovery_code') }}</label>
                                        <input type="text" class="form-control" id="recovery_code" name="recovery_code" required autofocus>
                                        <small class="text-muted">{{ __('admin.2fa.recovery_code_help') }}</small>
                                    </div>

                                    <div class="mt-4">
                                        <button class="btn btn-success w-100" type="submit">{{ __('admin.2fa.verify_button') }}</button>
                                    </div>
                                </form>

                                <div class="mt-4 text-center">
                                    <p class="mb-0">{{ __('admin.2fa.back_to_otp_prompt') }}</p>
                                    <a href="{{ route('admin.2fa.index') }}" class="fw-semibold text-primary text-decoration-underline">{{ __('admin.2fa.use_authenticator') }}</a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@section('script')
<script src="{{ asset('admin/assets/libs/particles.js/particles.js') }}"></script>
<script src="{{ asset('admin/assets/js/pages/particles.app.js') }}"></script>
@endsection