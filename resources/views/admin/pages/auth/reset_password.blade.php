@extends('admin.layouts.auth')

@section('auth')
<div class="container-scroller">
    <div class="container-fluid page-body-wrapper full-page-wrapper">
        <div class="row w-100 m-0">
            <div class="content-wrapper full-page-wrapper d-flex align-items-center auth login-bg">
                <div class="card col-lg-4 mx-auto">
                    <div class="card-body px-5 py-5">
                        <h3 class="card-title text-center mb-3">{{__('admin.reset_password')}}</h3>
                        <form action="{{ route('admin.forgot.update', $token) }}" method="POST">
                            @csrf
                            @method('PUT')
                            <div class="form-group">
                                <x-input-label for="password" :value="__('admin.new_password')" />
                                <x-text-input id="password" class="form-control p_input text-white" type="password"
                                    name="password" autofocus autocomplete="password"
                                    placeholder="{{__('admin.enter_new_password')}}" />
                                <x-input-error :messages="$errors->get('password')" />
                            </div>
                            <div class="form-group">
                                <x-input-label for="confirm_password" :value="__('admin.confirm_password')" />
                                <x-text-input id="confirm_password" class="form-control p_input text-white" type="password"
                                    name="confirm_password" autofocus autocomplete="confirm_password"
                                    placeholder="{{__('admin.enter_confirm_password')}}" />
                                <x-input-error :messages="$errors->get('confirm_password')" />
                            </div>
                            <x-text-input type="hidden" name="token" :value="$token" />
                            <x-text-input type="hidden" name="email" :value="$email" />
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