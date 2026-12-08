@extends('admin.layouts.dashboard')
@section('title', __('admin.setting.title'))
@once
  @push('styles')
    <link href="{{asset('admin/assets/plugins/select2/select2.min.css')}}" rel="stylesheet" type="text/css" />
    <link href="{{asset('admin/assets/plugins/dropify/css/dropify.min.css')}}" rel="stylesheet" type="text/css" />
  @endpush
@endonce
@section('content')
  <div class="container-fluid">
    <form action="{{ route('admin.setting.update')}}" method="post" enctype="multipart/form-data">
    @csrf
    @method('put')
    <div class="card">
      <div class="card-body">
      <h4 class="card-title">{{__('admin.setting.information')}}</h4>
      <div class="form-group row">
        <label for="site_title" class="col-sm-3 col-form-label">{{__('admin.setting.site_title')}}</label>
        <div class="col-sm-9">
        <input type="text" class="form-control" id="site_title" name="site_title"
          placeholder="{{__('admin.setting.site_title')}}" value="{{ old('site_title') ?? $settings['site_title']}}">
        </div>
      </div>
      <div class="form-group row">
        <label for="image" class="col-sm-3 col-form-label">{{__('admin.setting.image')}}</label>
        <div class="col-sm-9">
          <label>{{__('admin.setting.image')}}</label>
          <div class="col-lg-3">
            <input type="file" id="input-file-now" name="image" class="dropify" height="120" data-default-file="{{ Storage::url($settings['image'] ?? '') }}" />
            @error('image')
              <p class="text-danger">{{ $message }}</p>
            @enderror
          </div>
        </div>
      </div>
      <div class="form-group row">
        <label for="meta_keyword" class="col-sm-3 col-form-label">{{__('admin.setting.meta_keywords')}}</label>
        <div class="col-sm-9">
        <input type="text" class="form-control" id="meta_keywords" name="meta_keywords"
          placeholder="{{__('admin.setting.meta_keywords')}}" value="{{ old('meta_keywords') ?? $settings['meta_keywords']}}">
        </div>
      </div>
      <div class="form-group row">
        <label for="meta_title" class="col-sm-3 col-form-label">{{__('admin.setting.meta_title')}}</label>
        <div class="col-sm-9">
        <input type="text" class="form-control" id="meta_title" name="meta_title"
          placeholder="{{__('admin.setting.meta_title')}}" value="{{ old('meta_title') ?? $settings['meta_title']}}">
        </div>
      </div>
      <div class="form-group row">
        <label for="meta_description" class="col-sm-3 col-form-label">{{__('admin.setting.meta_description')}}</label>
        <div class="col-sm-9">
        <input type="text" class="form-control" id="meta_description" name="meta_description"
          placeholder="{{__('admin.setting.meta_description')}}" value="{{ old('meta_description') ?? $settings['meta_description']}}">
        </div>
      </div>
      <div class="form-group row">
        <label for="meta_title" class="col-sm-3 col-form-label">{{__('admin.setting.meta_title')}}</label>
        <div class="col-sm-9">
        <input type="text" class="form-control" id="meta_title" name="meta_title"
          placeholder="{{__('admin.setting.meta_title')}}" value="{{ old('meta_title') ?? $settings['meta_title']}}">
        </div>
      </div>

      <div class="form-group row">
        <label for="google_analytic" class="col-sm-3 col-form-label">{{__('admin.setting.google_analytic')}}</label>
        <div class="col-sm-9">
        <textarea class="form-control" id="google_analytic" name="google_analytics" rows="3">
          {{ old('google_analytic')?? $settings['google_analytics']}}
        </textarea>
        </div>
      </div>
      <div class="form-group row">
        <label for="social_facebook" class="col-sm-3 col-form-label">{{__('admin.setting.social_facebook')}}</label>
        <div class="col-sm-9">
        <input type="text" class="form-control" id="social_facebook" name="social_facebook"
          placeholder="{{__('admin.setting.social_facebook')}}" value="{{ old('social_facebook') ?? $settings['social_facebook'] ?? ''}}">
        </div>
      </div>
      <div class="form-group row">
        <label for="social_zalo" class="col-sm-3 col-form-label">{{__('admin.setting.social_zalo')}}</label>
        <div class="col-sm-9">
        <input type="text" class="form-control" id="social_zalo" name="social_zalo"
          placeholder="{{__('admin.setting.social_zalo')}}" value="{{ old('social_zalo') ?? $settings['social_zalo'] ?? ''}}">
        </div>
      </div>
      <div class="form-group row">
        <label for="social_phone" class="col-sm-3 col-form-label">{{__('admin.setting.social_phone')}}</label>
        <div class="col-sm-9">
        <input type="text" class="form-control" id="social_phone" name="social_phone"
          placeholder="{{__('admin.setting.social_phone')}}" value="{{ old('social_phone') ?? $settings['social_phone'] ?? ''}}">
        </div>
      </div>
      <button type="submit" class="btn btn-primary mr-2">{{__('admin.button.submit')}}</button>
      <button class="btn btn-dark">{{__('admin.button.cancel')}}</button>
      </div>
    </div>

    </form>
  </div>

  <footer class="footer text-center text-sm-left">
    &copy; 2019 Metrica <span class="text-muted d-none d-sm-inline-block float-right">Crafted with <i
      class="mdi mdi-heart text-danger"></i> by Mannatthemes</span>
  </footer>
@endsection

@once
  @push('scripts')
    <script src="{{asset('admin/assets/plugins/parsleyjs/parsley.min.js')}}"></script>
    <script src="{{asset('admin/assets/plugins/select2/select2.min.js')}}"></script>
    <script src="{{asset('admin/assets/plugins/tinymce/tinymce.min.js')}}"></script>
    <script src="{{asset('admin/assets/pages/jquery.form-editor.init.js')}}"></script>
    <script src="{{asset('admin/assets/plugins/dropify/js/dropify.min.js')}}"></script>
    <script src="{{asset('admin/assets/pages/jquery.form-upload.init.js')}}"></script>
  @endpush
@endonce