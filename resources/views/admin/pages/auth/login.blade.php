@extends('admin.layouts.auth')

@section('content')
    <div class="card auth-card shadow-lg">
        <div class="card-body">
            <div class="px-3">
                <div class="auth-logo-box">
                    <a href="" class="logo logo-admin"><img src="{{ asset('admin/assets/images/logo-mvphome.png') }}"
                            height="55" alt="logo" class="auth-logo"></a>
                </div>

                <form class="form-horizontal auth-form my-4"
                    action="{{ route('admin.login', ['locale' => app()->getLocale()]) }}" method="POST" autocomplete="off"
                    role="form">
                    @csrf
                    <div class="form-group">
                        <label for="email">{{(__('admin.email'))}}</label>
                        <div class="input-group mb-3">
                            <span class="auth-form-icon">
                                <i class="dripicons-user"></i>
                            </span>
                            <input type="text" class="form-control" id="email" name="email"
                                placeholder={{__('admin.enter_your_email')}} value="{{ old('email') }}">
                            {{-- inner error --}}

                        </div>
                        @error('email')
                            <div class="text-danger">{{ $message }}</div>
                        @enderror
                    </div><!--end form-group-->

                    <div class="form-group">
                        <label for="userpassword">{{(__('admin.password'))}}</label>
                        <div class="input-group mb-3">
                            <span class="auth-form-icon">
                                <i class="dripicons-lock"></i>
                            </span>
                            <input type="password" class="form-control" id="userpassword" name="password"
                                placeholder="{{__('admin.enter_your_password')}}">
                            {{-- inner error --}}
                        </div>
                        @error('password')
                            <div class="text-danger">{{ $message }}</div>
                        @enderror
                    </div><!--end form-group-->

                    <div class="form-group row mt-4">
                        <div class="col-sm-6">
                            <div class="custom-control custom-switch switch-success">
                                <input type="checkbox" class="custom-control-input" id="customSwitchSuccess">
                                <label class="custom-control-label text-muted"
                                    for="customSwitchSuccess">{{__('admin.remember_me')}}</label>
                            </div>
                        </div><!--end col-->
                        <div class="col-sm-6 text-right">
                            <a href="auth-recover-pw.html" class="text-muted font-13"><i class="dripicons-lock"></i>
                                {{__('admin.forgot_password')}}</a>
                        </div><!--end col-->
                    </div><!--end form-group-->

                    <div class="form-group mb-0 row">
                        <div class="col-12 mt-2">
                            <button class="btn btn-gradient-primary btn-round btn-block waves-effect waves-light"
                                type="submit">{{ __('admin.login') }} <i class="fas fa-sign-in-alt ml-1"></i></button>
                        </div><!--end col-->
                    </div> <!--end form-group-->
                </form><!--end form-->
            </div><!--end /div-->

            <div class="m-3 text-center text-muted">
                {{-- language --}}
                <div class="d-flex justify-content-center">
                    @foreach ($locales as $key => $locale)
                        <a href="{{ route('admin.login', ['locale' => $key]) }}" class="text-muted mx-2">{{ $locale }}</a>
                    @endforeach
                </div>
            </div>
        </div><!--end card-body-->
    </div><!--end card-->
@endsection