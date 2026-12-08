@extends('admin.layouts.auth')

@section('title', __('admin.2fa.verify_title'))

@section('content')
<div class="card auth-card shadow-lg">
<div class="auth-page-wrapper pt-5">

    <div class="auth-page-content">
        <div class="container">

            <div class="row justify-content-center">
                <div class="col-md-12 col-lg-12 col-xl-12">
                    <div class="card mt-4 auth-card shadow-lg">
                        <div class="card-body p-4">
                            <div class="text-center mt-2">
                                <h4 class="text-primary mb-3 fw-semibold">{{ __('admin.2fa.verify_title') }}</h4>
                                <p class="text-muted fs-15">{{ __('admin.2fa.verify_description') }}</p>
                            </div>

                            @if ($errors->any())
                                <div class="alert alert-danger alert-border-left alert-dismissible fade show mb-xl-0">
                                    <ul class="mb-0">
                                        @foreach ($errors->all() as $error)
                                            <li>{{ $error }}</li>
                                        @endforeach
                                    </ul>
                                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                                </div>
                            @endif

                            <div class="p-2 mt-4">
                                <form action="{{ route('admin.2fa.verify') }}" method="POST" class="auth-form">
                                    @csrf

                                    <div class="mb-4">
                                        <label for="one_time_password" class="form-label text-muted fw-medium">{{ __('admin.2fa.otp_code') }}</label>
                                        <div class="position-relative auth-pass-inputgroup">
                                            <input type="text" class="form-control pe-5 otp-input" 
                                                id="one_time_password" 
                                                name="one_time_password" 
                                                placeholder="000000" 
                                                required 
                                                autofocus 
                                                maxlength="6" 
                                                pattern="[0-9]{6}">
                                        </div>
                                    </div>

                                    <div class="mt-4">
                                        <button class="btn btn-primary w-100 waves-effect waves-light" type="submit">
                                            <i class="fas fa-shield-alt me-2"></i>{{ __('admin.2fa.verify_button') }}
                                        </button>
                                    </div>
                                </form>

                                <div class="mt-4 text-center">
                                    <p class="mb-0 text-muted">{{ __('admin.2fa.recovery_code_prompt') }}</p>
                                    <a href="{{ route('admin.2fa.recovery') }}" class="fw-semibold text-primary text-decoration-underline link-hover">
                                        <i class="fas fa-key me-1"></i>{{ __('admin.2fa.use_recovery_code') }}
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
</div>


<style>
.auth-one-bg-position {
    position: relative;
    background-image: url("{{ asset('admin/assets/images/auth-bg.jpg') }}");
    background-position: center;
    background-size: cover;
}

.auth-card {
    transition: all 0.3s ease;
}

.auth-card:hover {
    transform: translateY(-5px);
}

.auth-logo-img {
    transition: transform 0.3s ease;
}

.hover-effect:hover .auth-logo-img {
    transform: scale(1.1);
}

.otp-input {
    letter-spacing: 8px;
    font-size: 1.2em;
    text-align: center;
    font-weight: 600;
}

.link-hover {
    transition: all 0.3s ease;
}

.link-hover:hover {
    color: var(--bs-primary-text-emphasis) !important;
    transform: translateX(5px);
}

.btn-primary {
    transition: all 0.3s ease;
}

.btn-primary:hover {
    transform: translateY(-2px);
    box-shadow: 0 5px 15px rgba(var(--bs-primary-rgb), 0.4);
}

.shape-fill {
    fill: rgba(var(--bs-primary-rgb), 0.2);
}
</style>
@endsection

@section('script')
<script src="{{ asset('admin/assets/libs/particles.js/particles.js') }}"></script>
<script src="{{ asset('admin/assets/js/pages/particles.app.js') }}"></script>
@endsection