@extends('admin.layouts.dashboard')
@section('content')
    <div class="main-panel">
        <div class="content-wrapper">
            <div class="row">
                <div class="col-md-3">
                    <div class="profile-sidebar">
                        <div class="profile-header text-center">
                            <img alt="User profile picture" height="80"
                                src="https://storage.googleapis.com/a1aa/image/mBLjl4S637U0r9AdtQOQ4sTC8FZpD4G8VyezHxDSrJo.jpg"
                                width="80" class="rounded-circle text-center" />
                            <h5 class="mt-2">
                                {{ $admin->name }}
                                @if ($admin->email_verified_at)
                                    <a href="#" class="text-success">
                                        <span class="verified-badge text-small">
                                            <i class="mdi mdi-verified"></i>
                                            ({{(__('admin.profile_verified'))}})
                                        </span>
                                    </a>
                                @else
                                    <a href="#">
                                        <span class="verified-badge text-small text-danger">
                                            <i class="mdi mdi-verified"></i>
                                            ({{(__('admin.profile_not_verified'))}})
                                        </span>
                                    </a>
                                @endif
                            </h5>

                            <p class="text-muted">
                                <i class="fas fa-user"></i>
                                ({{__('admin.role.title')}} {{ $admin->role }})
                            </p>
                        </div>
                    </div>
                </div>
                <div class="col-md-9">
                    <!-- Nav tabs -->
                    <ul class="nav nav-tabs mb-3" id="profileTabs" role="tablist">
                        <li class="nav-item" role="presentation">
                            <button class="nav-link active" id="personal-tab" data-bs-toggle="tab"
                                data-bs-target="#personal" type="button" role="tab" aria-controls="personal"
                                aria-selected="true">
                                <i class="fas fa-user me-2"></i>{{('admin.profile.tab.information')}}
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link" id="social-tab" data-bs-toggle="tab" data-bs-target="#change-password"
                                type="button" role="tab" aria-controls="social" aria-selected="false">
                                <i class="fas fa-share-alt me-2"></i>{{('admin.profile.tab.change_password')}}</button>
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link" id="2fa-tab" data-bs-toggle="tab" data-bs-target="#2fa" type="button"
                                role="tab" aria-controls="2fa" aria-selected="false">
                                <i class="fas fa-ellipsis-h me-2"></i>{{__('admin.profile.tab.2fa')}}
                            </button>
                        </li>
                    </ul>

                    <!-- Tab content -->
                    <div class="tab-content" id="profileTabsContent">
                        <!-- Personal Information Tab -->
                        <div class="tab-pane fade show active" id="personal" role="tabpanel" aria-labelledby="personal-tab">
                            <form action="{{route('admin.profile.update', $admin->uuid)}}" method="post">
                                @csrf
                                @method('PUT')
                                <div class="profile-content mb-4">
                                    <h5>{{__('admin.profile.information.title')}}</h5>
                                    <div class="row">
                                        <div class="col-md-6">
                                            <label class="form-label"
                                                for="firstName">{{__('admin.profile.first_name')}}</label>
                                            <input class="form-control" id="firstName" type="text" name="first_name"
                                                value="{{ old('first_name') ?? $admin->first_name}}" />
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label"
                                                for="lastName">{{__('admin.profile.last_name')}}</label>
                                            <input class="form-control" id="lastName" name="last_name" type="text"
                                                value="{{ old('last_name') ?? $admin->last_name}}" />
                                        </div>
                                    </div>
                                    <div class="mt-3">
                                        <label class="form-label" for="email">{{('admin.profile.email')}}</label>
                                        <input class="form-control" id="email" type="email" name="email"
                                            value="{{old('email') ?? $admin->email}}" />
                                        <span class="verified-badge">
                                            @if ($admin->email_verified_at)
                                                <i class="fas fa-check-circle"></i>
                                                Verified
                                            @else
                                                <i class="fas fa-times-circle"></i>
                                                Not Verified
                                            @endif
                                        </span>
                                    </div>
                                    <div class="mt-3">
                                        <label class="form-label" for="phone">{{__('admin.profile.phone')}}</label>
                                        <input class="form-control" id="phone" type="text" name="phone"
                                            value="{{old('phone') ?? $admin->phone}}" />
                                    </div>
                                    <div class="mt-3">
                                        <label class="form-label" for="address">{{__('admin.profile.address')}}</label>
                                        <input class="form-control" id="address" type="text" name="address"
                                            value="{{old('address') ?? $admin->address}}" />
                                    </div>
                                </div>
                                <div class="form-group">
                                    <button class="btn btn-primary" type="submit">
                                        <i class="fas fa-save"></i>
                                        {{__('admin.button.save')}}
                                    </button>
                                </div>
                            </form>
                        </div>

                        <!-- Social Media Tab -->
                        <div class="tab-pane fade" id="change-password" role="tabpanel">
                            <div class="profile-content mb-4">
                                <h5>{{__('admin.profile.change_password')}}</h5>
                                <form action="{{route('admin.profile.change-password', $admin->uuid)}}" method="post">
                                    @csrf
                                    @method('PUT')
                                    <div class="mb-3">
                                        <label class="form-label"
                                            for="currentPassword">{{__('admin.profile.current_password')}}</label>
                                        <input class="form-control" id="currentPassword" type="password"
                                            name="current_password" />
                                        @if ($errors->has('current_password'))
                                            <span class="text-danger">{{ $errors->first('current_password') }}</span>
                                        @endif
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label" for="password">{{__('admin.profile.password')}}</label>
                                        <input class="form-control" id="password" type="password" name="password" />
                                        @if ($errors->has('password'))
                                            <span class="text-danger">{{ $errors->first('password') }}</span>
                                        @endif
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label"
                                            for="password_confirm">{{__('admin.profile.password_confirmation')}}</label>
                                        <input class="form-control" id="password_confirm" type="password"
                                            name="password_confirmation" />
                                        @if ($errors->has('password_confirmation'))
                                            <span class="text-danger">{{ $errors->first('current_password') }}</span>
                                        @endif
                                    </div>
                                    <div class="form-group">
                                        <button class="btn btn-primary" type="submit">
                                            <i class="fas fa-save"></i>
                                            {{__('admin.button.save')}}
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>

                        <!-- Other Tab -->
                        <div class="tab-pane fade" id="2fa" role="tabpanel" aria-labelledby="2fa-tab">
                            <div class="profile-content">
                                <h5>{{__('admin.profile.2fa')}}</h5>
                                @if ($admin->google2fa_secret)
                                                                <div class="alert alert-success">
                                                                    {{__('admin.profile.2fa_enabled')}}
                                                                </div>
                                                                <div class="card">
                                                                    <div class="card-header">
                                                                        <h4 class="card-title mb-0">admin.2fa.setup_instructions</h4>
                                                                    </div>
                                                                    <div class="card-body">
                                                                        <div class="alert alert-info">
                                                                            <p>admin.2fa.setup_step1</p>
                                                                            <p>admin.2fa.setup_step2</p>
                                                                            <p>admin.2fa.setup_step3</p>
                                                                        </div>

                                                                        <div class="row mb-4">
                                                                            <div class="col-md-6 text-center">
                                                                                <div class="p-3 border rounded bg-light mb-3">
                                                                                    <div id="qrcode">
                                                                                        <img src="data:image/svg+xml;base64,PD94bWwgdmVyc2lvbj0iMS4wIiBlbmNvZGluZz0iVVRGLTgiPz4KPHN2ZyB4bWxucz0iaHR0cDovL3d3dy53My5vcmcvMjAwMC9zdmciIHZlcnNpb249IjEuMSIgd2lkdGg9IjIwMCIgaGVpZ2h0PSIyMDAiIHZpZXdCb3g9IjAgMCAyMDAgMjAwIj48cmVjdCB4PSIwIiB5PSIwIiB3aWR0aD0iMjAwIiBoZWlnaHQ9IjIwMCIgZmlsbD0iI2ZlZmVmZSIvPjxnIHRyYW5zZm9ybT0ic2NhbGUoNC4wODIpIj48ZyB0cmFuc2Zvcm09InRyYW5zbGF0ZSg0LjAwMCw0LjAwMCkiPjxwYXRoIGZpbGwtcnVsZT0iZXZlbm9kZCIgZD0iTTggMEw4IDRMOSA0TDkgNUw4IDVMOCA3TDkgN0w5IDhMMTEgOEwxMSA5TDkgOUw5IDEwTDEyIDEwTDEyIDExTDcgMTFMNyAxMEw2IDEwTDYgOUw3IDlMNyA4TDQgOEw0IDlMMyA5TDMgMTBMMiAxMEwyIDhMMCA4TDAgOUwxIDlMMSAxMEwwIDEwTDAgMTFMMSAxMUwxIDEzTDIgMTNMMiAxNUwzIDE1TDMgMTBMNCAxMEw0IDExTDUgMTFMNSAxMEw2IDEwTDYgMTFMNyAxMUw3IDEyTDUgMTJMNSAxM0w0IDEzTDQgMTVMNSAxNUw1IDE0TDYgMTRMNiAxNUw3IDE1TDcgMTZMNiAxNkw2IDE3TDcgMTdMNyAxOEw1IDE4TDUgMTlMNCAxOUw0IDIwTDYgMjBMNiAyMUw1IDIxTDUgMjJMNCAyMkw0IDIxTDIgMjFMMiAyMEwxIDIwTDEgMTlMMiAxOUwyIDE4TDMgMThMMyAxNkwwIDE2TDAgMThMMSAxOEwxIDE5TDAgMTlMMCAyMEwxIDIwTDEgMjFMMCAyMUwwIDI1TDMgMjVMMyAyN0wyIDI3TDIgMjlMMSAyOUwxIDI2TDAgMjZMMCAzMEwyIDMwTDIgMzFMMyAzMUwzIDMyTDAgMzJMMCAzM0wzIDMzTDMgMzJMNCAzMkw0IDMzTDUgMzNMNSAzMkw2IDMyTDYgMzNMOCAzM0w4IDM0TDkgMzRMOSAzNUw4IDM1TDggMzdMOSAzN0w5IDM1TDEwIDM1TDEwIDM2TDEyIDM2TDEyIDM3TDEzIDM3TDEzIDM4TDE0IDM4TDE0IDM5TDE1IDM5TDE1IDM4TDE0IDM4TDE0IDM3TDE1IDM3TDE1IDM1TDE2IDM1TDE2IDM0TDE3IDM0TDE3IDM2TDE4IDM2TDE4IDM3TDIwIDM3TDIwIDM4TDIxIDM4TDIxIDM3TDIzIDM3TDIzIDM4TDIyIDM4TDIyIDM5TDIwIDM5TDIwIDQwTDE5IDQwTDE5IDQxTDIzIDQxTDIzIDQwTDI0IDQwTDI0IDQxTDI1IDQxTDI1IDM5TDI2IDM5TDI2IDQwTDI3IDQwTDI3IDQxTDMwIDQxTDMwIDM5TDI5IDM5TDI5IDQwTDI4IDQwTDI4IDM4TDMwIDM4TDMwIDM3TDMxIDM3TDMxIDM4TDM0IDM4TDM0IDM3TDM1IDM3TDM1IDM5TDM0IDM5TDM0IDQxTDM1IDQxTDM1IDQwTDM2IDQwTDM2IDM3TDM4IDM3TDM4IDM1TDM3IDM1TDM3IDMzTDM4IDMzTDM4IDM0TDQwIDM0TDQwIDM3TDM5IDM3TDM5IDM4TDQwIDM4TDQwIDM5TDM5IDM5TDM5IDQxTDQwIDQxTDQwIDQwTDQxIDQwTDQxIDMzTDM5IDMzTDM5IDMyTDQwIDMyTDQwIDMxTDQxIDMxTDQxIDI5TDQwIDI5TDQwIDMxTDM5IDMxTDM5IDMyTDM4IDMyTDM4IDMwTDM3IDMwTDM3IDI5TDM2IDI5TDM2IDI4TDM4IDI4TDM4IDI2TDQwIDI2TDQwIDI3TDQxIDI3TDQxIDI0TDM5IDI0TDM5IDI1TDM4IDI1TDM4IDI2TDM3IDI2TDM3IDI1TDM2IDI1TDM2IDI2TDM1IDI2TDM1IDI1TDM0IDI1TDM0IDI0TDMzIDI0TDMzIDIzTDMyIDIzTDMyIDI1TDMwIDI1TDMwIDI0TDMxIDI0TDMxIDIxTDMwIDIxTDMwIDE5TDMxIDE5TDMxIDE3TDM0IDE3TDM0IDIwTDMzIDIwTDMzIDE5TDMyIDE5TDMyIDIxTDM0IDIxTDM0IDIyTDM1IDIyTDM1IDI0TDM2IDI0TDM2IDIzTDM3IDIzTDM3IDIyTDM4IDIyTDM4IDIzTDM5IDIzTDM5IDIyTDQwIDIyTDQwIDIzTDQxIDIzTDQxIDIxTDM0IDIxTDM0IDIwTDM1IDIwTDM1IDE3TDM0IDE3TDM0IDE2TDM2IDE2TDM2IDE1TDM1IDE1TDM1IDE0TDM3IDE0TDM3IDE2TDM4IDE2TDM4IDE0TDQwIDE0TDQwIDE1TDM5IDE1TDM5IDE3TDM2IDE3TDM2IDIwTDM4IDIwTDM4IDE4TDQwIDE4TDQwIDE5TDQxIDE5TDQxIDE3TDQwIDE3TDQwIDE2TDQxIDE2TDQxIDEzTDQwIDEzTDQwIDEyTDQxIDEyTDQxIDhMMzcgOEwzNyA5TDM2IDlMMzYgOEwzNSA4TDM1IDlMMzMgOUwzMyAxMEwzMiAxMEwzMiAxMUwzMyAxMUwzMyAxMkwzMSAxMkwzMSAxMUwzMCAxMUwzMCA4TDMzIDhMMzMgNkwzMiA2TDMyIDVMMzEgNUwzMSAzTDMyIDNMMzIgNEwzMyA0TDMzIDNMMzIgM0wzMiAyTDMzIDJMMzMgMUwzMSAxTDMxIDBMMzAgMEwzMCAxTDI5IDFMMjkgMEwyNSAwTDI1IDFMMjQgMUwyNCAwTDIzIDBMMjMgMUwyNCAxTDI0IDRMMjMgNEwyMyA1TDI0IDVMMjQgOUwyMyA5TDIzIDhMMjIgOEwyMiA3TDIzIDdMMjMgNkwyMiA2TDIyIDVMMjAgNUwyMCA0TDE5IDRMMTkgNUwyMCA1TDIwIDdMMTkgN0wxOSA2TDE4IDZMMTggN0wxNyA3TDE3IDZMMTYgNkwxNiA1TDE4IDVMMTggM0wxOSAzTDE5IDJMMjAgMkwyMCAzTDIzIDNMMjMgMkwyMSAyTDIxIDBMMjAgMEwyMCAxTDE4IDFMMTggMkwxNyAyTDE3IDNMMTYgM0wxNiAyTDE1IDJMMTUgMUwxNCAxTDE0IDBMMTMgMEwxMyAyTDE0IDJMMTQgM0wxNSAzTDE1IDRMMTYgNEwxNiA1TDE0IDVMMTQgNEwxMiA0TDEyIDJMMTAgMkwxMCAzTDExIDNMMTEgNEw5IDRMOSAxTDEyIDFMMTIgMFpNMTYgMEwxNiAxTDE3IDFMMTcgMFpNMjUgMUwyNSAzTDI3IDNMMjcgMkwyOCAyTDI4IDNMMjkgM0wyOSA0TDI4IDRMMjggNUwyNiA1TDI2IDZMMjUgNkwyNSA5TDI2IDlMMjYgNkwyNyA2TDI3IDdMMjggN0wyOCA1TDI5IDVMMjkgN0wzMCA3TDMwIDNMMzEgM0wzMSAyTDMwIDJMMzAgM0wyOSAzTDI5IDFaTTExIDRMMTEgNUwxMCA1TDEwIDZMOSA2TDkgN0wxMCA3TDEwIDZMMTEgNkwxMSA4TDE0IDhMMTQgOUwxMiA5TDEyIDEwTDE1IDEwTDE1IDhMMTcgOEwxNyA5TDE2IDlMMTYgMTBMMTcgMTBMMTcgMTFMMTYgMTFMMTYgMTJMMTUgMTJMMTUgMTFMMTQgMTFMMTQgMTNMMTMgMTNMMTMgMTFMMTIgMTFMMTIgMTJMNyAxMkw3IDEzTDYgMTNMNiAxNEw3IDE0TDcgMTVMOCAxNUw4IDE0TDkgMTRMOSAxNkwxMCAxNkwxMCAxN0w5IDE3TDkgMThMMTAgMThMMTAgMTlMOSAxOUw5IDIxTDEwIDIxTDEwIDIyTDkgMjJMOSAyNEw3IDI0TDcgMjNMNiAyM0w2IDI0TDcgMjRMNyAyNUw2IDI1TDYgMjZMNSAyNkw1IDI1TDQgMjVMNCAyN0wzIDI3TDMgMjhMNSAyOEw1IDI5TDIgMjlMMiAzMEwzIDMwTDMgMzFMNCAzMUw0IDMyTDUgMzJMNSAzMUw2IDMxTDYgMzJMOCAzMkw4IDMzTDkgMzNMOSAzNEwxMCAzNEwxMCAzMkw5IDMyTDkgMzFMMTAgMzFMMTAgMzBMMTIgMzBMMTIgMjlMMTMgMjlMMTMgMzBMMTQgMzBMMTQgMzFMMTIgMzFMMTIgMzJMMTEgMzJMMTEgMzRMMTIgMzRMMTIgMzVMMTMgMzVMMTMgMzZMMTQgMzZMMTQgMzVMMTUgMzVMMTUgMzRMMTYgMzRMMTYgMzNMMTcgMzNMMTcgMzRMMTggMzRMMTggMzVMMTkgMzVMMTkgMzZMMjAgMzZMMjAgMzdMMjEgMzdMMjEgMzZMMjAgMzZMMjAgMzRMMjEgMzRMMjEgMzVMMjIgMzVMMjIgMzZMMjMgMzZMMjMgMzRMMjEgMzRMMjEgMzNMMjAgMzNMMjAgMjlMMjEgMjlMMjEgMjdMMjAgMjdMMjAgMjZMMjEgMjZMMjEgMjNMMjAgMjNMMjAgMjFMMjEgMjFMMjEgMTlMMjIgMTlMMjIgMThMMjMgMThMMjMgMTdMMjQgMTdMMjQgMThMMjUgMThMMjUgMTlMMjQgMTlMMjQgMjFMMjcgMjFMMjcgMjJMMjggMjJMMjggMjFMMjkgMjFMMjkgMjJMMzAgMjJMMzAgMjFMMjkgMjFMMjkgMjBMMjggMjBMMjggMTlMMjkgMTlMMjkgMThMMzAgMThMMzAgMTdMMzEgMTdMMzEgMTVMMzIgMTVMMzIgMTRMMzMgMTRMMzMgMTVMMzQgMTVMMzQgMTNMMzUgMTNMMzUgMTJMMzYgMTJMMzYgMTNMMzcgMTNMMzcgMTRMMzggMTRMMzggMTNMMzkgMTNMMzkgMTJMNDAgMTJMNDAgOUwzOSA5TDM5IDEwTDM3IDEwTDM3IDExTDM4IDExTDM4IDEzTDM3IDEzTDM3IDEyTDM2IDEyTDM2IDEwTDM1IDEwTDM1IDExTDM0IDExTDM0IDEwTDMzIDEwTDMzIDExTDM0IDExTDM0IDEzTDMxIDEzTDMxIDEyTDMwIDEyTDMwIDEzTDI4IDEzTDI4IDE1TDMwIDE1TDMwIDE3TDI5IDE3TDI5IDE2TDI3IDE2TDI3IDE3TDI2IDE3TDI2IDE0TDI0IDE0TDI0IDE1TDIzIDE1TDIzIDE0TDE5IDE0TDE5IDE1TDE4IDE1TDE4IDE2TDIxIDE2TDIxIDE1TDIyIDE1TDIyIDE2TDIzIDE2TDIzIDE3TDE3IDE3TDE3IDE4TDE2IDE4TDE2IDE2TDE1IDE2TDE1IDE0TDE2IDE0TDE2IDE1TDE3IDE1TDE3IDE0TDE4IDE0TDE4IDEzTDE5IDEzTDE5IDEyTDIwIDEyTDIwIDEwTDIyIDEwTDIyIDEyTDIzIDEyTDIzIDlMMjEgOUwyMSA4TDE3IDhMMTcgN0wxNiA3TDE2IDZMMTUgNkwxNSA3TDE0IDdMMTQgNUwxMiA1TDEyIDRaTTI0IDRMMjQgNUwyNSA1TDI1IDRaTTExIDVMMTEgNkwxMiA2TDEyIDdMMTMgN0wxMyA2TDEyIDZMMTIgNVpNMjEgNkwyMSA3TDIyIDdMMjIgNlpNMzEgNkwzMSA3TDMyIDdMMzIgNlpNMjcgOEwyNyA5TDI5IDlMMjkgOFpNMTcgOUwxNyAxMEwxOCAxMEwxOCAxMUwxOSAxMUwxOSA5Wk0xIDEwTDEgMTFMMiAxMUwyIDEwWk0yNCAxMEwyNCAxMUwyNSAxMUwyNSAxM0wyNyAxM0wyNyAxMkwyOSAxMkwyOSAxMEwyOCAxMEwyOCAxMUwyNiAxMUwyNiAxMFpNMTYgMTJMMTYgMTNMMTcgMTNMMTcgMTJaTTcgMTNMNyAxNEw4IDE0TDggMTNaTTkgMTNMOSAxNEwxMSAxNEwxMSAxNkwxMiAxNkwxMiAxN0wxMSAxN0wxMSAxOUwxMiAxOUwxMiAyMUwxMyAyMUwxMyAyMkwxNCAyMkwxNCAyM0wxNSAyM0wxNSAyMkwxNCAyMkwxNCAyMUwxNSAyMUwxNSAyMEwxNiAyMEwxNiAxOEwxNSAxOEwxNSAxOUwxNCAxOUwxNCAyMEwxMyAyMEwxMyAxOUwxMiAxOUwxMiAxN0wxMyAxN0wxMyAxOEwxNCAxOEwxNCAxNkwxMiAxNkwxMiAxNUwxNCAxNUwxNCAxNEwxNSAxNEwxNSAxM0wxNCAxM0wxNCAxNEwxMyAxNEwxMyAxM0wxMiAxM0wxMiAxNEwxMSAxNEwxMSAxM1pNMCAxNEwwIDE1TDEgMTVMMSAxNFpNMzAgMTRMMzAgMTVMMzEgMTVMMzEgMTRaTTI0IDE1TDI0IDE3TDI1IDE3TDI1IDE1Wk0yNyAxN0wyNyAxOUwyNiAxOUwyNiAyMEwyNyAyMEwyNyAxOUwyOCAxOUwyOCAxOEwyOSAxOEwyOSAxN1pNNyAxOEw3IDE5TDYgMTlMNiAyMEw3IDIwTDcgMjFMNiAyMUw2IDIyTDggMjJMOCAyMEw3IDIwTDcgMTlMOCAxOUw4IDE4Wk0xNyAxOEwxNyAyMEwxOCAyMEwxOCAyMUwyMCAyMUwyMCAxOUwxOCAxOUwxOCAxOFpNMTAgMjBMMTAgMjFMMTEgMjFMMTEgMjBaTTE2IDIxTDE2IDIzTDE3IDIzTDE3IDI0TDE5IDI0TDE5IDI1TDE2IDI1TDE2IDI0TDE1IDI0TDE1IDI1TDE2IDI1TDE2IDI2TDEzIDI2TDEzIDI1TDE0IDI1TDE0IDI0TDEzIDI0TDEzIDIzTDEyIDIzTDEyIDI0TDExIDI0TDExIDIzTDEwIDIzTDEwIDI0TDkgMjRMOSAyNUwxMCAyNUwxMCAyNkw4IDI2TDggMzFMOSAzMUw5IDMwTDEwIDMwTDEwIDI5TDkgMjlMOSAyN0wxMSAyN0wxMSAyOEwxMyAyOEwxMyAyOUwxNCAyOUwxNCAzMEwxNSAzMEwxNSAzMkwxNCAzMkwxNCAzM0wxMyAzM0wxMyAzMkwxMiAzMkwxMiAzM0wxMyAzM0wxMyAzNEwxNCAzNEwxNCAzM0wxNSAzM0wxNSAzMkwxOCAzMkwxOCAzMUwxNiAzMUwxNiAzMEwxNSAzMEwxNSAyOUwxNCAyOUwxNCAyN0wxNSAyN0wxNSAyOEwxNiAyOEwxNiAyOUwxNyAyOUwxNyAyOEwxNiAyOEwxNiAyN0wxNyAyN0wxNyAyNkwxOCAyNkwxOCAyN0wxOSAyN0wxOSAyOUwxOCAyOUwxOCAzMEwxOSAzMEwxOSAyOUwyMCAyOUwyMCAyN0wxOSAyN0wxOSAyNUwyMCAyNUwyMCAyM0wxOSAyM0wxOSAyMkwxOCAyMkwxOCAyM0wxNyAyM0wxNyAyMVpNMjIgMjFMMjIgMjVMMjMgMjVMMjMgMjFaTTEgMjJMMSAyNEw1IDI0TDUgMjNMNCAyM0w0IDIyWk0yNSAyMkwyNSAyNUwyNCAyNUwyNCAyNkwyNSAyNkwyNSAyNUwyNiAyNUwyNiAyNkwyNyAyNkwyNyAyNUwyNiAyNUwyNiAyNEwyNyAyNEwyNyAyM0wyNiAyM0wyNiAyMlpNMTAgMjRMMTAgMjVMMTEgMjVMMTEgMjRaTTI4IDI0TDI4IDI1TDI5IDI1TDI5IDI0Wk0zMiAyNUwzMiAyNkwzMCAyNkwzMCAyOUwzMSAyOUwzMSAzMUwzMCAzMUwzMCAzMkwzMyAzMkwzMyAzMUwzNCAzMUwzNCAyOUwzNSAyOUwzNSAyOEwzMyAyOEwzMyAyOUwzMiAyOUwzMiAyOEwzMSAyOEwzMSAyN0wzMiAyN0wzMiAyNkwzMyAyNkwzMyAyN0wzNSAyN0wzNSAyNkwzMyAyNkwzMyAyNVpNNiAyNkw2IDI3TDcgMjdMNyAyNlpNMTIgMjZMMTIgMjdMMTMgMjdMMTMgMjZaTTIyIDI3TDIyIDI4TDIzIDI4TDIzIDI5TDIyIDI5TDIyIDMwTDIxIDMwTDIxIDMxTDIyIDMxTDIyIDMyTDIzIDMyTDIzIDMzTDI0IDMzTDI0IDM0TDI1IDM0TDI1IDM2TDI0IDM2TDI0IDM5TDI1IDM5TDI1IDM3TDI2IDM3TDI2IDM4TDI4IDM4TDI4IDM2TDI5IDM2TDI5IDM1TDI4IDM1TDI4IDM2TDI2IDM2TDI2IDM1TDI3IDM1TDI3IDM0TDI2IDM0TDI2IDMzTDI4IDMzTDI4IDM0TDI5IDM0TDI5IDMyTDI4IDMyTDI4IDMxTDI5IDMxTDI5IDMwTDI4IDMwTDI4IDI5TDI5IDI5TDI5IDI3TDI3IDI3TDI3IDI4TDI2IDI4TDI2IDI3TDI0IDI3TDI0IDI4TDIzIDI4TDIzIDI3Wk02IDI4TDYgMjlMNyAyOUw3IDI4Wk0yNyAyOEwyNyAyOUwyMyAyOUwyMyAzMUwyNSAzMUwyNSAzMEwyNyAzMEwyNyAzMUwyOCAzMUwyOCAzMEwyNyAzMEwyNyAyOUwyOCAyOUwyOCAyOFpNNiAzMEw2IDMxTDcgMzFMNyAzMFpNMzIgMzBMMzIgMzFMMzMgMzFMMzMgMzBaTTM1IDMwTDM1IDMxTDM2IDMxTDM2IDMyTDM3IDMyTDM3IDMwWk0yNCAzMkwyNCAzM0wyNSAzM0wyNSAzMlpNMzAgMzNMMzAgMzRMMzEgMzRMMzEgMzNaTTMzIDMzTDMzIDM2TDM2IDM2TDM2IDMzWk0zNCAzNEwzNCAzNUwzNSAzNUwzNSAzNFpNMzEgMzVMMzEgMzZMMzIgMzZMMzIgMzVaTTE2IDM3TDE2IDM5TDE3IDM5TDE3IDQwTDE4IDQwTDE4IDM5TDE5IDM5TDE5IDM4TDE4IDM4TDE4IDM5TDE3IDM5TDE3IDM3Wk05IDM4TDkgMzlMOCAzOUw4IDQxTDkgNDFMOSA0MEwxMSA0MEwxMSA0MUwxMiA0MUwxMiA0MEwxMyA0MEwxMyA0MUwxNCA0MUwxNCA0MEwxMyA0MEwxMyAzOUwxMiAzOUwxMiA0MEwxMSA0MEwxMSAzOFpNMjIgMzlMMjIgNDBMMjMgNDBMMjMgMzlaTTMyIDM5TDMyIDQxTDMzIDQxTDMzIDM5Wk0zNyAzOUwzNyA0MUwzOCA0MUwzOCAzOVpNMTUgNDBMMTUgNDFMMTYgNDFMMTYgNDBaTTAgMEwwIDdMNyA3TDcgMFpNMSAxTDEgNkw2IDZMNiAxWk0yIDJMMiA1TDUgNUw1IDJaTTQxIDBMMzQgMEwzNCA3TDQxIDdaTTQwIDFMMzUgMUwzNSA2TDQwIDZaTTM5IDJMMzYgMkwzNiA1TDM5IDVaTTAgNDFMNyA0MUw3IDM0TDAgMzRaTTEgNDBMNiA0MEw2IDM1TDEgMzVaTTIgMzlMNSAzOUw1IDM2TDIgMzZaIiBmaWxsPSIjMDAwMDAwIi8+PC9nPjwvZz48L3N2Zz4K"
                                                                                            alt="QR Code">
                                                                                    </div>
                                                                                </div>
                                                                                <p class="text-muted">admin.2fa.scan_qr_code</p>
                                                                            </div>
                                                                            <div class="col-md-6">
                                                                                <div class="mb-3">
                                                                                    <label class="form-label">admin.2fa.secret_key</label>
                                                                                    <div class="input-group">
                                                                                        <input type="text" class="form-control" value="D7BVGDET4RZTZ4TD"
                                                                                            readonly="">
                                                                                        <button class="btn btn-outline-secondary" type="button"
                                                                                            id="copySecret" data-clipboard-text="D7BVGDET4RZTZ4TD">
                                                                                            <i class="ri-file-copy-line"></i>
                                                                                        </button>
                                                                                    </div>
                                                                                    <small class="text-muted">admin.2fa.manual_entry_instruction</small>
                                                                                </div>
                                                                                <div class="mb-3">
                                                                                        <div class="alert alert-warning">
                                                                                            <p><i class="ri-alert-line me-2"></i>
                                                                                                admin.2fa.recovery_codes_warning</p>
                                                                                        </div>

                                                                                        <div class="p-3 bg-light rounded mb-3">
                                                                                            <pre class="mb-0">
                                                                                            iIpA01ciLl
                                                                                            kST5sdeJr5
                                                                                            2pu4xIerNs
                                                                                            3dXtx5IWZ8
                                                                                            6VWpN6o4XW
                                                                                            Hln8eG47HE
                                                                                            LN6AmfKYGg
                                                                                            vGIIpoYKWV
                                                                                            </pre>
                                                                                        </div>

                                                                                        <div class="d-flex">
                                                                                            <button class="btn btn-outline-primary" id="copyRecoveryCodes"
                                                                                                data-clipboard-target="pre">
                                                                                                <i class="ri-file-copy-line me-1"></i> admin.2fa.copy_codes
                                                                                            </button>
                                                                                            <a href="#" class="btn btn-outline-secondary ms-2"
                                                                                                onclick="window.print()">
                                                                                                <i class="ri-printer-line me-1"></i> admin.2fa.print_codes
                                                                                            </a>
                                                                                        </div>
                                                                                    
                                                                                </div>
                                                                            </div>
                                                                        </div>

                                                                    </div>
                                                                </div>
                                                                <form action="{{ route('admin.2fa.recovery-codes') }}" method="post" class="mb-4">
                                                                    @csrf
                                                                    <h6>Tạo lại recovery code</h6>
                                                                    <p class="text-muted small">Các recovery code cũ sẽ bị vô hiệu. Mã mới chỉ hiển thị một lần.</p>
                                                                    <input type="password" name="current_password" class="form-control mb-2" placeholder="Mật khẩu hiện tại" autocomplete="current-password" required>
                                                                    <input type="text" name="one_time_password" class="form-control mb-2" placeholder="Mã OTP (6 số)" inputmode="numeric" autocomplete="one-time-code" maxlength="6" required>
                                                                    <button type="submit" class="btn btn-outline-primary">
                                                                        <i class="fas fa-sync"></i> Tạo lại recovery code
                                                                    </button>
                                                                </form>
                                                                <form action="{{ route('admin.2fa.disable') }}" method="post">
                                                                    @csrf
                                                                    <input type="password" name="current_password" class="form-control mb-2" placeholder="Mật khẩu hiện tại" autocomplete="current-password" required>
                                                                    <input type="text" name="one_time_password" class="form-control mb-2" placeholder="Mã OTP (6 số)" inputmode="numeric" autocomplete="one-time-code" maxlength="6" required>
                                                                    <button type="submit" class="btn btn-danger">
                                                                        <i class="fas fa-times"></i>
                                                                        {{__('admin.profile.2fa_disable')}}
                                                                    </button>
                                                                </form>
                                @else
                                    <div class="alert alert-warning">
                                        {{__('admin.profile.2fa_disabled')}}
                                    </div>
                                    <form action="{{ route('admin.2fa.enable', $admin->uuid) }}" method="get">
                                        @csrf
                                        <button type="submit" class="btn btn-success">
                                            <i class="fas fa-check"></i>
                                            {{__('admin.profile.2fa_enable')}}
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Add JavaScript libraries -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            // Tab functionality
            const triggerTabList = [].slice.call(document.querySelectorAll('#profileTabs button'));
            triggerTabList.forEach(function (triggerEl) {
                triggerEl.addEventListener('click', function (event) {
                    event.preventDefault();
                    const tabTrigger = new bootstrap.Tab(triggerEl);
                    tabTrigger.show();
                });
            });

            // Handle 2FA disable form submission
            const disable2faForm = document.querySelector('form[action*="2fa/disable"]');
            if (disable2faForm) {
                disable2faForm.addEventListener('submit', function (event) {
                    event.preventDefault();

                    Swal.fire({
                        title: '{{__('admin.profile.2fa_disable_confirm_title')}}',
                        text: '{{__('admin.profile.2fa_disable_confirm_text')}}',
                        icon: 'warning',
                        showCancelButton: true,
                        confirmButtonColor: '#d33',
                        cancelButtonColor: '#3085d6',
                        confirmButtonText: '{{__('admin.button.yes')}}',
                        cancelButtonText: '{{__('admin.button.cancel')}}'
                    }).then((result) => {
                        if (result.isConfirmed) {
                            disable2faForm.submit();
                        }
                    });
                });
            }
        });
    </script>
@endsection