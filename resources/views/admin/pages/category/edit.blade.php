@extends('admin.layouts.dashboard')
@section('title', __('admin.category.edit'))
@once
    @push('styles')
        <link href="{{asset('admin/assets/plugins/select2/select2.min.css')}}" rel="stylesheet" type="text/css" />
        <link href="{{asset('admin/assets/plugins/dropify/css/dropify.min.css')}}" rel="stylesheet" type="text/css" />
    @endpush
@endonce
@section('content')
    <div class="container-fluid">
        <form action="{{ route('admin.category.update', $category->id) }}" method="post"   enctype="multipart/form-data">
            @csrf
            @method('put')
            <div class="row">
                <div class="col-lg-9">
                    <div class="card">
                        <div class="card-body">
                            <h4 class="mt-0 header-title">{{__('admin.category.edit')}}</h4>
                            <div class="form-group">
                                <label>{{__('admin.category.title')}}</label>
                                <input type="text" class="form-control" name="name" placeholder="{{__('admin.user.enter_your_name')}}"
                                    value="{{ old('name') ?? $category->name }}">
                                @error('name')
                                    <p class="text-danger">{{ $message }}</p>
                                @enderror
                            </div>
                            <div class="form-group">
                                <label>{{__('admin.category.slug')}}</label>
                                <input type="text" class="form-control" name="slug" placeholder="{{__('admin.user.enter_your_slug')}}"
                                    value="{{ old('slug') ?? $category->slug }}">
                                @error('slug')
                                    <p class="text-danger">{{ $message }}</p>
                                @enderror
                            </div>
                            <div class="form-group">
                                <label>{{__('admin.category.description')}}</label>
                                <textarea id="elm1" name="description">{{ old('description') ?? $category->description }}</textarea>
                                @error('description')
                                    <p class="text-danger">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>
                        <div class="card-body mt-2">
                            <h4 class="mt-0 header-title">SEO</h4>
                            <div class="form-group">
                                <label>{{__('admin.category.meta_title')}}</label>
                                <input type="text" class="form-control" name="meta_title" placeholder="{{__('admin.user.enter_your_meta_title')}}"
                                    value="{{ old('meta_title') ?? $category->meta_title }}">
                                @error('meta_title')
                                    <p class="text-danger">{{ $message }}</p>
                                @enderror
                            </div>
                            <div class="form-group">
                                <label>{{__('admin.category.meta_description')}}</label>
                                <input type="text" class="form-control" name="meta_description" placeholder="{{__('admin.user.enter_your_meta_description')}}"
                                    value="{{ old('meta_description') ?? $category->meta_description }}">
                                @error('meta_description')
                                    <p class="text-danger">{{ $message }}</p>
                                @enderror
                            </div>
                            <div class="form-group">
                                <label>{{__('admin.category.meta_keywords')}}</label>
                                <input type="text" class="form-control" name="meta_keywords" placeholder="{{__('admin.user.enter_your_meta_keywords')}}"
                                    value="{{ old('meta_keywords') ?? $category->meta_keywords }}">
                                @error('meta_keywords')
                                    <p class="text-danger">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-lg-3">
                    <div class="card">
                        <div class="card-body">
                            <div class="form-group">
                                <label>{{__('admin.category.status')}}</label>
                                <div class="d-flex gap-2">
                                    <div class="col-lg-6 radio radio-primary">
                                        <input type="radio" {{ old('status') ?? $category->status == 1 ? 'checked' : ''}} name="status" id="hide" value="0">
                                        <label for="radio3">
                                            {{__('admin.category.inactive')}}
                                        </label>
                                    </div>
                                    <div class="col-lg-6 radio radio-primary">
                                        <input type="radio" {{ old('status') ?? $category->status->value == 0 ? 'checked' : ''}} name="status" id="radio3" value="1">
                                        <label for="radio3">
                                            {{__('admin.category.active')}}
                                        </label>
                                    </div>
                                </div>
                                @error('status')
                                    <p class="text-danger">{{ $message }}</p>
                                @enderror
                            </div>
                            <div class="form-group">
                                <label>{{__('admin.category.parent')}}</label>
                                <select class="form-control" name="parent_id">
                                    <option value="0">{{__('admin.category.no_parent')}}</option>
                                    @foreach ($categories as $cate)
                                        <option {{ old('parent_id') ?? $category->parent_id == $cate->id ? 'selected' : '' }} value="{{ $cate->id }}">{{ $cate->name }}</option>
                                    @endforeach
                                </select>
                                @error('parent_id')
                                    <p class="text-danger">{{ $message }}</p>
                                @enderror
                            </div>
                            <div class="form-group">
                                <label>{{__('admin.category.image')}}</label>
                                <input type="file" id="input-file-now" name="image" class="dropify" data-default-file="{{ $category->image ? asset('storage/'.$category->image) : '' }}" multiple />
                                @error('image')
                                    <p class="text-danger">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <x-button type="submit" />
        </form>

    </div>

    <footer class="footer text-center text-sm-left">
        &copy; 2019 Metrica <span class="text-muted d-none d-sm-inline-block float-right">Crafted with <i class="mdi mdi-heart text-danger"></i> by Mannatthemes</span>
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

        <script>
            $(".roles-select2").select2({
                width: '100%',
                allowClear: true
            });
            $(".permissions-select2").select2({
                width: '100%'
            });

            $('.roles-select2').on('change', function(){
                var role_id = $(this).val();
                var url = "{{ route('admin.ajax.role_permissions', ':role_id') }}";
                url = url.replace(':role_id', role_id);
                console.log(url)
                $.ajax({
                    url: url,
                    type: 'GET',
                    dataType: 'json',
                    data: {
                        role_id: role_id,
                        _token: '{{ csrf_token() }}'
                    },
                    success: function(response){
                        console.log(response);
                        $('.permissions-select2').val(response.permissions).trigger('change');
                    }
                });
            })
        </script>
    @endpush
@endonce
