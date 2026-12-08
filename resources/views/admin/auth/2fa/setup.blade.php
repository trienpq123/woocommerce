@extends('admin.layouts.dashboard')

@section('title', __('admin.2fa.setup_title'))

@section('content')
<div class="page-content">
    <div class="container-fluid">
        <div class="row">
            <div class="col-12">
                <div class="page-title-box d-sm-flex align-items-center justify-content-between">
                    <h4 class="mb-sm-0">{{ __('admin.2fa.setup_title') }}</h4>
                </div>
            </div>
        </div>

        <div class="row justify-content-center">
            <div class="col-md-8 col-lg-6">
                <div class="card">
                    <div class="card-header">
                        <h4 class="card-title mb-0">{{ __('admin.2fa.setup_instructions') }}</h4>
                    </div>
                    <div class="card-body">
                        <div class="alert alert-info">
                            <p>{{ __('admin.2fa.setup_step1') }}</p>
                            <p>{{ __('admin.2fa.setup_step2') }}</p>
                            <p>{{ __('admin.2fa.setup_step3') }}</p>
                        </div>

                        <div class="row mb-4">
                            <div class="col-md-6 text-center">
                                <div class="p-3 border rounded bg-light mb-3">
                                    <div id="qrcode">
                                        <img src="{{ $qrCodeUrl }}" alt="QR Code">
                                    </div>
                                </div>
                                <p class="text-muted">{{ __('admin.2fa.scan_qr_code') }}</p>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">{{ __('admin.2fa.secret_key') }}</label>
                                    <div class="input-group">
                                        <input type="text" class="form-control" value="{{ $secret }}" readonly>
                                        <button class="btn btn-outline-secondary" type="button" id="copySecret" data-clipboard-text="{{ $secret }}">
                                            <i class="ri-file-copy-line"></i>
                                        </button>
                                    </div>
                                    <small class="text-muted">{{ __('admin.2fa.manual_entry_instruction') }}</small>
                                </div>
                            </div>
                        </div>

                        <form action="{{ route('admin.2fa.confirm') }}" method="POST">
                            @csrf
                            <div class="mb-3">
                                <label for="code" class="form-label">{{ __('admin.2fa.verification_code') }}</label>
                                <input type="text" class="form-control @error('code') is-invalid @enderror" id="code" name="code" placeholder="000000" required>
                                @error('code')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                                <small class="text-muted">{{ __('admin.2fa.enter_code_from_app') }}</small>
                            </div>

                            <div class="mt-4">
                                <button type="submit" class="btn btn-primary">{{ __('admin.2fa.verify_and_enable') }}</button>
                                <a href="{{ route('admin.profile.index') }}" class="btn btn-light ms-1">{{ __('admin.cancel') }}</a>
                            </div>
                        </form>
                    </div>
                </div>

                <div class="card mt-4">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h4 class="card-title mb-0">{{ __('admin.2fa.recovery_codes') }}</h4>
                    </div>
                    <div class="card-body">
                        <div class="alert alert-warning">
                            <p><i class="ri-alert-line me-2"></i> {{ __('admin.2fa.recovery_codes_warning') }}</p>
                        </div>

                        <div class="p-3 bg-light rounded mb-3">
                            <pre class="mb-0">@foreach($recoveryCodes as $code)
{{ $code }}
@endforeach</pre>
                        </div>

                        <div class="d-flex">
                            <button class="btn btn-outline-primary" id="copyRecoveryCodes" data-clipboard-target="pre">
                                <i class="ri-file-copy-line me-1"></i> {{ __('admin.2fa.copy_codes') }}
                            </button>
                            <a href="#" class="btn btn-outline-secondary ms-2" onclick="window.print()">
                                <i class="ri-printer-line me-1"></i> {{ __('admin.2fa.print_codes') }}
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@section('script')
<script src="https://cdnjs.cloudflare.com/ajax/libs/clipboard.js/2.0.8/clipboard.min.js"></script>
<script>
    document.addEventListener('DOMContentLoaded', function() {
        new ClipboardJS('#copySecret');
        new ClipboardJS('#copyRecoveryCodes');
        
        document.getElementById('copySecret').addEventListener('click', function() {
            Toastify({
                text: "{{ __('admin.2fa.secret_copied') }}",
                duration: 3000,
                gravity: "top",
                position: "right",
                backgroundColor: "#0ab39c",
            }).showToast();
        });
        
        document.getElementById('copyRecoveryCodes').addEventListener('click', function() {
            Toastify({
                text: "{{ __('admin.2fa.recovery_codes_copied') }}",
                duration: 3000,
                gravity: "top",
                position: "right",
                backgroundColor: "#0ab39c",
            }).showToast();
        });
    });
</script>
@endsection