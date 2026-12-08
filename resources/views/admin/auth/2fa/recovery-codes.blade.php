@extends('admin.layouts.dashboard')

@section('title', __('admin.2fa.recovery_codes_title'))

@section('content')
<div class="page-content">
    <div class="container-fluid">
        <div class="row">
            <div class="col-12">
                <div class="page-title-box d-sm-flex align-items-center justify-content-between">
                    <h4 class="mb-sm-0">{{ __('admin.2fa.recovery_codes_title') }}</h4>
                </div>
            </div>
        </div>

        <div class="row justify-content-center">
            <div class="col-md-8 col-lg-6">
                <div class="card">
                    <div class="card-header">
                        <h4 class="card-title mb-0">{{ __('admin.2fa.recovery_codes') }}</h4>
                    </div>
                    <div class="card-body">
                        <div class="alert alert-warning">
                            <p><i class="ri-alert-line me-2"></i> {{ __('admin.2fa.recovery_codes_warning') }}</p>
                            <p>{{ __('admin.2fa.recovery_codes_usage') }}</p>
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
                            <a href="{{ route('admin.profile.index') }}" class="btn btn-light ms-auto">
                                <i class="ri-arrow-left-line me-1"></i> {{ __('admin.back_to_profile') }}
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
        new ClipboardJS('#copyRecoveryCodes');
        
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